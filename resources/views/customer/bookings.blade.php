<x-customer.shell title="My bookings" active="bookings">
    <div class="dash-title"><h2>My bookings</h2></div>

    <form class="toolbar" method="GET" action="{{ route('customer.bookings.index') }}">
        <select id="b-filter" name="filter" aria-label="Show" onchange="this.form.submit()">
            @foreach ($filters as $value => $label)
                <option value="{{ $value }}" @selected($filter === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <noscript><button class="btn btn-outline btn-sm" type="submit">Show</button></noscript>
    </form>

    @forelse ($bookings as $booking)
        @include('customer.partials.booking-card')
    @empty
        <div class="card"><x-empty icon="📭">No bookings in this list.</x-empty></div>
    @endforelse

    <x-pager :paginator="$bookings" style="margin-top:16px" />
</x-customer.shell>
