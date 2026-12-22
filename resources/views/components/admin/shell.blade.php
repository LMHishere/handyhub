{{-- Admin dashboard frame: sidebar, the new provider requests (on every page), then the page. --}}
@props(['title', 'active'])

@php
    $admin = auth()->user();
    $requests = \App\Models\User::query()->awaitingApproval()->withCount('services')->get();
    $flagCount = \App\Models\Review::query()->where('flagged', true)->count();
    $links = [
        'reports' => ['📊 Reports', route('admin.dashboard'), 0],
        'users' => ['👥 Users', route('admin.users.index'), 0],
        'categories' => ['🗂️ Categories', route('admin.categories.index'), 0],
        'providers' => ['🧰 Providers & services', route('admin.providers.index'), $requests->count()],
        'bookings' => ['📅 Bookings', route('admin.bookings.index'), 0],
        'reviews' => ['⭐ Reviews', route('admin.reviews.index'), $flagCount],
        'account' => ['⚙️ Account', route('admin.account'), 0],
    ];
@endphp

<x-layouts.app :title="$title">
    <div class="container">
        <div class="dash">
            <nav class="card dash-nav">
                <div class="who">
                    <x-avatar :user="$admin" />
                    <div><b>{{ $admin->name }}</b><span class="muted small">Administrator</span></div>
                </div>
                @foreach ($links as $key => [$label, $url, $count])
                    <a href="{{ $url }}" @class(['active' => $active === $key])>
                        {{ $label }}
                        @if ($count)
                            <span class="count">{{ $count }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="dash-main">
                @if ($requests->isNotEmpty())
                    <div class="card" style="margin-bottom:18px;border-color:var(--accent);background:var(--accent-soft)">
                        <h3>🔔 {{ $requests->count() }} new provider {{ Str::plural('request', $requests->count()) }}</h3>
                        <p class="muted small" style="margin:0 0 6px">These providers are hidden from customers until you approve them.</p>
                        @foreach ($requests as $provider)
                            <div class="service-row">
                                <x-avatar :user="$provider" />
                                <div class="body">
                                    <b>{{ $provider->display_name }}</b>
                                    <div class="muted small">
                                        {{ $provider->name }} · {{ $provider->email }}@if ($provider->phone) · {{ $provider->phone }}@endif
                                        @if ($provider->location) · 📍 {{ $provider->location }}@endif
                                    </div>
                                    <div class="muted small">
                                        Signed up {{ $provider->created_at?->format('M j, Y g:i A') }} · {{ $provider->services_count }} {{ Str::plural('service', $provider->services_count) }} added
                                    </div>
                                </div>
                                <div class="row" style="gap:6px">
                                    <a class="btn btn-ghost btn-sm" href="{{ route('providers.show', $provider) }}">View profile</a>
                                    @include('admin.partials.approval-buttons')
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($errors->has('action'))
                    <div class="alert alert-warn" role="alert">{{ $errors->first('action') }}</div>
                @endif
                {{ $slot }}
            </div>
        </div>
    </div>
</x-layouts.app>
