<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * Filters on the My bookings page, with their labels.
     *
     * @var array<string, string>
     */
    public const FILTERS = [
        'upcoming' => 'Upcoming (pending & confirmed)',
        'completed' => 'Completed',
        'closed' => 'Cancelled & rejected',
        'all' => 'All bookings',
    ];

    public const PER_PAGE = 10;

    /**
     * The customer's bookings. Upcoming ones are listed soonest first, the rest newest first.
     */
    public function index(Request $request): View
    {
        $filter = array_key_exists($request->query('filter'), self::FILTERS) ? $request->query('filter') : 'upcoming';
        $direction = $filter === 'upcoming' ? 'asc' : 'desc';

        $bookings = $request->user()->customerBookings()
            ->when($filter === 'upcoming', fn (Builder $query) => $query->holdingSlot())
            ->when($filter === 'completed', fn (Builder $query) => $query->where('status', Booking::STATUS_COMPLETED))
            ->when($filter === 'closed', fn (Builder $query) => $query->whereIn('status', [Booking::STATUS_CANCELLED, Booking::STATUS_REJECTED]))
            ->with(['service', 'provider', 'review'])
            ->orderBy('date', $direction)
            ->orderBy('time', $direction)
            ->orderBy('id', $direction)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('customer.bookings', [
            'bookings' => $bookings,
            'filter' => $filter,
            'filters' => self::FILTERS,
        ]);
    }

    /**
     * Cancel a pending or accepted booking. The row is locked so a provider's change at the same moment can't be lost.
     */
    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id, 404);

        $cancelled = DB::transaction(function () use ($booking): bool {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $locked->isUpcoming()) {
                return false;
            }

            $locked->transitionTo(Booking::STATUS_CANCELLED, 'Cancelled by customer');

            return true;
        });

        return $cancelled
            ? back()->with('status', 'Booking cancelled.')
            : back()->withErrors(['booking' => 'This booking can no longer be cancelled.']);
    }
}
