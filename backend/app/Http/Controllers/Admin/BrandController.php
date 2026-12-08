<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BrandController extends Controller
{
    public function index(Request $request)
    {
        $brands = Brand::withCount('products')
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->latest()->paginate(10)->withQueryString();

        return view('pages.admin.brands.index', ['title' => 'Brands', 'brands' => $brands]);
    }

    public function create()
    {
        return view('pages.admin.brands.form', [
            'title' => 'Add Brand',
            'brand' => new Brand(['is_active' => true]),
        ]);
    }

    public function store(Request $request)
    {
        Brand::create($this->validated($request));

        return redirect()->route('admin.brands.index')->with('success', 'Brand created.');
    }

    public function show(Brand $brand)
    {
        $brand->loadCount('products');

        return view('pages.admin.brands.show', [
            'title' => 'Brand Details',
            'brand' => $brand,
            'products' => $brand->products()->latest()->take(10)->get(),
        ]);
    }

    public function edit(Brand $brand)
    {
        return view('pages.admin.brands.form', ['title' => 'Edit Brand', 'brand' => $brand]);
    }

    public function update(Request $request, Brand $brand)
    {
        $brand->update($this->validated($request, $brand));

        return redirect()->route('admin.brands.index')->with('success', 'Brand updated.');
    }

    public function destroy(Brand $brand)
    {
        if ($brand->products()->exists()) {
            return back()->with('error', 'Cannot delete: this brand still has products.');
        }

        $brand->delete();

        return back()->with('success', 'Brand deleted.');
    }

    private function validated(Request $request, ?Brand $brand = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('brands', 'name')->ignore($brand?->id)],
        ]);

        $data['slug'] = Brand::makeSlug($data['name'], $brand?->id);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}