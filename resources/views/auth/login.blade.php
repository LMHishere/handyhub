<x-layouts.app title="Log in" class="auth-wrap">
    <div class="card auth-card">
        <h1>Welcome back</h1>
        <p class="muted">Log in to book services or manage your business.</p>

        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Log in</button>
            <div class="error-text" role="alert">{{ $errors->first('email') ?: $errors->first('password') }}</div>
        </form>

        <p class="small" style="text-align:center;margin:8px 0 0">
            No account? <a href="{{ route('register') }}">Sign up</a>
        </p>

        @env('local')
            <div class="demo-box">
                <b>Admin login:</b> admin@handyhub.com / admin123
                <button class="btn btn-outline btn-sm" type="button"
                    onclick="document.getElementById('email').value='admin@handyhub.com';document.getElementById('password').value='admin123'">Fill in</button>
            </div>
        @endenv
    </div>
</x-layouts.app>
