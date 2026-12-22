{{-- Add a service ($service is null) or edit one. --}}
@use('App\Models\Service')

<x-provider.shell :title="$service ? 'Edit service' : 'Add a service'" active="services">
    <div class="dash-title"><h2>{{ $service ? 'Edit service' : 'Add a service' }}</h2></div>

    <form class="card" method="POST" enctype="multipart/form-data" style="max-width:640px"
        action="{{ $service ? route('provider.services.update', $service) : route('provider.services.store') }}">
        @csrf
        @if ($service)
            @method('PUT')
        @endif

        <div class="form-group">
            <label for="s-title">Service title</label>
            <input type="text" id="s-title" name="title" maxlength="80" required value="{{ old('title', $service?->title) }}">
            @error('title')
                <div class="error-text" role="alert">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="s-category">Category</label>
                <select id="s-category" name="category_id">
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('category_id', $service?->category_id) === $category->id)>{{ $category->icon }} {{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id')
                    <div class="error-text" role="alert">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group">
                <label for="s-price">Price ($)</label>
                <input type="text" id="s-price" inputmode="decimal" name="price" placeholder="e.g. 50" required
                    value="{{ old('price', $service ? (float) $service->price : '') }}">
                @error('price')
                    <div class="error-text" role="alert">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="s-duration">Duration</label>
                <select id="s-duration" name="duration">
                    @foreach (Service::DURATIONS as $minutes)
                        <option value="{{ $minutes }}" @selected((int) old('duration', $service?->duration ?? 60) === $minutes)>{{ Service::describeDuration($minutes) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>&nbsp;</label>
                <input type="hidden" name="active" value="0">
                <label class="check"><input type="checkbox" name="active" value="1" @checked(old('active', $service?->active ?? true))> Visible to customers</label>
            </div>
        </div>

        <div class="form-group">
            <label for="s-description">Description</label>
            <textarea id="s-description" name="description" maxlength="600" placeholder="What's included?">{{ old('description', $service?->description) }}</textarea>
            @error('description')
                <div class="error-text" role="alert">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="s-image">Image</label>
            <div class="row">
                @if ($service?->image)
                    <div style="width:120px"><x-service-thumb :service="$service" /></div>
                    <label class="check"><input type="checkbox" name="remove_image" value="1"> Remove image</label>
                @endif
                <input type="file" id="s-image" name="image" accept="image/jpeg,image/png,image/webp,image/gif" style="width:auto">
            </div>
            <div class="hint">JPG, PNG, WebP or GIF, under 4 MB.{{ $service?->image ? ' A new image replaces the current one.' : '' }}</div>
            @error('image')
                <div class="error-text" role="alert">{{ $message }}</div>
            @enderror
        </div>

        <div class="row">
            <a class="btn btn-outline" href="{{ route('provider.services.index') }}">Cancel</a>
            <button class="btn btn-primary" type="submit">{{ $service ? 'Save changes' : 'Add service' }}</button>
        </div>
    </form>
</x-provider.shell>
