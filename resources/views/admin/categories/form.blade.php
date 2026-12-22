{{-- Add a category ($category is null) or edit one. --}}
<x-admin.shell :title="$category ? 'Edit category' : 'Add category'" active="categories">
    <div class="dash-title"><h2>{{ $category ? 'Edit category' : 'Add category' }}</h2></div>

    <form class="card" method="POST" style="max-width:560px"
        action="{{ $category ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($category)
            @method('PUT')
        @endif

        <div class="form-row">
            <div class="form-group">
                <label for="c-name">Name</label>
                <input type="text" id="c-name" name="name" maxlength="40" required value="{{ old('name', $category?->name) }}">
                @error('name')
                    <div class="error-text" role="alert">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group">
                <label for="c-icon">Icon (emoji)</label>
                <input type="text" id="c-icon" name="icon" maxlength="16" value="{{ old('icon', $category?->icon ?? '🛠️') }}">
                @error('icon')
                    <div class="error-text" role="alert">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="c-description">Description</label>
            <textarea id="c-description" name="description" maxlength="200">{{ old('description', $category?->description) }}</textarea>
            @error('description')
                <div class="error-text" role="alert">{{ $message }}</div>
            @enderror
        </div>

        <div class="row">
            <a class="btn btn-outline" href="{{ route('admin.categories.index') }}">Cancel</a>
            <button class="btn btn-primary" type="submit">Save</button>
        </div>
    </form>
</x-admin.shell>
