<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use App\Support\StorageImage;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasUniqueSlug;

    protected $fillable = ['name', 'slug', 'image', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public function subCategories()
    {
        return $this->hasMany(SubCategory::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        return StorageImage::url($this->image, (int) $this->id, $this->slug . ' ' . $this->name);
    }
}