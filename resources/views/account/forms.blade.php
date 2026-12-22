{{-- Name/phone and password forms, shared by every role's Account page. --}}
@php($user = auth()->user())

<div class="grid grid-2">
    <form class="card" method="POST" action="{{ route('account.profile') }}">
        @csrf
        @method('PUT')
        <h3>Profile</h3>
        <div class="form-group">
            <label for="a-name">Full name</label>
            <input type="text" id="a-name" name="name" required value="{{ old('name', $user->name) }}">
            @error('name', 'profile')
                <div class="error-text" role="alert">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group">
            <label for="a-email">Email</label>
            <input type="email" id="a-email" value="{{ $user->email }}" disabled>
        </div>
        <div class="form-group">
            <label for="a-phone">Phone</label>
            <input type="tel" id="a-phone" name="phone" maxlength="20" value="{{ old('phone', $user->phone) }}">
            @if ($user->isProvider())
                <div class="hint">Shared with customers once you accept their booking.</div>
            @endif
            @error('phone', 'profile')
                <div class="error-text" role="alert">{{ $message }}</div>
            @enderror
        </div>
        <button class="btn btn-primary" type="submit">Save changes</button>
    </form>

    <form class="card" method="POST" action="{{ route('account.password') }}">
        @csrf
        @method('PUT')
        <h3>Change password</h3>
        <div class="form-group">
            <label for="a-current">Current password</label>
            <input type="password" id="a-current" name="current_password" required autocomplete="current-password">
        </div>
        <div class="form-group">
            <label for="a-new">New password</label>
            <input type="password" id="a-new" name="password" minlength="6" required autocomplete="new-password">
        </div>
        <button class="btn btn-outline" type="submit">Update password</button>
        <div class="error-text" role="alert">{{ $errors->password->first() }}</div>
    </form>
</div>
