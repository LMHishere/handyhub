<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Time ranges for the report, in days back from today (0 = all time).
     *
     * @var array<int, string>
     */
    public const RANGES = [30 => 'Last 30 days', 90 => 'Last 90 days', 365 => 'Last 12 months', 0 => 'All time'];

    /**
     * Colours for each booking status in the chart (same as the old site).
     *
     * @var array<string, string>
     */
    private const STATUS_COLORS = [
        Booking::STATUS_PENDING => '#a8701a',
        Booking::STATUS_ACCEPTED => '#2c68a8',
        Booking::STATUS_COMPLETED => '#2c7a3f',
        Booking::STATUS_REJECTED => '#c4443a',
        Booking::STATUS_CANCELLED => '#9aa5a1',
    ];

    /**
     * System reports: totals, bookings by status, revenue by category, bookings per month and top providers.
     */
    public function index(Request $request): View
    {
        $days = $this->days($request);

        $statusCounts = $this->bookingsInRange($days)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total): int => (int) $total);
        $count = fn (string $status): int => $statusCounts[$status] ?? 0;

        $completed = $count(Booking::STATUS_COMPLETED);
        $revenue = (float) $this->bookingsInRange($days)->where('status', Booking::STATUS_COMPLETED)->sum('price');
        $decided = $completed + $count(Booking::STATUS_ACCEPTED) + $count(Booking::STATUS_REJECTED);

        return view('admin.reports', [
            'days' => $days,
            'ranges' => self::RANGES,
            'users' => User::query()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
            'bookingCount' => $statusCounts->sum(),
            'completed' => $completed,
            'revenue' => $revenue,
            'averageJob' => $completed ? round($revenue / $completed) : 0,
            'ratingAvg' => Review::query()->visible()->avg('rating'),
            'ratingCount' => Review::query()->visible()->count(),
            'acceptRate' => $decided ? (int) round(($decided - $count(Booking::STATUS_REJECTED)) / $decided * 100) : 0,
            'statuses' => collect(self::STATUS_COLORS)
                ->map(fn (string $color, string $status): array => ['color' => $color, 'total' => $count($status)]),
            'categories' => $this->revenueByCategory($days),
            'months' => $this->bookingsPerMonth(),
            'topProviders' => $this->topProviders($days),
        ]);
    }

    /**
     * The bookings in the chosen range as a CSV file for Excel.
     */
    public function export(Request $request): StreamedResponse
    {
        $bookings = $this->bookingsInRange($this->days($request))
            ->with(['customer', 'provider', 'service'])
            ->orderBy('date')
            ->orderBy('time')
            ->get();

        return response()->streamDownload(function () use ($bookings): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Booking ID', 'Date', 'Time', 'Customer', 'Provider', 'Service', 'Price', 'Status', 'Created']);

            foreach ($bookings as $booking) {
                fputcsv($out, [
                    $booking->reference,
                    $booking->date->toDateString(),
                    substr((string) $booking->time, 0, 5),
                    $booking->customer?->name ?? '(deleted)',
                    $booking->provider?->display_name ?? '(deleted)',
                    $booking->service?->title ?? '',
                    $booking->price,
                    $booking->status,
                    $booking->created_at?->toDateTimeString(),
                ]);
            }

            fclose($out);
        }, 'handyhub-bookings-'.now()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Completed revenue per category, highest first. Categories with none are listed too.
     *
     * @return Collection<int, array{category: Category, revenue: float}>
     */
    private function revenueByCategory(int $days): Collection
    {
        $revenue = $this->bookingsInRange($days)
            ->where('bookings.status', Booking::STATUS_COMPLETED)
            ->join('services', 'bookings.service_id', '=', 'services.id')
            ->groupBy('services.category_id')
            ->selectRaw('services.category_id as category_id, sum(bookings.price) as revenue')
            ->pluck('revenue', 'category_id');

        return Category::query()->get()
            ->map(fn (Category $category): array => ['category' => $category, 'revenue' => (float) ($revenue[$category->id] ?? 0)])
            ->sortByDesc('revenue')
            ->values();
    }

    /**
     * Bookings per month for the last six months, by booking date. Not affected by the range.
     *
     * @return Collection<int, array{label: string, total: int}>
     */
    private function bookingsPerMonth(): Collection
    {
        $firstMonth = now()->startOfMonth()->subMonths(5);
        $perMonth = Booking::query()
            ->whereDate('date', '>=', $firstMonth->toDateString())
            ->pluck('date')
            ->countBy(fn (Carbon $date): string => $date->format('Y-m'));

        return collect(range(0, 5))->map(function (int $offset) use ($firstMonth, $perMonth): array {
            $month = $firstMonth->copy()->addMonths($offset);

            return ['label' => $month->format('M'), 'total' => (int) ($perMonth[$month->format('Y-m')] ?? 0)];
        });
    }

    /**
     * The five providers with the most completed revenue in the range.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, User>
     */
    private function topProviders(int $days): \Illuminate\Database\Eloquent\Collection
    {
        $inRange = fn (Builder $bookings): Builder => $bookings->when($days, fn (Builder $query) => $query->whereDate('date', '>=', $this->rangeStart($days)));
        $completedInRange = fn (Builder $bookings): Builder => $inRange($bookings)->where('status', Booking::STATUS_COMPLETED);

        return User::query()
            ->where('role', User::ROLE_PROVIDER)
            ->withCount([
                'providerBookings as bookings_total' => $inRange,
                'providerBookings as bookings_done' => $completedInRange,
            ])
            ->withSum(['providerBookings as revenue' => $completedInRange], 'price')
            ->withRating()
            ->orderByDesc('revenue')
            ->orderBy('id')
            ->limit(5)
            ->get();
    }

    private function days(Request $request): int
    {
        $days = $request->integer('range');

        return array_key_exists($days, self::RANGES) ? $days : 0;
    }

    private function rangeStart(int $days): string
    {
        return today()->subDays($days)->toDateString();
    }

    private function bookingsInRange(int $days): Builder
    {
        return Booking::query()->when($days, fn (Builder $query) => $query->whereDate('bookings.date', '>=', $this->rangeStart($days)));
    }
}
