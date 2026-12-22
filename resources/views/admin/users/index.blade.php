<x-admin.shell title="Users" active="users">
    <div class="dash-title">
        <h2>Users</h2>
        <a class="btn btn-primary" href="{{ route('admin.users.create') }}">+ Add user</a>
    </div>

    <form class="toolbar" method="GET" action="{{ route('admin.users.index') }}">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search name or email" aria-label="Search">
        <select name="role" aria-label="Role" onchange="this.form.submit()">
            <option value="">All roles</option>
            @foreach (['customer' => 'Customers', 'provider' => 'Providers', 'admin' => 'Admins'] as $value => $label)
                <option value="{{ $value }}" @selected($filters['role'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="Status" onchange="this.form.submit()">
            <option value="">Any status</option>
            @foreach (['active' => 'Active', 'suspended' => 'Suspended'] as $value => $label)
                <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline btn-sm" type="submit">Search</button>
    </form>

    <div class="card" style="padding:0">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>User</th><th>Role</th><th>Phone</th><th>Joined</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <div class="cell-user">
                                    <x-avatar :user="$user" size="sm" />
                                    <div>
                                        <b>{{ $user->name }}</b>
                                        @if ($user->business_name)
                                            <span class="muted small">· {{ $user->business_name }}</span>
                                        @endif
                                        <div class="muted small">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge-brand">{{ $user->role }}</span></td>
                            <td>{{ $user->phone ?: '—' }}</td>
                            <td class="small">{{ $user->created_at?->format('M j, Y') }}</td>
                            <td><span class="badge badge-{{ $user->status }}">{{ $user->status }}</span></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-outline btn-sm" href="{{ route('admin.users.edit', $user) }}">Edit</a>
                                    @if ($user->is(auth()->user()))
                                        <span class="muted small">(you)</span>
                                    @else
                                        <form method="POST" action="{{ route('admin.users.status', $user) }}"
                                            @unless ($user->isSuspended()) onsubmit="return confirm(@js("Suspend {$user->name}? They will be logged out and can't sign in".($user->isProvider() ? ', and their profile will be hidden' : '').'.'))" @endunless>
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-ghost btn-sm" type="submit">{{ $user->isSuspended() ? 'Activate' : 'Suspend' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                            onsubmit="return confirm(@js("Permanently delete {$user->name}? This also removes their bookings, services and related reviews. Consider suspending instead."))">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty icon="👥">No users match.</x-empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-pager :paginator="$users" style="margin-top:16px" />
</x-admin.shell>
