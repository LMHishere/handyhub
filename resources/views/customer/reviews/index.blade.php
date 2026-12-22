<x-customer.shell title="My reviews" active="reviews">
    <div class="dash-title"><h2>My reviews</h2></div>

    <div class="card">
        @forelse ($reviews as $review)
            <div class="review">
                <div class="review-head">
                    <x-avatar :user="$review->provider" size="sm" />
                    <div>
                        <b>{{ $review->provider?->display_name ?? 'Provider' }}</b>
                        <div class="muted small">{{ $review->service?->title }} · {{ $review->created_at->format('M j, Y') }}@if ($review->edited_at) · edited @endif</div>
                    </div>
                    <div style="margin-left:auto" class="row">
                        @if ($review->hidden)
                            <span class="badge badge-hidden">hidden by admin</span>
                        @endif
                        <x-stars :rating="$review->rating" />
                    </div>
                </div>
                <div>{{ $review->comment }}</div>
                @if ($review->reply)
                    <div class="review-reply"><b>Provider reply:</b> {{ $review->reply }}</div>
                @endif
                <div class="row" style="margin-top:10px">
                    <a class="btn btn-outline btn-sm" href="{{ route('customer.reviews.edit', $review) }}">Edit</a>
                    <form method="POST" action="{{ route('customer.reviews.destroy', $review) }}"
                        onsubmit="return confirm('Delete this review? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <x-empty icon="⭐">You haven't written any reviews yet. Completed bookings can be reviewed from <a href="{{ route('customer.bookings.index', ['filter' => 'completed']) }}">My bookings</a>.</x-empty>
        @endforelse
    </div>
</x-customer.shell>
