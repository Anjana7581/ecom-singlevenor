<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;

class StorefrontController extends Controller
{
    public function home()
    {
        return response()->json([
            'data' => [
                'banners' => Banner::live()->orderBy('sort_order')->get(),
                'categories' => Category::where('is_active', true)->orderBy('name')->get(),
                'featured_products' => Product::active()->with(['category', 'brand', 'variants'])
                    ->latest()->limit(12)->get()->map(fn ($p) => $this->productData($p)),
                'settings' => Setting::current(),
            ],
        ]);
    }

    public function products(Request $request)
    {
        $query = Product::active()->with(['category', 'subCategory', 'brand', 'variants']);
        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%"));
        }
        if ($request->filled('category')) $query->whereHas('category', fn ($q) => $q->where('slug', $request->query('category')));
        if ($request->filled('brand')) $query->whereHas('brand', fn ($q) => $q->where('slug', $request->query('brand')));
        if ($request->filled('min_price')) $query->whereRaw('COALESCE(sale_price, price) >= ?', [(float) $request->query('min_price')]);
        if ($request->filled('max_price')) $query->whereRaw('COALESCE(sale_price, price) <= ?', [(float) $request->query('max_price')]);
        match ($request->query('sort', 'latest')) {
            'price_asc' => $query->orderByRaw('COALESCE(sale_price, price) asc'),
            'price_desc' => $query->orderByRaw('COALESCE(sale_price, price) desc'),
            'name_asc' => $query->orderBy('name'),
            default => $query->latest(),
        };
        $products = $query->paginate(min(max((int) $request->query('per_page', 12), 1), 48));
        $products->getCollection()->transform(fn ($p) => $this->productData($p));
        return response()->json($products);
    }

    public function product(string $slug)
    {
        $product = Product::active()->with(['category', 'subCategory', 'brand', 'variants', 'approvedReviews.user'])
            ->where('slug', $slug)->firstOrFail();
        return response()->json(['data' => $this->productData($product) + [
            'reviews' => $product->approvedReviews->map(fn ($r) => [
                'id' => $r->id, 'rating' => $r->rating, 'title' => $r->title,
                'comment' => $r->comment, 'customer' => $r->user?->name,
                'created_at' => $r->created_at,
            ]),
        ]]);
    }

    public function categories()
    {
        return response()->json(['data' => Category::where('is_active', true)->with(['subCategories' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')->get()]);
    }

    public function brands()
    {
        return response()->json(['data' => Brand::where('is_active', true)->orderBy('name')->get()]);
    }

    public function settings()
    {
        return response()->json(['data' => Setting::current()]);
    }

    private function productData(Product $p): array
    {
        return [
            'id' => $p->id, 'name' => $p->name, 'slug' => $p->slug, 'sku' => $p->sku,
            'description' => $p->description, 'price' => (float) $p->price,
            'sale_price' => $p->sale_price !== null ? (float) $p->sale_price : null,
            'final_price' => (float) $p->final_price, 'discount_percent' => $p->discount_percent,
            'stock' => $p->available_stock, 'unit' => $p->unit, 'warranty' => $p->warranty,
            'badge' => $p->badge, 'image' => $p->image_url, 'gallery' => $p->gallery_urls,
            'colors' => $p->colors ?? [], 'specifications' => $p->specifications ?? [],
            'category' => $p->category ? ['id' => $p->category->id, 'name' => $p->category->name, 'slug' => $p->category->slug] : null,
            'sub_category' => $p->subCategory ? ['id' => $p->subCategory->id, 'name' => $p->subCategory->name, 'slug' => $p->subCategory->slug] : null,
            'brand' => $p->brand ? ['id' => $p->brand->id, 'name' => $p->brand->name, 'slug' => $p->brand->slug] : null,
            'variants' => $p->variants->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'stock' => $v->stock, 'image' => $v->image_url]),
        ];
    }
}
