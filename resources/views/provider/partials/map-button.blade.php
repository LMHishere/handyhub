{{-- Opens the map popup for a booking's service location. Needs provider.partials.map-dialog on the page. --}}
@if ($booking->location)
    <button type="button" class="btn btn-ghost btn-sm" data-map
        data-location="{{ $booking->location }}"
        data-query="{{ $booking->map_query }}"
        data-exact="{{ $booking->hasExactLocation() ? '1' : '' }}"
        data-info="{{ collect([
            $booking->customer?->name ?? 'Customer',
            $booking->service?->title ?? 'Removed service',
            $booking->date->format('M j').' '.$booking->time_label,
            $booking->status !== \App\Models\Booking::STATUS_PENDING && ($booking->phone ?: $booking->customer?->phone) ? '📞 '.($booking->phone ?: $booking->customer?->phone) : null,
        ])->filter()->implode(' · ') }}">🗺️ {{ $label ?? 'View map' }}</button>
@endif
