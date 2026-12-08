<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * One place that moves stock, so variants and products never get out of sync.
 *
 *  - product with variants    : stock lives in the variant; products.stock = sum of variants
 *  - product without variants : stock lives in products.stock
 *
 * Always call inside a DB::transaction().
 * $lines = OrderItem rows (product_id, variant_id, qty).
 */
class StockService
{
    public function deduct(Collection $lines, string $message = 'A product in your cart no longer has enough stock. Please update your cart.', string $errorKey = 'cart'): void
    {
        $productIds = $lines->pluck('product_id')->filter()->unique()->values()->all();
        $variantIds = $lines->pluck('variant_id')->filter()->unique()->values()->all();

        $products = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');
        $variants = $variantIds
            ? ProductVariant::whereIn('id', $variantIds)->lockForUpdate()->get()->keyBy('id')
            : collect();

        // 1) check everything first, change nothing if something is short
        foreach ($lines->filter(fn ($l) => $l->variant_id)->groupBy('variant_id') as $id => $rows) {
            $variant = $variants->get((int) $id);
            if (! $variant || $variant->stock < $rows->sum('qty')) {
                throw ValidationException::withMessages([$errorKey => $message]);
            }
        }

        foreach ($lines->filter(fn ($l) => $l->product_id && ! $l->variant_id)->groupBy('product_id') as $id => $rows) {
            $product = $products->get((int) $id);
            if (! $product || $product->stock < $rows->sum('qty')) {
                throw ValidationException::withMessages([$errorKey => $message]);
            }
        }

        // 2) now change
        foreach ($lines->filter(fn ($l) => $l->variant_id)->groupBy('variant_id') as $id => $rows) {
            $variants->get((int) $id)->decrement('stock', (int) $rows->sum('qty'));
        }

        foreach ($lines->filter(fn ($l) => $l->product_id && ! $l->variant_id)->groupBy('product_id') as $id => $rows) {
            $products->get((int) $id)->decrement('stock', (int) $rows->sum('qty'));
        }

        $this->syncProductTotals($lines->pluck('product_id')->filter()->unique()->all());
    }

    public function restore(Collection $lines): void
    {
        foreach ($lines->filter(fn ($l) => $l->variant_id)->groupBy('variant_id') as $id => $rows) {
            ProductVariant::whereKey($id)->increment('stock', (int) $rows->sum('qty'));
        }

        foreach ($lines->filter(fn ($l) => $l->product_id && ! $l->variant_id)->groupBy('product_id') as $id => $rows) {
            Product::whereKey($id)->increment('stock', (int) $rows->sum('qty'));
        }

        $this->syncProductTotals($lines->pluck('product_id')->filter()->unique()->all());
    }

    /** products.stock = sum of variant stock (only for products that have variants). */
    private function syncProductTotals(array $productIds): void
    {
        foreach ($productIds as $id) {
            $sum = ProductVariant::where('product_id', $id)->sum('stock');

            if (ProductVariant::where('product_id', $id)->exists()) {
                Product::whereKey($id)->update(['stock' => (int) $sum]);
            }
        }
    }
}