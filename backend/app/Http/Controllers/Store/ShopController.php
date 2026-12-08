<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $selectedCategories = array_values(array_filter((array) $request->input('category', [])));
        $selectedBrands = array_values(array_filter((array) $request->input('brand', [])));

        $query = Product::active()
            ->with(['variants', 'brand', 'category'])
            ->when($request->q, fn ($q, $s) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%")
            ))
            ->when($selectedCategories, fn ($q) => $q->whereHas('category', fn ($c) => $c->whereIn('slug', $selectedCategories)))
            ->when($selectedBrands, fn ($q) => $q->whereHas('brand', fn ($b) => $b->whereIn('slug', $selectedBrands)))
            ->when($request->filled('min'), fn ($q) => $q->whereRaw('COALESCE(sale_price, price) >= ?', [(float) $request->min]))
            ->when($request->filled('max'), fn ($q) => $q->whereRaw('COALESCE(sale_price, price) <= ?', [(float) $request->max]))
            ->when($request->boolean('in_stock'), fn ($q) => $q->where('stock', '>', 0))
            ->when($request->boolean('on_sale'), fn ($q) => $q->whereNotNull('sale_price'));

        match ($request->input('sort')) {
            'price_asc' => $query->orderByRaw('COALESCE(sale_price, price) asc'),
            'price_desc' => $query->orderByRaw('COALESCE(sale_price, price) desc'),
            'name' => $query->orderBy('name'),
            default => $query->latest(),
        };

        return view('store.shop', [
            'products' => $query->paginate(12)->withQueryString(),
            'categories' => Category::where('is_active', true)
                ->withCount(['products' => fn ($q) => $q->active()])
                ->orderBy('name')->get(),
            'brands' => Brand::where('is_active', true)
                ->withCount(['products' => fn ($q) => $q->active()])
                ->orderBy('name')->get(),
            'selectedCategories' => $selectedCategories,
            'selectedBrands' => $selectedBrands,
        ]);
    }

    public function show(string $slug)
    {
        $product = Product::active()
            ->with(['category', 'subCategory', 'brand', 'variants'])
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Product::active()
            ->with(['variants', 'brand', 'category'])
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->inRandomOrder()
            ->take(5)
            ->get();

        // ============ REVIEWS — only Approved show ============
        $reviews = ProductReview::where('product_id', $product->id)
            ->with('user')
            ->latest()
            ->get();

        $rvCount = $reviews->count();
        $rvAvg   = $rvCount ? round($reviews->avg('rating'), 1) : 0;

        // ============ CAN THIS USER REVIEW? — only purchased + delivered ============
        $canReview = false;
        $myReview  = null;

        if (auth()->check()) {
            $myReview = ProductReview::where('product_id', $product->id)
                ->where('user_id', auth()->id())
                ->first();

            if (!$myReview) {
                $canReview = Order::where('user_id', auth()->id())
                    ->whereIn('status', ['delivered', 'completed'])
                    ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
                    ->exists();
            }
        }

        return view('store.product', compact('product', 'related', 'reviews', 'rvCount', 'rvAvg', 'canReview', 'myReview'));
    }
}