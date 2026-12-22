{{-- Customer dashboard frame: sidebar with the four sections, then the page. --}}
@props(['title', 'active'])

@php
    $customer = auth()->user();
    $toReview = $customer->bookingsToReview()->count();
@endphp

<x-layouts.app :title="$title">
    <div class="container">
        <div class="dash">
            <nav class="card dash-nav">
                <div class="who">
                    <x-avatar :user="$customer" />
                    <div><b>{{ $customer->name }}</b><span class="muted small">Customer</span></div>
                </div>
                <a href="{{ route('customer.dashboard') }}" @class(['active' => $active === 'overview'])>🏠 Overview</a>
                <a href="{{ route('customer.bookings.index') }}" @class(['active' => $active === 'bookings'])>
                    📅 My bookings
                    @if ($toReview)
                        <span class="count" title="Completed bookings to review">{{ $toReview }}</span>
                    @endif
                </a>
                <a href="{{ route('customer.reviews.index') }}" @class(['active' => $active === 'reviews'])>⭐ My reviews</a>
                <a href="{{ route('customer.account') }}" @class(['active' => $active === 'account'])>⚙️ Account</a>
            </nav>

            <div class="dash-main">
                @error('booking')
                    <div class="alert alert-warn" role="alert">{{ $message }}</div>
                @enderror
                {{ $slot }}
            </div>
        </div>
    </div>
</x-layouts.app>
