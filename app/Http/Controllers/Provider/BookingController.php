<?php

namespace App\Http\Controllers\Provider;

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
     * Filters on the Bookings page, with their labels.
     *
     * @var array<string, string>
     */
    public const FILTERS = [
        'pending' => 'Requests awaiting reply',
        'accepted' => 'Confirmed / upcoming',
        'completed' => 'Completed',
        'closed' => 'Rejected & cancelled',
        'all' => 'All',
    ];

    public const PER_PAGE = 15;

    /**
     * Messages shown after each status change.
     *
     * @var array<string, string>
     */
    private const DONE_MESSAGES = [
        Booking::STATUS_ACCEPTED => 'Booking accepted. The customer can now see your phone number.',
        Booking::STATUS_REJECTED => 'Booking rejected.',
        Booking::STATUS_COMPLETED => 'Marked as completed. The customer can now leave a review.',
        Booking::STATUS_CANCELLED => 'Booking cancelled.',
    ];

    /**
     * Bookings customers made with this provider. Open ones soonest first, the rest newest first.
     */
    public function index(Request $request): View
    {
        $filter = array_key_exists($request->query('filter'), self::FILTERS) ? $request->query('filter') : 'pending';
        $direction = in_array($filter, ['pending', 'accepted'], true) ? 'asc' : 'desc';

        $bookings = $request->user()->providerBookings()
            ->when($filter === 'closed', fn (Builder $query) => $query->whereIn('status', [Booking::STATUS_REJECTED, Booking::STATUS_CANCELLED]))
            ->when(! in_array($filter, ['closed', 'all'], true), fn (Builder $query) => $query->where('status', $filter))
            ->with(['customer', 'service'])
            ->orderBy('date', $direction)
            ->orderBy('time', $direction)
            ->orderBy('id', $direction)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('provider.bookings', [
            'bookings' => $bookings,
            'filter' => $filter,
            'filters' => self::FILTERS,
        ]);
    }

    /**
     * Accept or reject a request, or complete or cancel a confirmed booking.
     * The row is locked so a customer cancelling at the same moment can't be overwritten.
     */
    public function update(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->provider_id === $request->user()->id, 404);

        $status = $request->validate([
            'status' => ['required', Rule::in(array_keys(self::DONE_MESSAGES))],
        ])['status'];

        $changed = DB::transaction(function () use ($booking, $status): bool {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $allowed = Booking::PROVIDER_ACTIONS[$locked->status] ?? [];

            if (! array_key_exists($status, $allowed)) {
                return false;
            }

            $locked->transitionTo($status, $allowed[$status]);

            return true;
        });

        return $changed
            ? back()->with('status', self::DONE_MESSAGES[$status])
            : back()->withErrors(['action' => 'This booking has already changed. Please check its current status.']);
    }
}
