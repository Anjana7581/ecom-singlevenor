<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SubCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with(['category', 'subCategory', 'brand', 'variants'])
            ->when($request->q, fn ($q, $s) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%")
            ))
            ->when($request->category_id, fn ($q, $id) => $q->where('category_id', $id))
            ->latest()->paginate(10)->withQueryString();

        return view('pages.admin.products.index', [
            'title' => 'Products',
            'products' => $products,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create()
    {
        return view('pages.admin.products.form', $this->formData(
            new Product(['is_active' => true, 'stock' => 0, 'unit' => 'pcs']),
            'Add Product'
        ));
    }

    public function store(Request $request)
    {
        $product = Product::create($this->validated($request));

        $this->saveVariants($request, $product);

        $this->notifyLowStock($product, null);

        return redirect()->route('admin.products.index')->with('success', 'Product created.');
    }

    public function show(Product $product)
    {
        $product->load(['category', 'subCategory', 'brand', 'reviews.user', 'variants']);

        $stockCount = (int) $product->stock;

        $soldCount = \DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.product_id', $product->id)
            ->whereIn('orders.status', ['delivered', 'completed'])
            ->sum('order_items.qty');

        $returnedCount = \DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.product_id', $product->id)
            ->whereIn('orders.status', ['returned', 'refunded', 'cancelled'])
            ->sum('order_items.qty');

        // units ordered per variant (cancelled orders not counted) — shown in the Colours table
        $variantOrdered = \DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.product_id', $product->id)
            ->whereNotNull('order_items.variant_id')
            ->where('orders.status', '!=', 'cancelled')
            ->groupBy('order_items.variant_id')
            ->selectRaw('order_items.variant_id as variant_id, SUM(order_items.qty) as qty')
            ->pluck('qty', 'variant_id');

        $reviews = $product->reviews()->with('user')->latest()->get();
        $avgRating = $reviews->avg('rating') ?? 0;

        return view('pages.admin.products.show', [
            'title' => 'Product Details',
            'product' => $product,
            'stockCount' => $stockCount,
            'soldCount' => (int) $soldCount,
            'returnedCount' => (int) $returnedCount,
            'variantOrdered' => $variantOrdered,
            'reviews' => $reviews,
            'avgRating' => round($avgRating, 1),
        ]);
    }

    public function edit(Product $product)
    {
        $product->loadMissing('variants');

        return view('pages.admin.products.form', $this->formData($product, 'Edit Product'));
    }

    public function update(Request $request, Product $product)
    {
        $oldStock = (int) $product->stock;

        $product->update($this->validated($request, $product));

        $this->saveVariants($request, $product);

        $this->notifyLowStock($product, $oldStock);

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }
public function deleteGalleryImage(Product $product, Request $request)
{
    $request->validate([
        'path' => ['required', 'string'],
    ]);

    $gallery = $product->gallery ?? [];
    $path = $request->input('path');

    // Make sure the image belongs to this product
    if (! in_array($path, $gallery, true)) {
        return response()->json([
            'success' => false,
            'message' => 'Gallery image not found.',
        ], 404);
    }

    // Delete image from storage
    Storage::disk('public')->delete($path);

    // Remove image from product gallery
    $gallery = array_values(array_diff($gallery, [$path]));

    $product->update([
        'gallery' => $gallery ?: null,
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Gallery image deleted successfully.',
    ]);
}
    public function destroy(Product $product)
    {
        $product->loadMissing('variants');

        foreach ($product->variants as $variant) {
            if ($variant->image) {
                Storage::disk('public')->delete($variant->image);
            }
        }

        foreach (array_filter([$product->image, ...($product->gallery ?? [])]) as $path) {
            Storage::disk('public')->delete($path);
        }

        $product->delete();

        return back()->with('success', 'Product deleted.');
    }

    /**
     * Low stock = 5 or less.
     * Notify only once when stock crosses from above 5 to 5 or below,
     * so editing same product again does not spam notifications.
     */
    private function notifyLowStock(Product $product, ?int $oldStock): void
    {
        $newStock = (int) $product->fresh()->stock;

        if ($newStock > 5) {
            return;
        }

        // On update: if it was already low before, don't notify again
        if ($oldStock !== null && $oldStock <= 5) {
            return;
        }

        // On create/update: avoid duplicate if one already sent today for same product
        $alreadySent = AdminNotification::where('type', 'low_stock')
            ->where('link', '/admin/products/' . $product->id)
            ->whereDate('created_at', today())
            ->exists();

        if ($alreadySent) {
            return;
        }

        if ($newStock === 0) {
            AdminNotification::notifyAdmin(
                'low_stock',
                'Out of Stock — ' . $product->name,
                'Stock is 0. Please restock.',
                '/admin/products/' . $product->id
            );
        } else {
            AdminNotification::notifyAdmin(
                'low_stock',
                'Low Stock — ' . $product->name,
                'Only ' . $newStock . ' left in stock.',
                '/admin/products/' . $product->id
            );
        }
    }

    private function formData(Product $product, string $title): array
    {
        return [
            'title' => $title,
            'product' => $product,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'brands' => Brand::orderBy('name')->pluck('name', 'id'),
            'subCategories' => SubCategory::orderBy('name')->get(['id', 'name', 'category_id']),
        ];
    }

    /**
     * Save colour variants: name + image + stock per colour.
     * Optional — if no variant rows are sent, all old variants are removed
     * and products.stock (from the form) stays as-is.
     * If variant rows exist, products.stock becomes sum of variant stock,
     * so every colour MUST have its own stock number (the form now requires it).
     */
    private function saveVariants(Request $request, Product $product): void
    {
        // 'idx' remembers the row's position in the form, so an uploaded photo always
        // goes to the right colour even if the admin left an empty row in between.
        $rows = collect($request->input('variants', []))
            ->map(fn ($row, $idx) => [
                'idx' => $idx,
                'id' => $row['id'] ?? null,
                'name' => trim((string) ($row['name'] ?? '')),
                'stock' => (int) ($row['stock'] ?? 0),
            ])
            ->filter(fn ($row) => $row['name'] !== '')
            ->values();

        $files = (array) $request->file('variant_images', []);
        $removeImageIds = collect((array) $request->input('remove_variant_image', []))
            ->map(fn ($v) => (int) $v)->all();

        // No variant rows = product has no colours. Delete old variants + their images.
        if ($rows->isEmpty()) {
            foreach ($product->variants()->get() as $old) {
                if ($old->image) {
                    Storage::disk('public')->delete($old->image);
                }
                $old->delete();
            }

            return;
        }

        $keepIds = [];

        foreach ($rows as $i => $row) {
            $variant = null;

            if (! empty($row['id'])) {
                $variant = $product->variants()->where('id', $row['id'])->first();
            }

            $data = [
                'name' => $row['name'],
                'stock' => max(0, $row['stock']),
                'sort_order' => $i,
            ];

            // New image uploaded for this row (file index = row index)
            if (! empty($files[$row['idx']])) {
                if ($variant?->image) {
                    Storage::disk('public')->delete($variant->image);
                }
                $data['image'] = $files[$row['idx']]->store('products/variants', 'public');
            }

            // Remove ticked image
            if ($variant && in_array((int) $variant->id, $removeImageIds, true)) {
                if ($variant->image) {
                    Storage::disk('public')->delete($variant->image);
                }
                $data['image'] = null;
            }

            if ($variant) {
                $variant->update($data);
            } else {
                $variant = $product->variants()->create($data);
            }

            $keepIds[] = $variant->id;
        }

        // Delete variant rows removed in the form + their images
        foreach ($product->variants()->whereNotIn('id', $keepIds)->get() as $old) {
            if ($old->image) {
                Storage::disk('public')->delete($old->image);
            }
            $old->delete();
        }

        // Keep total stock in sync
        $product->update(['stock' => (int) $product->variants()->sum('stock')]);
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'sub_category_id' => [
                'nullable',
                Rule::exists('sub_categories', 'id')->where('category_id', $request->category_id),
            ],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product?->id)],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', Rule::in(array_keys(Product::UNITS))],
            'warranty' => ['nullable', 'string', 'max:100'],
            'badge' => ['nullable', 'string', 'max:30'],
            'colors' => ['nullable', 'array', 'max:20'],
            'colors.*' => ['string', 'max:40'],
            'specs' => ['nullable', 'array', 'max:30'],
            'specs.*.label' => ['nullable', 'string', 'max:60'],
            'specs.*.value' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:2048'],
            'gallery' => ['nullable', 'array', 'max:8'],
            'gallery.*' => ['image', 'max:2048'],
            'remove_gallery' => ['nullable', 'array'],
            'remove_gallery.*' => ['string'],
            // Colour variants — all optional
            'variants' => ['nullable', 'array', 'max:20'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['nullable', 'string', 'max:60'],
            'variants.*.stock' => ['nullable', 'integer', 'min:0'],
            'variant_images' => ['nullable', 'array', 'max:20'],
            'variant_images.*' => ['nullable', 'image', 'max:2048'],
            'remove_variant_image' => ['nullable', 'array'],
            'remove_variant_image.*' => ['integer'],
        ]);

        $data = Arr::except($validated, ['image', 'colors', 'specs', 'gallery', 'remove_gallery', 'variants', 'variant_images', 'remove_variant_image']);

        $data['slug'] = Product::makeSlug($data['name'], $product?->id);
        $data['is_active'] = $request->boolean('is_active');

        // colours / options (old text colours — kept for backward compatibility)
        $colors = collect($request->input('colors', []))
            ->map(fn ($c) => trim((string) $c))
            ->filter()->unique()->values()->all();
        $data['colors'] = $colors ?: null;

        // specifications (only rows with both label and value)
        $specs = collect($request->input('specs', []))
            ->map(fn ($row) => [
                'label' => trim((string) ($row['label'] ?? '')),
                'value' => trim((string) ($row['value'] ?? '')),
            ])
            ->filter(fn ($row) => $row['label'] !== '' && $row['value'] !== '')
            ->values()->all();
        $data['specifications'] = $specs ?: null;

        // main image
        if ($request->hasFile('image')) {
            if ($product?->image) {
                Storage::disk('public')->delete($product->image);
            }
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        // gallery: remove ticked images, then add new uploads
        $gallery = $product?->gallery ?? [];

        foreach ((array) $request->input('remove_gallery', []) as $path) {
            if (in_array($path, $gallery, true)) {
                Storage::disk('public')->delete($path);
                $gallery = array_values(array_diff($gallery, [$path]));
            }
        }

        foreach ((array) $request->file('gallery', []) as $file) {
            $gallery[] = $file->store('products/gallery', 'public');
        }

        $data['gallery'] = $gallery ?: null;

        return $data;
    }
}