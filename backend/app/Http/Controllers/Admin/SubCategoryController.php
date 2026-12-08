<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubCategoryController extends Controller
{
    public function index(Request $request)
    {
        $subCategories = SubCategory::with('category')
            ->withCount('products')
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->category_id, fn ($q, $id) => $q->where('category_id', $id))
            ->latest()->paginate(10)->withQueryString();

        return view('pages.admin.sub-categories.index', [
            'title' => 'Sub Categories',
            'subCategories' => $subCategories,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create()
    {
        return view('pages.admin.sub-categories.form', [
            'title' => 'Add Sub Category',
            'subCategory' => new SubCategory(['is_active' => true]),
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request)
    {
        SubCategory::create($this->validated($request));

        return redirect()->route('admin.sub-categories.index')->with('success', 'Sub category created.');
    }

    public function show(SubCategory $subCategory)
    {
        $subCategory->load('category')->loadCount('products');

        return view('pages.admin.sub-categories.show', [
            'title' => 'Sub Category Details',
            'subCategory' => $subCategory,
            'products' => $subCategory->products()->latest()->take(10)->get(),
        ]);
    }

    public function edit(SubCategory $subCategory)
    {
        return view('pages.admin.sub-categories.form', [
            'title' => 'Edit Sub Category',
            'subCategory' => $subCategory,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function update(Request $request, SubCategory $subCategory)
    {
        $subCategory->update($this->validated($request, $subCategory));

        return redirect()->route('admin.sub-categories.index')->with('success', 'Sub category updated.');
    }

    public function destroy(SubCategory $subCategory)
    {
        if ($subCategory->products()->exists()) {
            return back()->with('error', 'Cannot delete: this sub category still has products.');
        }

        $subCategory->delete();

        return back()->with('success', 'Sub category deleted.');
    }

    private function validated(Request $request, ?SubCategory $subCategory = null): array
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('sub_categories', 'name')
                    ->where('category_id', $request->category_id)
                    ->ignore($subCategory?->id),
            ],
        ]);

        $data['slug'] = SubCategory::makeSlug($data['name'], $subCategory?->id);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}