<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::query()->withCount('services')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => null]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::create($this->attributes($request));

        return redirect()->route('admin.categories.index')->with('status', 'Category saved.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($this->attributes($request));

        return redirect()->route('admin.categories.index')->with('status', 'Category saved.');
    }

    /**
     * Only an unused category can be deleted; its services must be moved first.
     */
    public function destroy(Category $category): RedirectResponse
    {
        $inUse = $category->services()->count();

        if ($inUse > 0) {
            return back()->withErrors(['action' => "Can't delete: {$inUse} ".str('service')->plural($inUse).' use this category. Move them first.']);
        }

        $category->delete();

        return back()->with('status', 'Category deleted.');
    }

    /**
     * @return array{name: string, icon: string, description: ?string}
     */
    private function attributes(CategoryRequest $request): array
    {
        return [
            'name' => $request->string('name')->toString(),
            'icon' => $request->input('icon') ?: '🛠️',
            'description' => $request->input('description'),
        ];
    }
}
