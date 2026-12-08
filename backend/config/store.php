<?php

return [
    'name' => env('STORE_NAME', 'Your Store'),
    'short' => env('STORE_SHORT_NAME', 'STORE'),
    'tagline' => env('STORE_TAGLINE', 'Shop online with confidence'),
    'trust_line' => env('STORE_TRUST_LINE', 'Secure online shopping'),
    'slogan' => env('STORE_SLOGAN', 'Quality products. Better shopping.'),
    'order_prefix' => env('ORDER_PREFIX', 'ORD'),
    'phone' => env('STORE_PHONE', ''),
    'whatsapp' => env('STORE_WHATSAPP', ''),
    'email' => env('STORE_EMAIL', ''),
    'address' => env('STORE_ADDRESS', ''),
    'hours' => env('STORE_HOURS', ''),
    'instagram' => env('STORE_INSTAGRAM', ''),
    'instagram_handle' => env('STORE_INSTAGRAM_HANDLE', ''),
    'instagram_followers' => '',
    'free_shipping_min' => (float) env('FREE_SHIPPING_MIN', 0),
    'shipping_fee' => (float) env('SHIPPING_FEE', 0),
    'online_discount_percent' => (float) env('ONLINE_PAYMENT_DISCOUNT_PERCENT', 0),
    'featured_categories' => [],
    'meta_pixel_id' => env('META_PIXEL_ID', ''),
];
