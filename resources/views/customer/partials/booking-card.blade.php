{{-- One of the customer's bookings, with what they can do next. --}}
@php
    $provider = $booking->provider;
    $service = $booking->service;
    $canBookAgain = ! $booking->isUpcoming() && $provider?->isPublicProvider() && $service?->active;
@endphp

<div class="card booking card-flat">
    <div>
        <div class="row" style="gap:8px">
            <span class="badge badge-{{ $booking->status }}">{{ $booking->status }}</span>
            <span class="muted small">{{ $booking->reference }}</span>
        </div>
        <h3 style="margin:8px 0 2px">{{ $service?->title ?? 'Service removed' }}</h3>
        <div class="provider-mini">
            <x-avatar :user="$provider" size="sm" />
            @if ($provider?->isPublicProvider())
                <a href="{{ route('providers.show', $provider) }}">{{ $provider->display_name }}</a>
            @else
                <span>{{ $provider?->display_name ?? 'Provider' }}</span>
            @endif
            @if ($provider?->phone && $booking->status === \App\Models\Booking::STATUS_ACCEPTED)
                · 📞 {{ $provider->phone }}
            @endif
        </div>
        <div class="when" style="margin-top:8px">
            📅 {{ $booking->date->format('D, M j, Y') }} · {{ $booking->time_label }}
        </div>
        @if ($booking->location)
            <div class="muted small" style="margin-top:4px">
                📍 <a class="map-link" href="{{ $booking->map_url }}" target="_blank" rel="noopener">{{ $booking->location }}</a>
                @if ($booking->phone)
                    · 📞 {{ $booking->phone }}
                @endif
            </div>
        @endif
        @if ($booking->notes)
            <div class="muted small" style="margin-top:4px">📝 {{ $booking->notes }}</div>
        @endif
        <x-booking-timeline :booking="$booking" />
    </div>

    <div class="side">
        <x-money class="price" style="font-weight:800;font-size:1.15rem" :amount="$booking->price" />

        @if ($booking->isUpcoming())
            <form method="POST" action="{{ route('customer.bookings.cancel', $booking) }}"
                onsubmit="return confirm('Cancel this booking? The provider will be notified.')">
                @csrf
                @method('PATCH')
                <button class="btn btn-outline btn-sm" type="submit">Cancel booking</button>
            </form>
        @endif

        @if ($booking->canBeReviewed())
            <a class="btn btn-accent btn-sm" href="{{ route('customer.reviews.create', $booking) }}">★ Leave a review</a>
        @elseif ($booking->review)
            <span class="small muted">You rated <x-stars :rating="$booking->review->rating" /></span>
        @endif

        @if ($canBookAgain)
            <a class="btn btn-ghost btn-sm" href="{{ route('providers.show', [$provider, 'service' => $service->id]) }}#booking-panel">Book again</a>
        @endif
    </div>
</div>
