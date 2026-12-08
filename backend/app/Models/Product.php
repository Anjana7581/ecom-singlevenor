<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use App\Support\StorageImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasUniqueSlug;

    public const UNITS = [
        'pcs' => 'Piece', 'pair' => 'Pair', 'set' => 'Set',
        'box' => 'Box', 'pack' => 'Pack', 'dozen' => 'Dozen',
    ];

    protected $fillable = [
        'category_id', 'sub_category_id', 'brand_id', 'name', 'slug', 'sku',
        'description', 'price', 'sale_price', 'stock', 'unit', 'warranty', 'badge',
        'colors', 'specifications', 'gallery', 'image', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'colors' => 'array',
        'specifications' => 'array',
        'gallery' => 'array',
    ];

    public function category() { return $this->belongsTo(Category::class); }
    public function subCategory() { return $this->belongsTo(SubCategory::class); }
    public function brand() { return $this->belongsTo(Brand::class); }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    public function hasVariants(): bool
    {
        return $this->relationLoaded('variants')
            ? $this->variants->isNotEmpty()
            : $this->variants()->exists();
    }

    // Total stock: sum of variants if variants exist, else products.stock
    public function getAvailableStockAttribute(): int
    {
        if ($this->hasVariants()) {
            return (int) $this->variants->sum('stock');
        }
        return (int) $this->stock;
    }

    public function scopeActive($query) { return $query->where('is_active', true); }

    public function getImageUrlAttribute(): ?string
    {
        return StorageImage::url($this->image, (int) $this->id, $this->category?->slug . ' ' . $this->name);
    }

    public function getGalleryUrlsAttribute(): array
    {
        return collect($this->gallery ?? [])
            ->filter(fn ($path) => StorageImage::exists($path))
            ->map(fn ($path) => asset('storage/' . $path))
            ->values()->all();
    }

    public function getUnitLabelAttribute(): string
    {
        return Str::lower(self::UNITS[$this->unit] ?? 'Piece');
    }

    public function getOnSaleAttribute(): bool
    {
        return $this->sale_price !== null && (float) $this->sale_price < (float) $this->price;
    }

    public function getFinalPriceAttribute()
    {
        return $this->on_sale ? $this->sale_price : $this->price;
    }

    public static function rupees($amount): string
    {
        $amount = (float) $amount;
        $decimals = fmod($amount, 1.0) == 0.0 ? 0 : 2;
        return '₹' . number_format($amount, $decimals);
    }

    public function getDiscountPercentAttribute(): int
    {
        return $this->on_sale ? (int) round((1 - $this->sale_price / $this->price) * 100) : 0;
    }

    public function reviews() { return $this->hasMany(ProductReview::class); }
    public function approvedReviews()
    {
        return $this->hasMany(ProductReview::class)->where('status', 'approved')->latest();
    }
}