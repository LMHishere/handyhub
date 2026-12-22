{{-- Add a user ($user is null) or edit one. The role is fixed once the account exists. --}}
@php($role = old('role', $user?->role ?? 'customer'))

<x-admin.shell :title="$user ? 'Edit user' : 'Add user'" active="users">
    <div class="dash-title"><h2>{{ $user ? 'Edit user' : 'Add user' }}</h2></div>

    <form class="card" method="POST" style="max-width:640px" action="{{ $user ? route('admin.users.update', $user) : route('admin.users.store') }}">
        @csrf
        @if ($user)
            @method('PUT')
        @endif

        <div class="form-row">
            <div class="form-group">
                <label for="u-name">Full name</label>
                <input type="text" id="u-name" name="name" required value="{{ old('name', $user?->name) }}">
                @error('name')
                    <div class="error-text" role="alert">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group">
                <label for="u-role">Role</label>
                <select id="u-role" name="role" @disabled($user)
                    onchange="document.getElementById('u-biz').hidden = this.value !== 'provider'">
                    @foreach (['customer', 'provider', 'admin'] as $option)
                        <option value="{{ $option }}" @selected($role === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                @error('role')
                    <div class="error-text" role="alert">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="u-email">Email</label>
            <input type="email" id="u-email" name="email" required value="{{ old('email', $user?->email) }}">
            @error('email')
                <div class="error-text" role="alert">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group" id="u-biz" @if ($role !== 'provider') hidden @endif>
            <label for="u-business">Business name (providers)</label>
            <input type="text" id="u-business" name="business_name" maxlength="100" value="{{ old('business_name', $user?->business_name) }}">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="u-phone">Phone</label>
                <input type="tel" id="u-phone" name="phone" maxlength="20" value="{{ old('phone', $user?->phone) }}">
            </div>
            <div class="form-group">
                <label for="u-password">{{ $user ? 'New password (optional)' : 'Password' }}</label>
                <input type="password" id="u-password" name="password" minlength="6" autocomplete="new-password" @required(! $user)>
                @error('password')
                    <div class="error-text" role="alert">{{ $message }}</div>
                @enderror
            </div>
        </div>

        @unless ($user)
            <p class="hint">Providers added here start approved, with Monday–Friday 9 AM–5 PM working hours.</p>
        @endunless

        <div class="row">
            <a class="btn btn-outline" href="{{ route('admin.users.index') }}">Cancel</a>
            <button class="btn btn-primary" type="submit">{{ $user ? 'Save' : 'Create user' }}</button>
        </div>
    </form>
</x-admin.shell>
