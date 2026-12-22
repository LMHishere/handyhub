{{-- The status buttons a provider has for a booking: Accept/Reject, or Mark completed/Cancel. --}}
@use('App\Models\Booking')

@php
    $buttons = [
        Booking::STATUS_ACCEPTED => ['Accept', 'btn-ok', null],
        Booking::STATUS_REJECTED => ['Reject', 'btn-outline', 'Reject this booking request?'],
        Booking::STATUS_COMPLETED => ['Mark completed', 'btn-primary', $booking->date->isAfter(today()) ? 'This booking is in the future. Mark it as completed anyway?' : null],
        Booking::STATUS_CANCELLED => ['Cancel', 'btn-ghost', 'Cancel this confirmed booking? The customer will see it as cancelled.'],
    ];
@endphp

@foreach (array_keys(Booking::PROVIDER_ACTIONS[$booking->status] ?? []) as $status)
    @php([$label, $style, $confirm] = $buttons[$status])
    <form method="POST" action="{{ route('provider.bookings.update', $booking) }}"
        @if ($confirm) onsubmit="return confirm(@js($confirm))" @endif>
        @csrf
        @method('PATCH')
        <input type="hidden" name="status" value="{{ $status }}">
        <button class="btn {{ $style }} btn-sm" type="submit">{{ $label }}</button>
    </form>
@endforeach
