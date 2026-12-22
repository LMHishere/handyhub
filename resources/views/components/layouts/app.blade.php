@props(['title' => null, 'active' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ? $title.' — HandyHub' : 'HandyHub' }}</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
    <header class="site-header" id="site-header">
        <div class="container">
            <a class="logo" href="{{ route('home') }}"><span class="logo-mark">H</span>HandyHub</a>
            <button class="nav-toggle" type="button" aria-label="Menu"
                onclick="document.getElementById('site-header').classList.toggle('open')">☰</button>
            <nav class="nav-links">
                <a href="{{ route('home') }}" @class(['active' => $active === 'home'])>Home</a>
                <a href="{{ route('services.index') }}" @class(['active' => $active === 'services'])>Browse services</a>
                @guest
                    <a href="{{ route('register', ['role' => 'provider']) }}">Become a provider</a>
                @endguest
            </nav>
            <div class="nav-user">
                @auth
                    <span class="who">
                        <span class="avatar avatar-sm" style="background:var(--brand)">{{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}</span>
                        {{ Str::before(auth()->user()->name, ' ') }}
                    </span>
                    <a class="btn btn-outline btn-sm" href="{{ route(auth()->user()->dashboardRoute()) }}">Dashboard</a>
                    <form method="POST" action="{{ route('logout') }}" style="display:inline">
                        @csrf
                        <button class="btn btn-ghost btn-sm" type="submit">Log out</button>
                    </form>
                @else
                    <a class="btn btn-ghost btn-sm" href="{{ route('login') }}">Log in</a>
                    <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Sign up</a>
                @endauth
            </div>
        </div>
    </header>

    <main {{ $attributes }}>
        {{ $slot }}
    </main>

    <footer class="site-footer">
        <div class="container">
            <div><b style="color:#fff">HandyHub</b> — book trusted local services.</div>
            <div><a href="{{ route('services.index') }}">Browse</a> · <a href="{{ route('register', ['role' => 'provider']) }}">List your service</a></div>
        </div>
    </footer>

    @if (session('status'))
        <div class="toast-host"><div class="toast" id="flash-toast">{{ session('status') }}</div></div>
        <script>setTimeout(() => document.getElementById('flash-toast')?.remove(), 4000);</script>
    @endif
</body>
</html>
