<x-admin.shell title="All bookings" active="bookings">
    <div class="dash-title"><h2>All bookings</h2></div>

    <form class="toolbar" method="GET" action="{{ route('admin.bookings.index') }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search customer, provider, service or #number" aria-label="Search">
        <select name="status" aria-label="Status" onchange="this.form.submit()">
            <option value="">Any status</option>
            @foreach ($statuses as $option)
                <option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline btn-sm" type="submit">Search</button>
    </form>

    <div class="card" style="padding:0">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>ID</th><th>Customer</th><th>Provider / service</th><th>When</th><th>Price</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        <tr>
                            <td class="small muted">{{ $booking->reference }}</td>
                            <td>{{ $booking->customer?->name ?? '(deleted)' }}</td>
                            <td>
                                <b>{{ $booking->provider?->display_name ?? '(deleted)' }}</b>
                                <div class="muted small">{{ $booking->service?->title ?? 'Removed service' }}</div>
                            </td>
                            <td style="white-space:nowrap">{{ $booking->date->format('M j, Y') }}<div class="muted small">{{ $booking->time_label }}</div></td>
                            <td><x-money :amount="$booking->price" /></td>
                            <td>
                                <form method="POST" action="{{ route('admin.bookings.status', $booking) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" aria-label="Status of {{ $booking->reference }}" style="width:auto;padding:5px 8px" onchange="this.form.submit()">
                                        @foreach ($statuses as $option)
                                            <option value="{{ $option }}" @selected($booking->status === $option)>{{ $option }}</option>
                                        @endforeach
                                    </select>
                                    <noscript><button class="btn btn-ghost btn-sm" type="submit">Save</button></noscript>
                                </form>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.bookings.show', $booking) }}">Details</a>
                                    <form method="POST" action="{{ route('admin.bookings.destroy', $booking) }}" onsubmit="return confirm('Delete this booking and its review (if any)?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty icon="📅">No bookings match.</x-empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-pager :paginator="$bookings" style="margin-top:16px" />
</x-admin.shell>
