<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\WishlistItem;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $items = WishlistItem::where('user_id', $request->user()->id)
            ->with(['product.category', 'product.brand', 'product.variants'])
            ->latest()
            ->get()
            ->filter(fn ($item) => $item->product && $item->product->is_active)
            ->values();

        return view('store.wishlist', compact('items'));
    }

    public function toggle(Request $request, Product $product)
    {
        if (! $product->is_active) {
            abort(404);
        }

        $item = WishlistItem::where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->first();

        if ($item) {
            $item->delete();

            return back()->with('success', 'Product removed from wishlist.');
        }

        WishlistItem::create([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
        ]);

        return back()->with('success', 'Product added to wishlist.');
    }

    public function destroy(Request $request, Product $product)
    {
        WishlistItem::where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->delete();

        return back()->with('success', 'Product removed from wishlist.');
    }
}