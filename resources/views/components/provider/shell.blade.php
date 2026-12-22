{{-- Provider dashboard frame: sidebar with the seven sections, the approval notice, then the page. --}}
@props(['title', 'active'])

@php
    $provider = auth()->user();
    $pendingCount = $provider->providerBookings()->where('status', \App\Models\Booking::STATUS_PENDING)->count();
    $links = [
        'overview' => ['🏠 Overview', route('provider.dashboard')],
        'bookings' => ['📅 Bookings', route('provider.bookings.index')],
        'services' => ['🧰 Services & prices', route('provider.services.index')],
        'profile' => ['🪪 Profile & photos', route('provider.profile.edit')],
        'availability' => ['🕒 Availability', route('provider.availability.edit')],
        'reviews' => ['⭐ Reviews', route('provider.reviews.index')],
        'account' => ['⚙️ Account', route('provider.account')],
    ];
@endphp

<x-layouts.app :title="$title">
    <div class="container">
        <div class="dash">
            <nav class="card dash-nav">
                <div class="who">
                    <x-avatar :user="$provider" />
                    <div><b>{{ $provider->display_name }}</b><span class="muted small">Service provider</span></div>
                </div>
                @foreach ($links as $key => [$label, $url])
                    <a href="{{ $url }}" @class(['active' => $active === $key])>
                        {{ $label }}
                        @if ($key === 'bookings' && $pendingCount)
                            <span class="count" title="Requests awaiting your reply">{{ $pendingCount }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="dash-main">
                @if (! $provider->approved && $provider->declined)
                    <div class="alert alert-warn" style="background:var(--danger-soft);color:#7a2620">
                        <b>Request declined.</b> An admin declined your provider request, so your profile stays hidden from customers. Please contact support.
                    </div>
                @elseif (! $provider->approved)
                    <div class="alert alert-warn">
                        <b>Awaiting approval.</b> Your request has been sent to the admin. Your profile is hidden from customers until it is approved.
                        You can set up your services and profile in the meantime.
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
