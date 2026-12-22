@php
    $maxStatus = max(1, $statuses->max('total'));
    $maxCategory = max(1, $categories->max('revenue'));
    $maxMonth = max(1, $months->max('total'));
@endphp

<x-admin.shell title="System reports" active="reports">
    <div class="dash-title">
        <h2>System reports</h2>
        <div class="row">
            <form method="GET" action="{{ route('admin.dashboard') }}">
                <select name="range" aria-label="Time range" style="width:auto" onchange="this.form.submit()">
                    @foreach ($ranges as $value => $label)
                        <option value="{{ $value }}" @selected($days === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn btn-outline btn-sm" type="submit">Show</button></noscript>
            </form>
            <a class="btn btn-outline" href="{{ route('admin.reports.export', ['range' => $days]) }}">⬇ Export bookings CSV</a>
        </div>
    </div>

    <div class="grid grid-4">
        <div class="card stat-card">
            <p class="label">Users</p>
            <div class="value">{{ $users->sum() }}</div>
            <div class="sub">{{ $users['customer'] ?? 0 }} customers · {{ $users['provider'] ?? 0 }} providers</div>
        </div>
        <div class="card stat-card">
            <p class="label">Bookings</p>
            <div class="value">{{ $bookingCount }}</div>
            <div class="sub">{{ $completed }} completed</div>
        </div>
        <div class="card stat-card">
            <p class="label">Completed revenue</p>
            <div class="value"><x-money :amount="$revenue" /></div>
            <div class="sub">avg <x-money :amount="$averageJob" /> / job</div>
        </div>
        <div class="card stat-card">
            <p class="label">Avg. rating</p>
            <div class="value">{{ $ratingCount ? number_format((float) $ratingAvg, 2).' ★' : '—' }}</div>
            <div class="sub">{{ $ratingCount }} {{ Str::plural('review', $ratingCount) }} · {{ $acceptRate }}% accept rate</div>
        </div>
    </div>

    <div class="grid grid-2" style="margin-top:18px">
        <div class="card">
            <h3>Bookings by status</h3>
            <div class="bar-chart" style="margin-top:12px">
                @foreach ($statuses as $status => $row)
                    <div class="bar-row">
                        <span>{{ ucfirst($status) }}</span>
                        <div class="track"><div class="fill" style="width:{{ $row['total'] / $maxStatus * 100 }}%;background:{{ $row['color'] }}"></div></div>
                        <span class="num">{{ $row['total'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card">
            <h3>Revenue by category</h3>
            <p class="muted small" style="margin:0 0 10px">Completed bookings only</p>
            <div class="bar-chart">
                @foreach ($categories as $row)
                    <div class="bar-row">
                        <span>{{ $row['category']->icon }} {{ $row['category']->name }}</span>
                        <div class="track"><div class="fill" style="width:{{ $row['revenue'] / $maxCategory * 100 }}%"></div></div>
                        <span class="num"><x-money :amount="$row['revenue']" /></span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:18px">
        <h3>Bookings per month</h3>
        <div class="col-chart">
            @foreach ($months as $month)
                <div class="col"><span class="v">{{ $month['total'] }}</span><div class="b" style="height:{{ $month['total'] / $maxMonth * 85 }}%"></div></div>
            @endforeach
        </div>
        <div class="col-labels">
            @foreach ($months as $month)
                <span>{{ $month['label'] }}</span>
            @endforeach
        </div>
    </div>

    <div class="card" style="margin-top:18px;padding:0">
        <div style="padding:16px 20px 0"><h3>Top providers</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Provider</th><th>Bookings</th><th>Completed</th><th>Revenue</th><th>Rating</th></tr></thead>
                <tbody>
                    @forelse ($topProviders as $provider)
                        <tr>
                            <td><div class="cell-user"><x-avatar :user="$provider" size="sm" /><a href="{{ route('providers.show', $provider) }}">{{ $provider->display_name }}</a></div></td>
                            <td>{{ $provider->bookings_total }}</td>
                            <td>{{ $provider->bookings_done }}</td>
                            <td><b><x-money :amount="$provider->revenue ?? 0" /></b></td>
                            <td><x-rating-line :avg="$provider->rating_avg" :count="$provider->rating_count" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty icon="🧰">No providers yet.</x-empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin.shell>
