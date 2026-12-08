<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::withCount(['subCategories', 'products'])
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->latest()->paginate(10)->withQueryString();

        return view('pages.admin.categories.index', ['title' => 'Categories', 'categories' => $categories]);
    }

    public function create()
    {
        return view('pages.admin.categories.form', [
            'title' => 'Add Category',
            'category' => new Category(['is_active' => true]),
        ]);
    }

    public function store(Request $request)
    {
        Category::create($this->validated($request));

        return redirect()->route('admin.categories.index')->with('success', 'Category created.');
    }

    public function show(Category $category)
    {
        $category->loadCount(['subCategories', 'products']);

        return view('pages.admin.categories.show', [
            'title' => 'Category Details',
            'category' => $category,
            'subCategories' => $category->subCategories()->orderBy('name')->get(),
        ]);
    }

    public function edit(Category $category)
    {
        return view('pages.admin.categories.form', ['title' => 'Edit Category', 'category' => $category]);
    }

    public function update(Request $request, Category $category)
    {
        $category->update($this->validated($request, $category));

        return redirect()->route('admin.categories.index')->with('success', 'Category updated.');
    }

    public function destroy(Category $category)
    {
        if ($category->subCategories()->exists() || $category->products()->exists()) {
            return back()->with('error', 'Cannot delete: this category still has sub categories or products.');
        }

        if ($category->image) {
            Storage::disk('public')->delete($category->image);
        }

        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($category?->id)],
            'image' => ['nullable', 'image', 'max:2048'],
        ]);

        $data['slug'] = Category::makeSlug($data['name'], $category?->id);
        $data['is_active'] = $request->boolean('is_active');

        unset($data['image']);
        if ($request->hasFile('image')) {
            if ($category?->image) {
                Storage::disk('public')->delete($category->image);
            }
            $data['image'] = $request->file('image')->store('categories', 'public');
        }

        return $data;
    }
}