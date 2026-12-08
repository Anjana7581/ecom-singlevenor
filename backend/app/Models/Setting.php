<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'site_name',
        'tagline',
        'logo',
        'phone',
        'email',
        'address',
        'location',
        'shop_hours',
        'map_embed',
        'facebook',
        'instagram',
        'youtube',
        'x_link',
        'whatsapp',
        'footer_about',
        'footer_copyright',
        'marquee_text',
        'about_page',
        'privacy_page',
        'terms_page',
        'shipping_page',
        'returns_page',
        'contact_page',
    ];

    /**
     * Always return ONE row — the same row everywhere.
     * If no row exists, create it. Never create row 2.
     */
    public static function current(): static
    {
        return static::first() ?? static::create([
            'site_name' => 'Your Store',
        ]);
    }
}