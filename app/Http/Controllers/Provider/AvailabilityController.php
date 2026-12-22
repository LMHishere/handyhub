<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\AvailabilityRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AvailabilityController extends Controller
{
    /**
     * Weekly hours, days off, and how the next seven days look to customers.
     */
    public function edit(Request $request): View
    {
        $provider = $request->user();
        $availability = [...User::DEFAULT_AVAILABILITY, 'days' => [], ...($provider->availability ?? [])];
        $today = now()->toDateString();

        return view('provider.availability', [
            'availability' => $availability,
            'blockedDates' => collect($availability['blockedDates'])->filter(fn (string $date): bool => $date >= $today)->sort()->values(),
            'preview' => collect(range(0, 6))->map(function (int $offset) use ($provider): array {
                $date = now()->addDays($offset);
                $slots = collect($provider->slotsFor($date->toDateString(), 0));

                return ['date' => $date, 'total' => $slots->count(), 'free' => $slots->where('available', true)->count()];
            }),
        ]);
    }

    public function update(AvailabilityRequest $request): RedirectResponse
    {
        $days = collect($request->input('days', []))->map(fn ($day): int => (int) $day)->sort()->values()->all();

        $this->changeAvailability($request->user(), fn (array $availability): array => [
            ...$availability,
            'days' => $days,
            'start' => $request->string('start')->toString(),
            'end' => $request->string('end')->toString(),
            'slotMinutes' => $request->integer('slot_minutes'),
        ]);

        return back()->with('status', $days ? 'Working hours saved.' : 'Saved. You have no working days, so customers cannot book you.');
    }

    /**
     * Add a day off. Existing bookings that day are kept, but the provider is warned about them.
     */
    public function block(Request $request): RedirectResponse
    {
        $date = $request->validate(
            ['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today']],
            ['date.*' => 'Pick today or a future date.'],
        )['date'];

        $this->changeAvailability($request->user(), fn (array $availability): array => [
            ...$availability,
            'blockedDates' => collect($availability['blockedDates'])->push($date)->unique()->sort()->values()->all(),
        ]);

        $open = $request->user()->providerBookings()->holdingSlot()->whereDate('date', $date)->count();

        return back()->with('status', $open
            ? "Date blocked. Note: you still have {$open} ".str('booking')->plural($open).' that day.'
            : 'Date blocked.');
    }

    public function unblock(Request $request, string $date): RedirectResponse
    {
        $this->changeAvailability($request->user(), fn (array $availability): array => [
            ...$availability,
            'blockedDates' => collect($availability['blockedDates'])->reject(fn (string $blocked): bool => $blocked === $date)->values()->all(),
        ]);

        return back()->with('status', 'Day off removed.');
    }

    /**
     * Read-modify-write the availability JSON under a row lock, so two quick saves can't undo each other.
     *
     * @param  callable(array{days: list<int>, start: string, end: string, slotMinutes: int, blockedDates: list<string>}): array<string, mixed>  $change
     */
    private function changeAvailability(User $provider, callable $change): void
    {
        DB::transaction(function () use ($provider, $change): void {
            $locked = User::query()->lockForUpdate()->findOrFail($provider->id);
            $current = [...User::DEFAULT_AVAILABILITY, 'days' => [], ...($locked->availability ?? [])];
            $locked->update(['availability' => $change($current)]);
        });
    }
}
