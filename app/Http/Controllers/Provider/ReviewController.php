<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * Every review of this provider, including ones an admin hid, newest first.
     */
    public function index(Request $request): View
    {
        $provider = $request->user();
        $visible = $provider->receivedReviews()->visible();

        return view('provider.reviews', [
            'reviews' => $provider->receivedReviews()->with(['customer', 'service'])->latest()->latest('id')->get(),
            'ratingAvg' => (clone $visible)->avg('rating'),
            'ratingCount' => (clone $visible)->count(),
        ]);
    }

    public function reply(Request $request, Review $review): RedirectResponse
    {
        $this->ensureOwn($request, $review);

        $reply = $request->validate(
            ['reply' => ['required', 'string', 'max:600']],
            ['reply.required' => 'Reply cannot be empty.', 'reply.max' => 'Please keep your reply under 600 characters.'],
        )['reply'];

        $review->update(['reply' => $reply]);

        return back()->with('status', 'Reply posted.');
    }

    public function destroyReply(Request $request, Review $review): RedirectResponse
    {
        $this->ensureOwn($request, $review);

        $review->update(['reply' => null]);

        return back()->with('status', 'Reply deleted.');
    }

    /**
     * Report a review to the admins, with an optional reason. It stays visible until an admin decides.
     */
    public function flag(Request $request, Review $review): RedirectResponse
    {
        $this->ensureOwn($request, $review);

        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:300']])['reason'] ?? null;

        $review->update(['flagged' => true, 'flag_reason' => $reason]);

        return back()->with('status', 'Review reported to admin.');
    }

    /**
     * Another provider's review is treated as missing.
     */
    private function ensureOwn(Request $request, Review $review): void
    {
        abort_unless($review->provider_id === $request->user()->id, 404);
    }
}
