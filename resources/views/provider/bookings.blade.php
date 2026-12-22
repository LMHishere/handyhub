<x-provider.shell title="Bookings" active="bookings">
    <div class="dash-title"><h2>Bookings</h2></div>

    <form class="toolbar" method="GET" action="{{ route('provider.bookings.index') }}">
        <select name="filter" aria-label="Show" onchange="this.form.submit()">
            @foreach ($filters as $value => $label)
                <option value="{{ $value }}" @selected($filter === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <noscript><button class="btn btn-outline btn-sm" type="submit">Show</button></noscript>
    </form>

    <div class="card" style="padding:0">
        <div class="table-wrap">
            <table class="table">
                @if ($bookings->isEmpty())
                    <tr><td><x-empty icon="📭">No bookings in this list.</x-empty></td></tr>
                @else
                    <thead>
                        <tr><th>Customer</th><th>Service</th><th>Date &amp; time</th><th>Price</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($bookings as $booking)
                            @php($phone = $booking->phone ?: $booking->customer?->phone)
                            <tr>
                                <td>
                                    <div class="cell-user">
                                        <x-avatar :user="$booking->customer" size="sm" />
                                        <div>
                                            <b>{{ $booking->customer?->name ?? 'Customer' }}</b>
                                            @if ($phone && $booking->status !== \App\Models\Booking::STATUS_PENDING)
                                                <div class="muted small">📞 {{ $phone }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    {{ $booking->service?->title ?? 'Removed service' }}
                                    @if ($booking->location)
                                        <div class="muted small">📍 <a class="map-link" href="{{ $booking->map_url }}" target="_blank" rel="noopener">{{ $booking->location }}</a></div>
                                    @endif
                                    @if ($booking->notes)
                                        <div class="muted small">📝 {{ $booking->notes }}</div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap">{{ $booking->date->format('M j, Y') }}<div class="muted small">{{ $booking->time_label }}</div></td>
                                <td><b><x-money :amount="$booking->price" /></b></td>
                                <td><span class="badge badge-{{ $booking->status }}">{{ $booking->status }}</span></td>
                                <td>
                                    <div class="actions">
                                        @include('provider.partials.booking-actions')
                                        @include('provider.partials.map-button')
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                @endif
            </table>
        </div>
    </div>

    <x-pager :paginator="$bookings" style="margin-top:16px" />

    @include('provider.partials.map-dialog')
</x-provider.shell>
