<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * Every status, in the order shown in menus.
     *
     * @var list<string>
     */
    public const STATUSES = [
        Booking::STATUS_PENDING, Booking::STATUS_ACCEPTED, Booking::STATUS_COMPLETED, Booking::STATUS_REJECTED, Booking::STATUS_CANCELLED,
    ];

    public const PER_PAGE = 20;

    /**
     * All bookings, latest date first, searchable by customer, provider, service or booking number (e.g. "#000042").
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : '';
        $number = ltrim(ltrim($search, '#'), '0');

        $bookings = Booking::query()
            ->with(['customer', 'provider', 'service'])
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $match) use ($search, $number): void {
                $person = fn (Builder $user) => $user->where('name', 'like', "%{$search}%")->orWhere('business_name', 'like', "%{$search}%");
                $match->whereHas('customer', $person)
                    ->orWhereHas('provider', $person)
                    ->orWhereHas('service', fn (Builder $service) => $service->where('title', 'like', "%{$search}%"));

                if (ctype_digit($number)) {
                    $match->orWhere('id', (int) $number);
                }
            }))
            ->orderByDesc('date')
            ->orderByDesc('time')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'search' => $search,
            'status' => $status,
            'statuses' => self::STATUSES,
        ]);
    }

    public function show(Booking $booking): View
    {
        return view('admin.bookings.show', [
            'booking' => $booking->load(['customer', 'provider', 'service', 'review']),
            'statuses' => self::STATUSES,
        ]);
    }

    /**
     * Admins may set any status, for example to fix a mistake. The change is noted in the history.
     */
    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', Rule::in(self::STATUSES)]])['status'];

        DB::transaction(function () use ($booking, $status): void {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($locked->status !== $status) {
                $locked->transitionTo($status, 'Changed by admin');
            }
        });

        return back()->with('status', "Booking status changed to {$status}.");
    }

    /**
     * Delete a booking and its review (the database cascades).
     */
    public function destroy(Booking $booking): RedirectResponse
    {
        $booking->delete();

        return redirect()->route('admin.bookings.index')->with('status', 'Booking deleted.');
    }
}
