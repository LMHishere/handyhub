<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ReviewRequest;
use App\Models\Booking;
use App\Models\Review;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * Reviews this customer wrote, newest first, including ones an admin hid.
     */
    public function index(Request $request): View
    {
        return view('customer.reviews.index', [
            'reviews' => $request->user()->writtenReviews()->with(['provider', 'service'])->latest()->latest('id')->get(),
        ]);
    }

    public function create(Request $request, Booking $booking): View|RedirectResponse
    {
        $this->ensureOwnBooking($request, $booking);

        if (! $booking->canBeReviewed()) {
            return $this->cannotReview($booking);
        }

        return view('customer.reviews.form', ['booking' => $booking->load(['service', 'provider']), 'review' => null]);
    }

    public function store(ReviewRequest $request, Booking $booking): RedirectResponse
    {
        $this->ensureOwnBooking($request, $booking);

        if (! $booking->canBeReviewed()) {
            return $this->cannotReview($booking);
        }

        try {
            $booking->review()->create([
                'customer_id' => $booking->customer_id,
                'provider_id' => $booking->provider_id,
                'service_id' => $booking->service_id,
                'rating' => $request->integer('rating'),
                'comment' => $request->string('comment')->toString(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return $this->cannotReview($booking);
        }

        return redirect()->route('customer.reviews.index')->with('status', 'Thanks for your review!');
    }

    public function edit(Request $request, Review $review): View
    {
        $this->ensureOwnReview($request, $review);

        return view('customer.reviews.form', ['booking' => $review->booking->load(['service', 'provider']), 'review' => $review]);
    }

    /**
     * Save changes to a review. The provider's reply and an admin's hide stay as they were.
     */
    public function update(ReviewRequest $request, Review $review): RedirectResponse
    {
        $this->ensureOwnReview($request, $review);

        $review->update([
            'rating' => $request->integer('rating'),
            'comment' => $request->string('comment')->toString(),
            'edited_at' => now(),
        ]);

        return redirect()->route('customer.reviews.index')->with('status', 'Review updated.');
    }

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        $this->ensureOwnReview($request, $review);

        $review->delete();

        return redirect()->route('customer.reviews.index')->with('status', 'Review deleted.');
    }

    /**
     * Another customer's booking is treated as missing, so its existence isn't revealed.
     */
    private function ensureOwnBooking(Request $request, Booking $booking): void
    {
        abort_unless($booking->customer_id === $request->user()->id, 404);
    }

    private function ensureOwnReview(Request $request, Review $review): void
    {
        abort_unless($review->customer_id === $request->user()->id, 404);
    }

    private function cannotReview(Booking $booking): RedirectResponse
    {
        $message = $booking->review()->exists()
            ? 'You have already reviewed this booking.'
            : 'You can review a booking once it is completed.';

        return redirect()->route('customer.bookings.index', ['filter' => 'all'])->withErrors(['booking' => $message]);
    }
}
