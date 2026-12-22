<x-admin.shell title="Service categories" active="categories">
    <div class="dash-title">
        <h2>Service categories</h2>
        <a class="btn btn-primary" href="{{ route('admin.categories.create') }}">+ Add category</a>
    </div>

    <div class="card" style="padding:0">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Category</th><th>Description</th><th>Services</th><th></th></tr></thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td><div class="cell-user"><span class="cat-icon" style="width:38px;height:38px;font-size:1.2rem">{{ $category->icon }}</span><b>{{ $category->name }}</b></div></td>
                            <td class="muted">{{ $category->description }}</td>
                            <td>{{ $category->services_count }}</td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-outline btn-sm" href="{{ route('admin.categories.edit', $category) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty icon="🗂️">No categories yet.</x-empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin.shell>
