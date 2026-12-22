{{-- Leave a review ($review is null) or edit one. --}}
@php($rating = (int) old('rating', $review?->rating))

<x-customer.shell :title="$review ? 'Edit your review' : 'Leave a review'" active="reviews">
    <div class="dash-title"><h2>{{ $review ? 'Edit your review' : 'Leave a review' }}</h2></div>

    <form class="card" method="POST" style="max-width:560px"
        action="{{ $review ? route('customer.reviews.update', $review) : route('customer.reviews.store', $booking) }}">
        @csrf
        @if ($review)
            @method('PUT')
        @endif

        <p class="muted" style="margin-top:0">
            {{ $booking->service?->title }} by <b>{{ $booking->provider?->display_name }}</b> on {{ $booking->date->format('M j, Y') }}
        </p>

        <div class="form-group">
            <label>Your rating</label>
            <div class="star-input">
                @foreach ([5, 4, 3, 2, 1] as $stars)
                    <input type="radio" name="rating" id="st{{ $stars }}" value="{{ $stars }}" @checked($rating === $stars)>
                    <label for="st{{ $stars }}" title="{{ $stars }} {{ Str::plural('star', $stars) }}">★</label>
                @endforeach
            </div>
            @error('rating')
                <div class="error-text" role="alert">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="rv-text">Your review</label>
            <textarea id="rv-text" name="comment" maxlength="800" placeholder="What went well? What could be better?">{{ old('comment', $review?->comment) }}</textarea>
            @error('comment')
                <div class="error-text" role="alert">{{ $message }}</div>
            @enderror
        </div>

        <div class="row">
            <a class="btn btn-outline" href="{{ $review ? route('customer.reviews.index') : route('customer.bookings.index', ['filter' => 'completed']) }}">Cancel</a>
            <button class="btn btn-primary" type="submit">{{ $review ? 'Save' : 'Submit review' }}</button>
        </div>
    </form>
</x-customer.shell>
