<x-layouts.app title="Browse services" active="services" class="container">
    <div class="search-layout">
        <aside class="card filters">
            <h3>Filters</h3>
            <form method="GET" action="{{ route('services.index') }}" id="filters">
                <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                <div class="form-group">
                    <label for="f-q">Keyword</label>
                    <input type="search" id="f-q" name="q" value="{{ $filters['q'] }}" placeholder="Service or provider">
                </div>
                <div class="form-group">
                    <label for="f-cat">Category</label>
                    <select id="f-cat" name="category">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>{{ $category->icon }} {{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Price range ($)</label>
                    <div class="form-row">
                        <input type="number" name="min" min="0" value="{{ $filters['min'] }}" placeholder="Min" aria-label="Minimum price">
                        <input type="number" name="max" min="0" value="{{ $filters['max'] }}" placeholder="Max" aria-label="Maximum price">
                    </div>
                </div>
                <div class="form-group">
                    <label for="f-rating">Minimum rating</label>
                    <select id="f-rating" name="rating">
                        <option value="">Any rating</option>
                        @foreach (\App\Http\Controllers\ServiceController::MIN_RATINGS as $minimum)
                            <option value="{{ $minimum }}" @selected($filters['rating'] === $minimum)>{{ $minimum }} ★ &amp; up</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="f-loc">Location</label>
                    <select id="f-loc" name="location">
                        <option value="">Anywhere</option>
                        @foreach ($locations as $location)
                            <option @selected($filters['location'] === $location)>{{ $location }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Search</button>
                <a href="{{ route('services.index') }}" class="btn btn-outline btn-block" style="margin-top:8px">Clear filters</a>
            </form>
        </aside>

        <section>
            <div class="results-head">
                <div>
                    <h2 style="margin:0">Services</h2>
                    <span class="muted small">{{ $services->total() }} {{ Str::plural('result', $services->total()) }}</span>
                </div>
                <select id="sort" style="width:auto" aria-label="Sort"
                    onchange="const f = document.getElementById('filters'); f.sort.value = this.value; f.submit();">
                    @foreach (['rating' => 'Sort: Top rated', 'price-asc' => 'Price: low to high', 'price-desc' => 'Price: high to low', 'reviews' => 'Most reviewed', 'new' => 'Newest'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-auto">
                @forelse ($services as $service)
                    <a class="card service-card" href="{{ route('providers.show', ['provider' => $service->provider_id, 'service' => $service->id]) }}">
                        <x-service-thumb :service="$service" />
                        <div>
                            <span class="badge badge-brand">{{ $service->category->icon }} {{ $service->category->name }}</span>
                            <h3 style="margin-top:8px">{{ $service->title }}</h3>
                            <p class="muted small" style="margin:0">{{ Str::limit($service->description, 90) }}</p>
                        </div>
                        <div class="provider-mini">
                            <x-avatar :user="$service->provider" size="sm" />
                            {{ $service->provider->display_name }}@if ($service->provider->location) · {{ $service->provider->location }}@endif
                        </div>
                        <div class="meta">
                            <x-rating-line :avg="$service->provider_rating_avg" :count="$service->provider_rating_count" />
                            <x-money class="price" :amount="$service->price" />
                        </div>
                        <div class="muted small">⏱ {{ $service->duration_label }}</div>
                    </a>
                @empty
                    <div class="card" style="grid-column:1/-1">
                        @if ($anyListed)
                            <x-empty icon="🔍">No services match your filters. Try widening your search.</x-empty>
                        @else
                            <x-empty icon="🧰">No services have been listed yet. <a href="{{ route('register', ['role' => 'provider']) }}">Offer your service</a></x-empty>
                        @endif
                    </div>
                @endforelse
            </div>

            <x-pager :paginator="$services" style="margin-top:20px" />
        </section>
    </div>
</x-layouts.app>
