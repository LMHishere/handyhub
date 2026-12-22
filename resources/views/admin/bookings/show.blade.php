<x-admin.shell :title="'Booking '.$booking->reference" active="bookings">
    <div class="dash-title">
        <h2>Booking {{ $booking->reference }}</h2>
        <a class="btn btn-outline" href="{{ route('admin.bookings.index') }}">← All bookings</a>
    </div>

    <div class="card" style="max-width:720px">
        <p style="margin-top:0">
            <b>{{ $booking->service?->title ?? 'Removed service' }}</b> · <x-money :amount="$booking->price" /><br>
            Customer: {{ $booking->customer?->name ?? '(deleted)' }}@if ($booking->customer) ({{ $booking->customer->email }})@endif<br>
            Provider: {{ $booking->provider?->display_name ?? '(deleted)' }}<br>
            When: {{ $booking->date->format('l, F j, Y') }} at {{ $booking->time_label }}
            @if ($booking->phone)
                <br>Phone: {{ $booking->phone }}
            @endif
            @if ($booking->location)
                <br>Location: <a class="map-link" href="{{ $booking->map_url }}" target="_blank" rel="noopener">{{ $booking->location }}</a>
                @if ($booking->hasExactLocation())
                    <span class="badge badge-brand">Exact location</span>
                @endif
            @endif
        </p>
        @if ($booking->notes)
            <p><b>Notes:</b> {{ $booking->notes }}</p>
        @endif
        @if ($booking->review)
            <p><b>Review:</b> <x-stars :rating="$booking->review->rating" /> {{ $booking->review->comment }}</p>
        @endif

        <x-booking-timeline :booking="$booking" />

        <h3 style="margin-top:18px">History</h3>
        @foreach ($booking->history ?? [] as $change)
            <div class="row small" style="gap:8px;margin-bottom:4px">
                <span class="badge badge-{{ $change['status'] }}">{{ $change['status'] }}</span>
                <span class="muted">{{ \Illuminate\Support\Carbon::parse($change['at'])->timezone(config('app.timezone'))->format('M j, Y g:i A') }}</span>
                @if (! empty($change['note']))
                    · {{ $change['note'] }}
                @endif
            </div>
        @endforeach

        <div class="row" style="margin-top:18px">
            <form method="POST" action="{{ route('admin.bookings.status', $booking) }}" class="row">
                @csrf
                @method('PATCH')
                <select name="status" aria-label="Status" style="width:auto">
                    @foreach ($statuses as $option)
                        <option value="{{ $option }}" @selected($booking->status === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <button class="btn btn-outline btn-sm" type="submit">Change status</button>
            </form>
            <form method="POST" action="{{ route('admin.bookings.destroy', $booking) }}" onsubmit="return confirm('Delete this booking and its review (if any)?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-ghost btn-sm" type="submit">Delete booking</button>
            </form>
        </div>
    </div>
</x-admin.shell>
