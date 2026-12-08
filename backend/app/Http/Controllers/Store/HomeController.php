<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::where('is_active', true)
            ->whereHas('products', fn ($q) => $q->active())
            ->withCount(['products' => fn ($q) => $q->active()])
            ->orderBy('name')
            ->take(5)
            ->get();

        foreach ($categories as $category) {
            $category->setRelation('products', $category->products()->active()->with(['variants', 'brand', 'category'])->latest()->take(5)->get());

            // uploaded category image first, otherwise fall back to a product image
            $category->setAttribute(
                'cover',
                $category->image ?: Product::active()->where('category_id', $category->id)->whereNotNull('image')->value('image')
            );
        }

        // all live banners from admin, grouped by position (hero, banner, split, feature)
        $banners = Banner::live()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('position');

        // default hero slides: latest 6 products that have an image (used only when no hero banner is added)
        $hero = Product::active()->with('category')->whereNotNull('image')->latest()->take(6)->get();

        if ($hero->isNotEmpty() && $hero->count() < 6) {
            $hero = collect(range(0, 5))->map(fn ($i) => $hero[$i % $hero->count()]);
        }

        // default deal banners (used only when no banner is added for that position)
        $topDeal = Product::active()->whereNotNull('image')
            ->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price')
            ->orderByRaw('(price - sale_price) / price desc')
            ->first();

        $newest = Product::active()->whereNotNull('image')->latest()->first();

        return view('store.home', [
            'categories' => $categories,
            'banners' => $banners,
            'hero' => $hero,
            'topDeal' => $topDeal,
            'newest' => $newest,
            'picks' => Product::active()->with(['variants', 'brand', 'category'])->where('stock', '>', 0)->inRandomOrder()->take(4)->get(),
            'brands' => Brand::where('is_active', true)->orderBy('name')->take(6)->get(),
        ]);
    }
}