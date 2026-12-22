<x-admin.shell title="Providers & services" active="providers">
    <div class="dash-title"><h2>Providers</h2></div>

    <form class="toolbar" method="GET" action="{{ route('admin.providers.index') }}">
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
                <thead><tr><th>Provider</th><th>Location</th><th>Services</th><th>Rating</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($providers as $provider)
                        @php($state = $provider->isSuspended() ? 'suspended' : ($provider->approved ? 'approved' : ($provider->declined ? 'declined' : 'pending')))
                        <tr>
                            <td>
                                <div class="cell-user">
                                    <x-avatar :user="$provider" size="sm" />
                                    <div><b>{{ $provider->display_name }}</b><div class="muted small">{{ $provider->name }} · {{ $provider->email }}</div></div>
                                </div>
                            </td>
                            <td>{{ $provider->location ?: '—' }}</td>
                            <td>{{ $provider->services_count }}</td>
                            <td><x-rating-line :avg="$provider->rating_avg" :count="$provider->rating_count" /></td>
                            <td><span class="badge badge-{{ $state }}">{{ $state }}</span></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-ghost btn-sm" href="{{ route('providers.show', $provider) }}">View</a>
                                    @include('admin.partials.approval-buttons')
                                    <form method="POST" action="{{ route('admin.users.status', $provider) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-ghost btn-sm" type="submit">{{ $provider->isSuspended() ? 'Activate' : 'Suspend' }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty icon="🧰">No providers in this list.</x-empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="dash-title" style="margin-top:28px"><h2 id="services">Services</h2></div>
    <form class="toolbar" method="GET" action="{{ route('admin.providers.index') }}#services">
        <input type="hidden" name="filter" value="{{ $filter }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search services" aria-label="Search services">
        <select name="category" aria-label="Category" onchange="this.form.submit()">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->icon }} {{ $category->name }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline btn-sm" type="submit">Search</button>
    </form>

    <div class="card" style="padding:0">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Service</th><th>Provider</th><th>Category</th><th>Price</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($services as $service)
                        <tr>
                            <td><b>{{ $service->title }}</b><div class="muted small">{{ $service->duration_label }}</div></td>
                            <td>{{ $service->provider?->display_name ?? '(deleted)' }}</td>
                            <td>{{ $service->category ? $service->category->icon.' '.$service->category->name : '—' }}</td>
                            <td><b><x-money :amount="$service->price" /></b></td>
                            <td><span class="badge badge-{{ $service->active ? 'active' : 'hidden' }}">{{ $service->active ? 'active' : 'hidden' }}</span></td>
                            <td>
                                <div class="actions">
                                    <form method="POST" action="{{ route('admin.services.toggle', $service) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-ghost btn-sm" type="submit">{{ $service->active ? 'Hide' : 'Show' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.services.destroy', $service) }}"
                                        onsubmit="return confirm('Delete this service? Existing bookings keep their record but show &quot;Removed service&quot;.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty icon="🔍">No services match.</x-empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-pager :paginator="$services" style="margin-top:16px" />
</x-admin.shell>
