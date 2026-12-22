{{-- Requested → Confirmed → Completed, or Requested → Rejected/Cancelled. --}}
@props(['booking'])

<div class="timeline">
    @if (in_array($booking->status, [\App\Models\Booking::STATUS_REJECTED, \App\Models\Booking::STATUS_CANCELLED], true))
        <div class="step done">Requested</div>
        <div class="step done bad">{{ ucfirst($booking->status) }}</div>
    @else
        @php($reached = array_search($booking->status, [\App\Models\Booking::STATUS_PENDING, \App\Models\Booking::STATUS_ACCEPTED, \App\Models\Booking::STATUS_COMPLETED], true))
        @foreach (['Requested', 'Confirmed', 'Completed'] as $index => $label)
            <div @class(['step', 'done' => $reached !== false && $index <= $reached])>{{ $label }}</div>
        @endforeach
    @endif
</div>
