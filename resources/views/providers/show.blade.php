<x-layouts.app :title="$provider->display_name" active="services">
    @unless ($provider->isPublicProvider())
        <div class="container" style="padding-top:16px">
            <div class="alert alert-warn">
                Preview: this profile is not public yet ({{ $provider->approved ? 'account suspended' : 'awaiting admin approval' }}).
            </div>
        </div>
    @endunless

    <div class="profile-cover"></div>
    <div class="container">
        <div class="profile-head">
            <x-avatar :user="$provider" size="lg" />
            <div class="info">
                <h1 style="margin-bottom:4px">{{ $provider->display_name }}</h1>
                <div class="row muted small">
                    <span>👤 {{ $provider->name }}</span>
                    @if ($provider->location)
                        <span>📍 {{ $provider->location }}</span>
                    @endif
                    <span>✅ {{ $provider->completed_jobs_count }} jobs done</span>
                </div>
                <div class="row" style="margin-top:6px">
                    <x-rating-line :avg="$provider->rating_avg" :count="$provider->rating_count" />
                    @foreach ($categories as $category)
                        <span class="badge badge-brand">{{ $category->icon }} {{ $category->name }}</span>
                    @endforeach
                </div>
            </div>
            @if ($isOwner)
                <a class="btn btn-outline" href="{{ route('provider.dashboard') }}">Edit profile</a>
            @endif
        </div>

        <div class="profile-layout">
            <div class="stack">
                <div class="card">
                    <h2>About</h2>
                    <p style="white-space:pre-line">{{ $provider->bio ?: 'This provider has not added a description yet.' }}</p>
                    <div class="muted small"><b>Working hours:</b> {{ $provider->working_hours_label }}</div>
                </div>

                <div class="card">
                    <h2>Services &amp; prices</h2>
                    @forelse ($services as $service)
                        <div class="service-row" @if ($selectedServiceId === $service->id) style="background:var(--brand-soft)" @endif>
                            <x-service-thumb :service="$service" />
                            <div class="body">
                                <b>{{ $service->title }}</b>
                                @unless ($service->active)
                                    <span class="badge badge-hidden">inactive</span>
                                @endunless
                                <div class="muted small">{{ $service->description }}</div>
                                <div class="row small muted" style="margin-top:4px">
                                    ⏱ {{ $service->duration_label }}
                                    @if ($service->rating_count)
                                        · <x-rating-line :avg="$service->rating_avg" :count="$service->rating_count" />
                                    @endif
                                </div>
                            </div>
                            <div style="text-align:right">
                                <x-money class="price" :amount="$service->price" />
                                @if ($service->active && $provider->isPublicProvider())
                                    <div><a class="btn btn-outline btn-sm" style="margin-top:6px" data-pick="{{ $service->id }}"
                                        href="{{ route('providers.show', [$provider, 'service' => $service->id]) }}#booking-panel">Select</a></div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <x-empty icon="🧰">No services listed yet.</x-empty>
                    @endforelse
                </div>

                @if (! empty($provider->gallery))
                    <div class="card">
                        <h2>Photos</h2>
                        <div class="gallery">
                            @foreach ($provider->gallery as $photo)
                                <figure><a href="{{ asset('storage/'.$photo) }}" target="_blank" rel="noopener"><img src="{{ asset('storage/'.$photo) }}" alt="Work photo"></a></figure>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="card">
                    <h2>Reviews</h2>
                    @if ($reviews->isNotEmpty())
                        <div class="rating-summary" style="margin-bottom:12px">
                            <div>
                                <div class="rating-big">{{ number_format((float) $provider->rating_avg, 1) }}</div>
                                <x-stars :rating="$provider->rating_avg" />
                                <div class="muted small">{{ $provider->rating_count }} {{ Str::plural('review', $provider->rating_count) }}</div>
                            </div>
                            <div style="flex:1;min-width:200px">
                                @foreach ($ratingDistribution as $stars => $count)
                                    <div class="dist-row">
                                        <span>{{ $stars }} ★</span>
                                        <div class="dist-bar"><span style="width:{{ $reviews->count() ? round($count / $reviews->count() * 100) : 0 }}%"></span></div>
                                        <span>{{ $count }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @foreach ($reviews as $review)
                            <div class="review">
                                <div class="review-head">
                                    <x-avatar :user="$review->customer" size="sm" />
                                    <div>
                                        <b>{{ $review->customer?->name ?? 'Customer' }}</b>
                                        <div class="muted small">{{ $review->created_at->format('M j, Y') }} · {{ $review->service?->title }}</div>
                                    </div>
                                    <div style="margin-left:auto"><x-stars :rating="$review->rating" /></div>
                                </div>
                                <div>{{ $review->comment }}</div>
                                @if ($review->reply)
                                    <div class="review-reply"><b>Response from {{ $provider->display_name }}:</b> {{ $review->reply }}</div>
                                @endif
                            </div>
                        @endforeach
                    @else
                        <x-empty icon="💬">No reviews yet. Be the first to book!</x-empty>
                    @endif
                </div>
            </div>

            @include('providers.partials.booking-panel')
        </div>
    </div>
</x-layouts.app>
