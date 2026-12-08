<?php

namespace App\Models;

use App\Support\StorageImage;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id', 'product_id',
        'name', 'sku', 'color', 'unit', 'price', 'qty', 'line_total',
        // Variant snapshot. Saved at order time so the order never changes,
        // even if the admin later edits or deletes the variant.
        'variant_id', 'variant_name', 'variant_image',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    // Variant name to show everywhere: saved name -> old `color` -> live relation
    public function getVariantLabelAttribute(): string
    {
        return (string) ($this->variant_name ?: ($this->color ?: ($this->variant?->name ?? '')));
    }

    // Image to show everywhere: saved variant image -> live variant image -> product image
    public function getDisplayImageAttribute(): ?string
    {
        $saved = $this->variant_image;

        if ($saved) {
            // older orders saved a full URL, newer ones save the storage path
            if (preg_match('#^(https?:)?//#', $saved)) {
                return $saved;
            }

            if (StorageImage::exists($saved)) {
                return asset('storage/' . $saved);
            }
        }

        return $this->variant?->image_url ?: $this->product?->image_url;
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name ?: ($this->product?->name ?? 'Product');
    }
}