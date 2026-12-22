@php
    $provider = auth()->user();
    $gallery = $provider->gallery ?? [];
@endphp

<x-provider.shell title="Profile & photos" active="profile">
    <div class="dash-title"><h2>Profile &amp; photos</h2></div>

    <div class="grid grid-2">
        <div class="card">
            <h3>Business profile</h3>

            <div class="row" style="margin:10px 0 16px">
                <x-avatar :user="$provider" size="lg" />
                <form method="POST" action="{{ route('provider.profile.avatar.update') }}" enctype="multipart/form-data">
                    @csrf
                    <label class="btn btn-outline btn-sm">Upload logo / photo
                        <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" hidden onchange="this.form.submit()">
                    </label>
                    <noscript><button class="btn btn-outline btn-sm" type="submit">Upload</button></noscript>
                </form>
                @if ($provider->avatar)
                    <form method="POST" action="{{ route('provider.profile.avatar.destroy') }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-ghost btn-sm" type="submit">Remove</button>
                    </form>
                @endif
            </div>
            @error('avatar')
                <div class="error-text" role="alert" style="margin-top:-8px;margin-bottom:12px">{{ $message }}</div>
            @enderror

            <form method="POST" action="{{ route('provider.profile.update') }}">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label for="p-business">Business name</label>
                    <input type="text" id="p-business" name="business_name" maxlength="100" required value="{{ old('business_name', $provider->business_name) }}">
                    @error('business_name')
                        <div class="error-text" role="alert">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-group">
                    <label for="p-location">Service area / location</label>
                    <input type="text" id="p-location" name="location" maxlength="120" value="{{ old('location', $provider->location) }}">
                    @error('location')
                        <div class="error-text" role="alert">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-group">
                    <label for="p-bio">About your business</label>
                    <textarea id="p-bio" name="bio" rows="6" maxlength="1500" placeholder="Experience, what makes you different, certifications…">{{ old('bio', $provider->bio) }}</textarea>
                    @error('bio')
                        <div class="error-text" role="alert">{{ $message }}</div>
                    @enderror
                </div>
                <button class="btn btn-primary" type="submit">Save profile</button>
            </form>
        </div>

        <div class="card">
            <h3>Photo gallery</h3>
            <p class="muted small">Show customers your work. Up to {{ \App\Http\Controllers\Provider\GalleryController::MAX_PHOTOS }} photos.</p>

            <form method="POST" action="{{ route('provider.gallery.store') }}" enctype="multipart/form-data">
                @csrf
                <label class="upload-drop">📷 Click to upload photos
                    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple onchange="this.form.submit()">
                </label>
                <noscript><button class="btn btn-outline btn-sm" type="submit" style="margin-top:8px">Upload</button></noscript>
            </form>
            @foreach (['photos', 'photos.*'] as $field)
                @error($field)
                    <div class="error-text" role="alert">{{ $message }}</div>
                @enderror
            @endforeach

            <div class="gallery" style="margin-top:14px">
                @forelse ($gallery as $index => $photo)
                    <figure>
                        <a href="{{ asset('storage/'.$photo) }}" target="_blank" rel="noopener"><img src="{{ asset('storage/'.$photo) }}" alt="Gallery photo {{ $index + 1 }}"></a>
                        <form method="POST" action="{{ route('provider.gallery.destroy', $index) }}">
                            @csrf
                            @method('DELETE')
                            <button class="remove" type="submit" title="Remove">×</button>
                        </form>
                    </figure>
                @empty
                    <p class="muted small" style="grid-column:1/-1">No photos yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-provider.shell>
