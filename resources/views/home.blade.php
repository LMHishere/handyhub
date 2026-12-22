<x-layouts.app active="home">
    <section class="hero">
        <div class="container">
            <h1>Find and book trusted local pros in minutes.</h1>
            <p>Cleaning, repairs, tutoring, beauty and more. Compare prices, read real reviews and book a time that suits you.</p>
            <form class="search-bar" method="GET" action="{{ route('services.index') }}">
                <input type="search" name="q" placeholder="What do you need? e.g. deep clean, leak">
                <select name="category">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                <select name="max">
                    <option value="">Any price</option>
                    <option value="50">Under $50</option>
                    <option value="100">Under $100</option>
                    <option value="200">Under $200</option>
                </select>
                <button class="btn btn-accent" type="submit">Search</button>
            </form>
            <div class="hero-stats">
                <div><b>{{ $stats['providers'] }}</b><span>verified providers</span></div>
                <div><b>{{ $stats['services'] }}</b><span>services listed</span></div>
                <div><b>{{ $stats['completed'] }}</b><span>jobs completed</span></div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="row between" style="margin-bottom:18px">
                <h2 style="margin:0">Browse by category</h2>
                <a href="{{ route('services.index') }}">See all services →</a>
            </div>
            <div class="grid grid-4">
                @foreach ($categories as $category)
                    <a class="card cat-card" href="{{ route('services.index', ['category' => $category->id]) }}">
                        <span class="cat-icon">{{ $category->icon }}</span>
                        <b>{{ $category->name }}</b>
                        <span class="muted small">{{ $category->bookable_services_count }} {{ Str::plural('service', $category->bookable_services_count) }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section" style="padding-top:0">
        <div class="container">
            <h2>Top-rated providers</h2>
            <div class="grid grid-auto">
                @forelse ($topProviders as $provider)
                    @php($firstCategory = $provider->services->first()?->category)
                    <a class="card provider-card" href="{{ route('providers.show', $provider) }}">
                        <div class="row">
                            <x-avatar :user="$provider" />
                            <div>
                                <b>{{ $provider->display_name }}</b>
                                <div class="muted small">
                                    @if ($firstCategory){{ $firstCategory->icon }} {{ $firstCategory->name }} · @endif{{ $provider->location }}
                                </div>
                            </div>
                        </div>
                        <x-rating-line :avg="$provider->rating_avg" :count="$provider->rating_count" />
                        <div class="muted small">
                            {{ $provider->active_services_count }} services
                            @if ($provider->min_price !== null)
                                · from <b style="color:var(--brand-ink)"><x-money :amount="$provider->min_price" /></b>
                            @endif
                        </div>
                    </a>
                @empty
                    <x-empty icon="🔍">No providers yet.</x-empty>
                @endforelse
            </div>
        </div>
    </section>

    <section class="section" style="padding-top:0">
        <div class="container">
            <h2 style="margin-bottom:28px">How it works</h2>
            <div class="grid grid-3 steps">
                <div class="card"><h3>Search &amp; compare</h3><p class="muted" style="margin:0">Filter by category, price and rating. Check profiles, photos and reviews.</p></div>
                <div class="card"><h3>Pick a time</h3><p class="muted" style="margin:0">See the provider's real availability and request a slot that works for you.</p></div>
                <div class="card"><h3>Track &amp; review</h3><p class="muted" style="margin:0">Follow your booking from request to completion, then leave a review.</p></div>
            </div>
        </div>
    </section>
</x-layouts.app>
