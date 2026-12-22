<x-provider.shell title="Provider dashboard" active="overview">
    <div class="dash-title">
        <h2>Welcome, {{ Str::before(auth()->user()->name, ' ') }}</h2>
        <a class="btn btn-outline" href="{{ route('providers.show', auth()->user()) }}">View public profile ↗</a>
    </div>

    <div class="grid grid-4">
        <div class="card stat-card"><p class="label">New requests</p><div class="value">{{ $stats['pending'] }}</div><div class="sub">awaiting your reply</div></div>
        <div class="card stat-card"><p class="label">Upcoming</p><div class="value">{{ $stats['accepted'] }}</div><div class="sub">confirmed jobs</div></div>
        <div class="card stat-card"><p class="label">Earnings</p><div class="value"><x-money :amount="$stats['earnings']" /></div><div class="sub">from completed jobs</div></div>
        <div class="card stat-card">
            <p class="label">Rating</p>
            <div class="value">{{ $stats['ratingCount'] ? number_format((float) $stats['ratingAvg'], 1).' ★' : '—' }}</div>
            <div class="sub">{{ $stats['ratingCount'] }} {{ Str::plural('review', $stats['ratingCount']) }}</div>
        </div>
    </div>

    <div class="grid grid-2" style="margin-top:18px">
        <div class="card">
            <div class="row between">
                <h3 style="margin:0">New requests</h3>
                <a href="{{ route('provider.bookings.index') }}">Manage</a>
            </div>
            <div style="margin-top:10px">
                @forelse ($requests as $booking)
                    <div class="service-row">
                        <x-avatar :user="$booking->customer" size="sm" />
                        <div class="body">
                            <b>{{ $booking->customer?->name ?? 'Customer' }}</b>
                            <div class="muted small">{{ $booking->service?->title }} · {{ $booking->date->format('M j') }} {{ $booking->time_label }}</div>
                            @if ($booking->location)
                                <div class="muted small">📍 <a class="map-link" href="{{ $booking->map_url }}" target="_blank" rel="noopener">{{ $booking->location }}</a></div>
                            @endif
                        </div>
                        <div class="row" style="gap:6px">
                            @include('provider.partials.map-button', ['label' => 'Map'])
                            @include('provider.partials.booking-actions')
                        </div>
                    </div>
                @empty
                    <x-empty icon="✨">No new requests right now.</x-empty>
                @endforelse
            </div>
        </div>

        <div class="card">
            <h3>Setup checklist</h3>
            <div class="stack" style="margin-top:10px">
                @foreach ($checklist as $item)
                    <div class="row" style="gap:10px">
                        <span>{{ $item['done'] ? '✅' : '⬜' }}</span>
                        @if (! $item['done'] && $item['url'])
                            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @else
                            <span @class(['muted' => $item['done']])>{{ $item['label'] }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @include('provider.partials.map-dialog')
</x-provider.shell>
