<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;

class CartService
{
    /**
     * Cart lines. Session format: ['productId|v{variantId}' => qty]
     *
     *  - product WITH variants    -> key "12|v5"  (variant id 5 of product 12)
     *  - product WITHOUT variants -> key "12|"    (or "12|Black" for the old text colours)
     *
     * Old carts that still hold "12|Black" are matched to the variant called "Black".
     */
    public function items(): Collection
    {
        $cart = session('cart', []);

        if (! $cart) {
            return collect();
        }

        $ids = collect(array_keys($cart))
            ->map(fn ($k) => (int) explode('|', (string) $k, 2)[0])
            ->unique()->all();

        $products = Product::active()->with('variants')->whereIn('id', $ids)->get()->keyBy('id');

        $remaining = [];
        $items = collect();

        foreach ($cart as $key => $qty) {
            [$id, $option] = array_pad(explode('|', (string) $key, 2), 2, '');
            $product = $products->get((int) $id);

            if (! $product) {
                continue;
            }

            $variant = null;
            $color = null;

            if ($product->variants->isNotEmpty()) {
                // this product has variants: every cart line MUST point to one
                $variant = $this->resolveVariant($product, (string) $option);

                if (! $variant) {
                    continue;
                }

                $pool = 'v' . $variant->id;
                $available = max((int) $variant->stock, 0);
                $color = $variant->name;
            } else {
                $pool = 'p' . $product->id;
                $available = max((int) $product->stock, 0);
                $color = $option !== '' ? $option : null;
            }

            $remaining[$pool] ??= $available;
            $q = min((int) $qty, $remaining[$pool]);

            if ($q < 1) {
                continue;
            }

            $remaining[$pool] -= $q;

            $items->push((object) [
                'key' => (string) $key,
                'product' => $product,
                'variant' => $variant,
                'variant_id' => $variant?->id,
                'variant_name' => $variant?->name,
                'variant_image' => $variant?->image,          // storage path, saved in the order
                'color' => $color,                             // variant name (or old text colour)
                'image' => $variant?->image_url ?: $product->image_url,
                'qty' => $q,
                'max' => $available,
                'adjusted' => $q < (int) $qty,                 // asked for more than available
                'unit_price' => (float) $product->final_price,
                'line_total' => $q * (float) $product->final_price,
            ]);
        }

        return $items;
    }

    /** Find the variant a cart line points to ("v5" or an old colour name). */
    public function resolveVariant(Product $product, string $option): ?ProductVariant
    {
        $variants = $product->relationLoaded('variants') ? $product->variants : $product->variants()->get();

        if ($option === '') {
            return null;
        }

        if (preg_match('/^v(\d+)$/', $option, $m)) {
            return $variants->firstWhere('id', (int) $m[1]);
        }

        return $variants->first(fn ($v) => strcasecmp($v->name, $option) === 0);
    }

    /**
     * Totals for the cart.
     *  - shipping : config('store.shipping_fee') (0 = no shipping charge)
     *  - discount : config('store.online_discount_percent') % of the subtotal, ONLY when $paymentMethod is 'razorpay'
     */
    public function totals(Collection $items, ?string $paymentMethod = null): array
    {
        $subtotal = (float) $items->sum('line_total');
        $fee = (float) config('store.shipping_fee');
        $shipping = ($items->isEmpty() || $fee <= 0 || $subtotal >= (float) config('store.free_shipping_min'))
            ? 0.0
            : $fee;

        $discount = $paymentMethod === 'razorpay'
            ? $this->onlineDiscount($subtotal)
            : 0.0;

        return [
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'discount' => $discount,
            'total' => $subtotal + $shipping - $discount,
        ];
    }

    /** The online-payment discount for a given subtotal (also used to show the offer in the cart). */
    public function onlineDiscount(float $subtotal): float
    {
        $percent = (float) config('store.online_discount_percent');

        return $percent > 0 ? round($subtotal * $percent / 100, 2) : 0.0;
    }

    public function clear(): void
    {
        session()->forget('cart');
    }
}