<x-customer.shell title="My dashboard" active="overview">
    <div class="dash-title">
        <h2>Hello, {{ Str::before(auth()->user()->name, ' ') }}</h2>
        <a class="btn btn-primary" href="{{ route('services.index') }}">+ Book a service</a>
    </div>

    <div class="grid grid-4">
        <div class="card stat-card"><p class="label">Upcoming</p><div class="value">{{ $stats['upcoming'] }}</div><div class="sub">pending or confirmed</div></div>
        <div class="card stat-card"><p class="label">Completed</p><div class="value">{{ $stats['completed'] }}</div><div class="sub">jobs done</div></div>
        <div class="card stat-card"><p class="label">Total spent</p><div class="value"><x-money :amount="$stats['spent']" /></div><div class="sub">on completed jobs</div></div>
        <div class="card stat-card"><p class="label">To review</p><div class="value">{{ $stats['toReview'] }}</div><div class="sub">completed, no review yet</div></div>
    </div>

    <div class="card" style="margin-top:18px">
        <div class="row between">
            <h3 style="margin:0">Upcoming</h3>
            <a href="{{ route('customer.bookings.index') }}">View all</a>
        </div>
        <div style="margin-top:12px">
            @forelse ($upcoming as $booking)
                @include('customer.partials.booking-card')
            @empty
                <x-empty icon="📭">Nothing booked yet. <a href="{{ route('services.index') }}">Find a service</a></x-empty>
            @endforelse
        </div>
    </div>
</x-customer.shell>
