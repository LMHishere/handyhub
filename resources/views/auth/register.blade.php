@php($role = old('role', $selectedRole))

<x-layouts.app title="Sign up" class="auth-wrap">
    <div class="card auth-card">
        <h1>Create your account</h1>
        <p class="muted">Join HandyHub as a customer or a service provider.</p>

        <form method="POST" action="{{ route('register') }}" id="reg-form" novalidate>
            @csrf
            <div class="role-switch">
                <label><input type="radio" name="role" value="customer" @checked($role === 'customer')><b>I need services</b><span class="muted small">Customer</span></label>
                <label><input type="radio" name="role" value="provider" @checked($role === 'provider')><b>I offer services</b><span class="muted small">Provider</span></label>
            </div>

            <div class="form-group">
                <label for="name">Full name</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" autocomplete="name" required>
            </div>

            <div @class(['provider-only', 'hidden' => $role !== 'provider'])>
                <div class="form-group">
                    <label for="business_name">Business name</label>
                    <input type="text" id="business_name" name="business_name" value="{{ old('business_name') }}" placeholder="e.g. Sparkle Clean Co.">
                </div>
                <div class="form-group">
                    <label for="location">Service area</label>
                    <input type="text" id="location" name="location" value="{{ old('location') }}" placeholder="e.g. Downtown">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone (optional)</label>
                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" minlength="6" required>
                    <div class="hint">At least 6 characters</div>
                </div>
                <div class="form-group">
                    <label for="password_confirmation">Confirm password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                </div>
            </div>

            <p @class(['hint', 'provider-only', 'hidden' => $role !== 'provider'])>New provider profiles are reviewed by an admin before they appear in search.</p>
            <button class="btn btn-primary btn-block" type="submit">Create account</button>
            <div class="error-text" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        </form>

        <p class="small" style="text-align:center;margin:8px 0 0">
            Already have an account? <a href="{{ route('login') }}">Log in</a>
        </p>
    </div>

    <script>
        document.querySelectorAll('#reg-form [name=role]').forEach((radio) => radio.addEventListener('change', () => {
            const provider = document.querySelector('#reg-form [name=role]:checked').value === 'provider';
            document.querySelectorAll('.provider-only').forEach((el) => el.classList.toggle('hidden', !provider));
        }));
    </script>
</x-layouts.app>
