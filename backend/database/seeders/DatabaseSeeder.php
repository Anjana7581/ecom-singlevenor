<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Banner;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. ADMIN ACCOUNT
        |--------------------------------------------------------------------------
        */

        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@yourstore.local')],
            [
                'name' => env('ADMIN_NAME', 'Store Admin'),
                'password' => Hash::make(
                    env('ADMIN_PASSWORD', 'ChangeThisPassword123!')
                ),
                'is_admin' => true,
                'email_verified_at' => now(),
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | 2. CATEGORIES
        |--------------------------------------------------------------------------
        */

        $categories = [];

        $categoryData = [
            [
                'name' => 'Electronics',
                'slug' => 'electronics',
            ],
            [
                'name' => 'Fashion',
                'slug' => 'fashion',
            ],
            [
                'name' => 'Home & Living',
                'slug' => 'home-living',
            ],
            [
                'name' => 'Accessories',
                'slug' => 'accessories',
            ],
            [
                'name' => 'Beauty',
                'slug' => 'beauty',
            ],
        ];

        foreach ($categoryData as $data) {
            $categories[$data['slug']] = Category::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'is_active' => true,
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 3. SUBCATEGORIES
        |--------------------------------------------------------------------------
        */

        $subCategories = [];

        $subCategoryData = [
            'electronics' => [
                'Smartphones',
                'Headphones',
                'Accessories',
            ],
            'fashion' => [
                'Men Clothing',
                'Women Clothing',
                'Footwear',
            ],
            'home-living' => [
                'Home Decor',
                'Kitchen Essentials',
            ],
            'accessories' => [
                'Watches',
                'Bags',
            ],
            'beauty' => [
                'Skincare',
                'Haircare',
            ],
        ];

        foreach ($subCategoryData as $categorySlug => $names) {
            foreach ($names as $name) {
                $slug = \Illuminate\Support\Str::slug(
                    $categorySlug . '-' . $name
                );

                $subCategories[$slug] = SubCategory::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'category_id' => $categories[$categorySlug]->id,
                        'name' => $name,
                        'is_active' => true,
                    ]
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | 4. BRANDS
        |--------------------------------------------------------------------------
        */

        $brandData = [
            'NovaTech',
            'Urban Style',
            'HomeCraft',
            'Luxe Collection',
        ];

        $brands = [];

        foreach ($brandData as $name) {
            $slug = \Illuminate\Support\Str::slug($name);

            $brands[$slug] = Brand::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'is_active' => true,
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 5. PRODUCTS
        |--------------------------------------------------------------------------
        */

        $products = [
            [
                'sku' => 'ELEC-001',
                'name' => 'Wireless Bluetooth Headphones',
                'category' => 'electronics',
                'subcategory' => 'electronics-headphones',
                'brand' => 'novatech',
                'price' => 2499,
                'sale_price' => 1999,
                'stock' => 25,
                'unit' => 'pcs',
                'badge' => 'Best Seller',
                'description' => 'Comfortable wireless headphones with clear sound and long battery life.',
                'colors' => ['Black', 'White'],
                'specifications' => [
                    'Connectivity' => 'Bluetooth',
                    'Battery Life' => 'Up to 20 hours',
                    'Warranty' => '1 Year',
                ],
            ],
            [
                'sku' => 'ELEC-002',
                'name' => 'Smartphone Fast Charger',
                'category' => 'electronics',
                'subcategory' => 'electronics-accessories',
                'brand' => 'novatech',
                'price' => 999,
                'sale_price' => 799,
                'stock' => 40,
                'unit' => 'pcs',
                'badge' => 'Popular',
                'description' => 'Fast charging adapter suitable for compatible smartphones.',
                'colors' => ['White', 'Black'],
                'specifications' => [
                    'Power' => '25W',
                    'Connector' => 'USB Type-C',
                ],
            ],
            [
                'sku' => 'ELEC-003',
                'name' => 'Smart Watch',
                'category' => 'electronics',
                'subcategory' => 'electronics-accessories',
                'brand' => 'novatech',
                'price' => 3499,
                'sale_price' => 2999,
                'stock' => 15,
                'unit' => 'pcs',
                'badge' => 'Trending',
                'description' => 'Smart watch with fitness tracking and notification support.',
                'colors' => ['Black', 'Blue'],
                'specifications' => [
                    'Display' => 'Touchscreen',
                    'Connectivity' => 'Bluetooth',
                ],
            ],
            [
                'sku' => 'FASH-001',
                'name' => 'Classic Cotton T-Shirt',
                'category' => 'fashion',
                'subcategory' => 'fashion-men-clothing',
                'brand' => 'urban-style',
                'price' => 799,
                'sale_price' => 599,
                'stock' => 30,
                'unit' => 'pcs',
                'badge' => 'New Arrival',
                'description' => 'Soft cotton casual T-shirt for everyday wear.',
                'colors' => ['Black', 'White', 'Navy Blue'],
                'specifications' => [
                    'Material' => 'Cotton',
                    'Fit' => 'Regular Fit',
                ],
            ],
            [
                'sku' => 'FASH-002',
                'name' => 'Women Casual Kurti',
                'category' => 'fashion',
                'subcategory' => 'fashion-women-clothing',
                'brand' => 'urban-style',
                'price' => 1299,
                'sale_price' => 999,
                'stock' => 20,
                'unit' => 'pcs',
                'badge' => 'Featured',
                'description' => 'Comfortable casual kurti suitable for daily wear.',
                'colors' => ['Pink', 'Blue', 'Green'],
                'specifications' => [
                    'Material' => 'Cotton Blend',
                    'Occasion' => 'Casual',
                ],
            ],
            [
                'sku' => 'HOME-001',
                'name' => 'Decorative Table Lamp',
                'category' => 'home-living',
                'subcategory' => 'home-living-home-decor',
                'brand' => 'homecraft',
                'price' => 1599,
                'sale_price' => 1299,
                'stock' => 12,
                'unit' => 'pcs',
                'badge' => 'Featured',
                'description' => 'Modern decorative lamp for bedrooms and living spaces.',
                'colors' => ['White', 'Gold'],
                'specifications' => [
                    'Material' => 'Metal',
                    'Usage' => 'Indoor',
                ],
            ],
            [
                'sku' => 'HOME-002',
                'name' => 'Kitchen Storage Container Set',
                'category' => 'home-living',
                'subcategory' => 'home-living-kitchen-essentials',
                'brand' => 'homecraft',
                'price' => 899,
                'sale_price' => 749,
                'stock' => 35,
                'unit' => 'set',
                'badge' => null,
                'description' => 'Reusable kitchen storage containers for everyday organization.',
                'colors' => ['Transparent'],
                'specifications' => [
                    'Material' => 'Food Grade Plastic',
                    'Pieces' => '5',
                ],
            ],
            [
                'sku' => 'ACC-001',
                'name' => 'Classic Leather Handbag',
                'category' => 'accessories',
                'subcategory' => 'accessories-bags',
                'brand' => 'luxe-collection',
                'price' => 2199,
                'sale_price' => 1799,
                'stock' => 18,
                'unit' => 'pcs',
                'badge' => 'Best Seller',
                'description' => 'Elegant handbag suitable for daily use and outings.',
                'colors' => ['Black', 'Brown'],
                'specifications' => [
                    'Material' => 'Faux Leather',
                    'Closure' => 'Zip',
                ],
            ],
            [
                'sku' => 'BEAU-001',
                'name' => 'Daily Hydrating Face Cream',
                'category' => 'beauty',
                'subcategory' => 'beauty-skincare',
                'brand' => 'luxe-collection',
                'price' => 499,
                'sale_price' => 399,
                'stock' => 50,
                'unit' => 'pcs',
                'badge' => 'Popular',
                'description' => 'Daily moisturizing face cream for skincare routines.',
                'colors' => [],
                'specifications' => [
                    'Usage' => 'Daily',
                    'Type' => 'Moisturizer',
                ],
            ],
        ];

        foreach ($products as $data) {
            $product = Product::updateOrCreate(
                ['sku' => $data['sku']],
                [
                    'category_id' => $categories[$data['category']]->id,
                    'sub_category_id' => $subCategories[$data['subcategory']]->id,
                    'brand_id' => $brands[$data['brand']]->id,
                    'name' => $data['name'],
                    'slug' => \Illuminate\Support\Str::slug($data['name']),
                    'description' => $data['description'],
                    'price' => $data['price'],
                    'sale_price' => $data['sale_price'],
                    'stock' => $data['stock'],
                    'unit' => $data['unit'],
                    'badge' => $data['badge'],
                    'colors' => $data['colors'],
                    'specifications' => $data['specifications'],
                    'gallery' => [],
                    'image' => null,
                    'is_active' => true,
                ]
            );

            /*
             * Add size variants to selected fashion products.
             */

            $variants = match ($data['sku']) {
                'FASH-001' => [
                    ['name' => 'S', 'stock' => 5],
                    ['name' => 'M', 'stock' => 10],
                    ['name' => 'L', 'stock' => 10],
                    ['name' => 'XL', 'stock' => 5],
                ],
                'FASH-002' => [
                    ['name' => 'S', 'stock' => 4],
                    ['name' => 'M', 'stock' => 6],
                    ['name' => 'L', 'stock' => 6],
                    ['name' => 'XL', 'stock' => 4],
                ],
                default => [],
            };

            foreach ($variants as $index => $variant) {
                ProductVariant::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'name' => $variant['name'],
                    ],
                    [
                        'stock' => $variant['stock'],
                        'sort_order' => $index,
                    ]
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | 6. HOMEPAGE BANNERS
        |--------------------------------------------------------------------------
        */

        $banners = [
            [
                'position' => 'hero',
                'title' => 'Discover Something New',
                'subtitle' => 'Explore our latest collection and find products you love.',
                'cta_label' => 'Shop Now',
                'cta_url' => '/shop',
                'sort_order' => 1,
            ],
            [
                'position' => 'banner',
                'title' => 'Special Offers',
                'subtitle' => 'Enjoy great prices on selected products.',
                'cta_label' => 'Explore Offers',
                'cta_url' => '/shop',
                'sort_order' => 2,
            ],
        ];

        foreach ($banners as $banner) {
            Banner::updateOrCreate(
                [
                    'position' => $banner['position'],
                    'title' => $banner['title'],
                ],
                [
                    ...$banner,
                    'image' => null,
                    'is_active' => true,
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 7. STORE SETTINGS
        |--------------------------------------------------------------------------
        */

        Setting::updateOrCreate(
            ['id' => 1],
            [
                'site_name' => 'Your Store',
                'tagline' => 'Everything you need, in one place.',
                'phone' => '+91 9876543210',
                'email' => 'support@yourstore.local',
                'address' => 'Kochi, Kerala, India',
                'location' => 'Kochi, Kerala',
                'shop_hours' => 'Monday - Saturday, 9 AM - 8 PM',
                'whatsapp' => '+919876543210',
                'footer_about' => 'Welcome to Your Store. Discover quality products at great prices.',
                'footer_copyright' => '© ' . date('Y') . ' Your Store. All rights reserved.',
                'marquee_text' => 'Welcome to Your Store | Great products at great prices',
            ]
        );

        $this->command->info('Initial store testing data created successfully!');
        $this->command->info('Admin email: ' . env('ADMIN_EMAIL', 'admin@yourstore.local'));
    }
}
