<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(CartService $cart)
    {
        $items = $cart->items();

        return view('store.cart', ['items' => $items] + $cart->totals($items));
    }

    public function add(Request $request, CartService $cartService)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:99'],
            'color' => ['nullable', 'string', 'max:40'], // old text colours (products without variants)
        ]);

        $product = Product::active()->with('variants')->findOrFail($data['product_id']);
        $bag = session('cart', []);

        if ($product->variants->isNotEmpty()) {
            // ===== product WITH variants: a variant is required =====
            $variant = $product->variants->firstWhere('id', (int) ($data['variant_id'] ?? 0));

            if (! $variant) {
                return back()->with('error', 'Please select a colour before adding this product to your cart.');
            }

            if ((int) $variant->stock < 1) {
                return back()->with('error', 'Sorry, the ' . $variant->name . ' colour is out of stock.');
            }

            $key = $product->id . '|v' . $variant->id;
            $limit = (int) $variant->stock;

            // how many of this exact variant are already in the cart (also counts old "id|Colour" keys)
            $inCart = collect($bag)
                ->filter(function ($qty, $k) use ($product, $variant, $cartService) {
                    [$id, $option] = array_pad(explode('|', (string) $k, 2), 2, '');

                    return (int) $id === $product->id
                        && $cartService->resolveVariant($product, (string) $option)?->id === $variant->id;
                })
                ->sum();

            $label = $product->name . ' (' . $variant->name . ')';
        } else {
            // ===== product WITHOUT variants =====
            if ($product->stock < 1) {
                return back()->with('error', 'Sorry, this product is out of stock.');
            }

            $options = $product->colors ?? [];
            $color = $data['color'] ?? null;

            if ($options) {
                if (! in_array($color, $options, true)) {
                    return back()->with('error', 'Please choose a colour / option.');
                }
            } else {
                $color = null;
            }

            $key = $product->id . '|' . ($color ?? '');
            $limit = (int) $product->stock;

            $inCart = collect($bag)
                ->filter(fn ($qty, $k) => (int) explode('|', (string) $k, 2)[0] === $product->id)
                ->sum();

            $label = $product->name;
        }

        $allowed = $limit - (int) $inCart;

        if ($allowed < 1) {
            return back()->with('error', 'You already have the maximum available quantity in your cart.');
        }

        $bag[$key] = ($bag[$key] ?? 0) + min($data['qty'] ?? 1, $allowed);
        session(['cart' => $bag]);

        if ($request->filled('buy_now')) {
            return redirect()->route('store.cart');
        }

        return back()->with('success', $label . ' added to cart.');
    }

    public function update(Request $request)
    {
        $bag = [];

        foreach ((array) $request->input('items', []) as $row) {
            $key = (string) ($row['key'] ?? '');
            $qty = (int) ($row['qty'] ?? 0);

            if ($key !== '' && $qty > 0) {
                $bag[$key] = min($qty, 99);
            }
        }

        session(['cart' => $bag]);

        return back()->with('success', 'Cart updated.');
    }

    public function remove(Request $request)
    {
        $bag = session('cart', []);
        unset($bag[(string) $request->input('key')]);
        session(['cart' => $bag]);

        return back()->with('success', 'Item removed.');
    }
}