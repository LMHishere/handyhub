<x-admin.shell title="Review moderation" active="reviews">
    <div class="dash-title"><h2>Review moderation</h2></div>

    <form class="toolbar" method="GET" action="{{ route('admin.reviews.index') }}">
        <select name="filter" aria-label="Show" onchange="this.form.submit()">
            @foreach ($filters as $value => $label)
                <option value="{{ $value }}" @selected($filter === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <noscript><button class="btn btn-outline btn-sm" type="submit">Show</button></noscript>
    </form>

    <div class="card">
        @forelse ($reviews as $review)
            <div class="review">
                <div class="review-head">
                    <div>
                        <b>{{ $review->customer?->name ?? '(deleted)' }}</b> → <b>{{ $review->provider?->display_name ?? '(deleted)' }}</b>
                        <div class="muted small">{{ $review->service?->title }} · {{ $review->created_at->format('M j, Y') }}</div>
                    </div>
                    <div style="margin-left:auto" class="row">
                        @if ($review->flagged)
                            <span class="badge badge-flagged">flagged</span>
                        @endif
                        @if ($review->hidden)
                            <span class="badge badge-hidden">hidden</span>
                        @endif
                        <x-stars :rating="$review->rating" />
                    </div>
                </div>
                <div>{{ $review->comment }}</div>
                @if ($review->reply)
                    <div class="review-reply"><b>Provider reply:</b> {{ $review->reply }}</div>
                @endif
                @if ($review->flagged)
                    <div class="alert alert-warn" style="margin:10px 0 0">🚩 Reported by provider{{ $review->flag_reason ? ': “'.$review->flag_reason.'”' : '' }}</div>
                @endif
                <div class="row" style="margin-top:10px">
                    <form method="POST" action="{{ route('admin.reviews.visibility', $review) }}">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-outline btn-sm" type="submit">{{ $review->hidden ? 'Unhide' : 'Hide from public' }}</button>
                    </form>
                    @if ($review->flagged)
                        <form method="POST" action="{{ route('admin.reviews.dismiss', $review) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-ghost btn-sm" type="submit">Dismiss report</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" onsubmit="return confirm('Delete this review permanently?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <x-empty icon="⭐">No reviews in this list.</x-empty>
        @endforelse
    </div>

    <x-pager :paginator="$reviews" style="margin-top:16px" />
</x-admin.shell>
