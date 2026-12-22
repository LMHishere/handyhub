<x-provider.shell title="Services & prices" active="services">
    <div class="dash-title">
        <h2>Services &amp; prices</h2>
        <a class="btn btn-primary" href="{{ route('provider.services.create') }}">+ Add service</a>
    </div>

    <div class="card" style="padding:0">
        <div class="table-wrap">
            <table class="table">
                @if ($services->isEmpty())
                    <tr><td><x-empty icon="🧰">No services yet. Click “Add service” to list your first one.</x-empty></td></tr>
                @else
                    <thead>
                        <tr><th>Service</th><th>Category</th><th>Price</th><th>Duration</th><th>Bookings</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($services as $service)
                            <tr>
                                <td><div class="cell-user"><x-service-thumb class="thumb-sm" :service="$service" /><b>{{ $service->title }}</b></div></td>
                                <td>
                                    @if ($service->category)
                                        {{ $service->category->icon }} {{ $service->category->name }}
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                                <td><b><x-money :amount="$service->price" /></b></td>
                                <td>{{ $service->duration_label }}</td>
                                <td>{{ $service->bookings_count }}</td>
                                <td>
                                    <span class="badge badge-{{ $service->active ? 'active' : 'hidden' }}">{{ $service->active ? 'active' : 'hidden' }}</span>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a class="btn btn-outline btn-sm" href="{{ route('provider.services.edit', $service) }}">Edit</a>
                                        <form method="POST" action="{{ route('provider.services.toggle', $service) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-ghost btn-sm" type="submit">{{ $service->active ? 'Hide' : 'Show' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('provider.services.destroy', $service) }}"
                                            onsubmit="return confirm('Delete this service permanently?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                @endif
            </table>
        </div>
    </div>
</x-provider.shell>
