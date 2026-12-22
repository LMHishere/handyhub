<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * Filters for review moderation, with their labels.
     *
     * @var array<string, string>
     */
    public const FILTERS = ['' => 'All reviews', 'flagged' => 'Reported', 'hidden' => 'Hidden', 'low' => 'Low ratings (1–2 ★)'];

    public const PER_PAGE = 20;

    /**
     * Reviews, reported ones first, then newest.
     */
    public function index(Request $request): View
    {
        $filter = array_key_exists((string) $request->query('filter'), self::FILTERS) ? (string) $request->query('filter') : '';

        $reviews = Review::query()
            ->with(['customer', 'provider', 'service'])
            ->when($filter === 'flagged', fn (Builder $query) => $query->where('flagged', true))
            ->when($filter === 'hidden', fn (Builder $query) => $query->where('hidden', true))
            ->when($filter === 'low', fn (Builder $query) => $query->where('rating', '<=', 2))
            ->orderByDesc('flagged')
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.reviews', ['reviews' => $reviews, 'filter' => $filter, 'filters' => self::FILTERS]);
    }

    /**
     * Hide from or show on the public site. Either way, any open report is settled.
     */
    public function toggleHidden(Review $review): RedirectResponse
    {
        $review->update(['hidden' => ! $review->hidden, 'flagged' => false, 'flag_reason' => null]);

        return back()->with('status', $review->hidden ? 'Review hidden from public.' : 'Review visible again.');
    }

    /**
     * Keep the review as it is and close the provider's report.
     */
    public function dismissReport(Review $review): RedirectResponse
    {
        $review->update(['flagged' => false, 'flag_reason' => null]);

        return back()->with('status', 'Report dismissed.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('status', 'Review deleted.');
    }
}
