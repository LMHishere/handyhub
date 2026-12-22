<x-provider.shell title="Reviews" active="reviews">
    <div class="dash-title">
        <h2>Reviews</h2>
        <x-rating-line :avg="$ratingAvg" :count="$ratingCount" />
    </div>

    <div class="card">
        @forelse ($reviews as $review)
            <div class="review" id="review-{{ $review->id }}">
                <div class="review-head">
                    <x-avatar :user="$review->customer" size="sm" />
                    <div>
                        <b>{{ $review->customer?->name ?? 'Customer' }}</b>
                        <div class="muted small">{{ $review->service?->title }} · {{ $review->created_at->format('M j, Y') }}</div>
                    </div>
                    <div style="margin-left:auto" class="row">
                        @if ($review->hidden)
                            <span class="badge badge-hidden">hidden</span>
                        @endif
                        @if ($review->flagged)
                            <span class="badge badge-flagged">flagged</span>
                        @endif
                        <x-stars :rating="$review->rating" />
                    </div>
                </div>
                <div>{{ $review->comment }}</div>
                @if ($review->reply)
                    <div class="review-reply"><b>Your reply:</b> {{ $review->reply }}</div>
                @endif

                <div class="row" style="margin-top:10px;align-items:flex-start">
                    <details @if ($errors->has('reply') && (int) old('review_id') === $review->id) open @endif>
                        <summary class="btn btn-outline btn-sm">{{ $review->reply ? 'Edit reply' : 'Reply' }}</summary>
                        <form method="POST" action="{{ route('provider.reviews.reply', $review) }}" style="margin-top:8px;min-width:280px">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="review_id" value="{{ $review->id }}">
                            <textarea name="reply" maxlength="600" placeholder="Thank the customer or respond to their feedback…" aria-label="Your reply">{{ (int) old('review_id') === $review->id ? old('reply') : $review->reply }}</textarea>
                            @if ((int) old('review_id') === $review->id)
                                @error('reply')
                                    <div class="error-text" role="alert">{{ $message }}</div>
                                @enderror
                            @endif
                            <button class="btn btn-primary btn-sm" type="submit" style="margin-top:6px">Post reply</button>
                        </form>
                    </details>

                    @if ($review->reply)
                        <form method="POST" action="{{ route('provider.reviews.reply.destroy', $review) }}" onsubmit="return confirm('Delete your reply?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-ghost btn-sm" type="submit">Delete reply</button>
                        </form>
                    @endif

                    @if ($review->flagged)
                        <span class="muted small">Reported to admin{{ $review->flag_reason ? ': “'.$review->flag_reason.'”' : '' }}</span>
                    @else
                        <details>
                            <summary class="btn btn-ghost btn-sm">🚩 Report</summary>
                            <form method="POST" action="{{ route('provider.reviews.flag', $review) }}" style="margin-top:8px;min-width:280px">
                                @csrf
                                <p class="muted small" style="margin-top:0">Tell the admin team why this review breaks the rules (e.g. abusive, fake, wrong provider).</p>
                                <textarea name="reason" maxlength="300" aria-label="Reason"></textarea>
                                <button class="btn btn-danger btn-sm" type="submit" style="margin-top:6px">Report</button>
                            </form>
                        </details>
                    @endif
                </div>
            </div>
        @empty
            <x-empty icon="⭐">No reviews yet. Reviews appear after customers complete a booking.</x-empty>
        @endforelse
    </div>
</x-provider.shell>
