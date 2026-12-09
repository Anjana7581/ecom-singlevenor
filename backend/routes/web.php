<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SubCategoryController;
use App\Http\Controllers\Store\WishlistController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Store\AccountController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\PageController;
use App\Http\Controllers\Store\ReviewController as StoreReviewController;
use App\Http\Controllers\Store\ShopController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Api\V1\CheckoutController as ApiCheckoutController;
use App\Http\Controllers\Api\V1\CustomerReturnController;
use App\Http\Controllers\Admin\ReturnRequestController;
use Illuminate\Support\Facades\Route;

// ================= STOREFRONT (public) =================
Route::get('/', [HomeController::class, 'index'])->name('store.home');
Route::get('/shop', [ShopController::class, 'index'])->name('store.shop');
Route::get('/product/{slug}', [ShopController::class, 'show'])->name('store.product');
Route::get('/contact', [PageController::class, 'contact'])->name('store.contact');
Route::get('/page/{slug}', [PageController::class, 'show'])->name('store.page');

// cart
Route::get('/cart', [CartController::class, 'index'])->name('store.cart');
Route::post('/cart/add', [CartController::class, 'add'])->name('store.cart.add');
Route::patch('/cart', [CartController::class, 'update'])->name('store.cart.update');
Route::delete('/cart', [CartController::class, 'remove'])->name('store.cart.remove');

// checkout
Route::get('/checkout', [CheckoutController::class, 'show'])->name('store.checkout');
Route::post('/checkout', [CheckoutController::class, 'place'])->middleware('throttle:10,1')->name('store.checkout.place');
Route::post('/checkout/razorpay/verify', [CheckoutController::class, 'verifyPayment'])->middleware('throttle:10,1')->name('store.checkout.razorpay.verify');
Route::get('/order/{number}', [CheckoutController::class, 'success'])->name('store.order.success');

// ================= CUSTOMER AUTH (sign in + sign up) =================
Route::middleware('guest')->group(function () {
    Route::get('/signin', [AuthController::class, 'showSignin'])->name('signin');
    Route::post('/signin', [AuthController::class, 'signin'])->name('signin.post');
    Route::get('/signup', [AuthController::class, 'showSignup'])->name('signup');
    Route::post('/signup', [AuthController::class, 'signup'])->name('signup.post');
});
// ================= CUSTOMER WISHLIST =================

Route::middleware('auth')->group(function () {

    Route::get('/wishlist', [WishlistController::class, 'index'])
        ->name('store.wishlist');

    Route::post('/wishlist/{product}', [WishlistController::class, 'toggle'])
        ->name('store.wishlist.toggle');

    Route::delete('/wishlist/{product}', [WishlistController::class, 'destroy'])
        ->name('store.wishlist.remove');

    // ================= CUSTOMER PRODUCT REVIEW =================
    Route::post('/product/{product}/review', [StoreReviewController::class, 'store'])
        ->name('store.review.store');

});

// Customer Account Routes
Route::middleware('auth')->prefix('account')->name('store.account.')->group(function () {

    Route::get('/', [AccountController::class, 'index'])
        ->name('index');

    Route::patch('/profile', [AccountController::class, 'updateProfile'])
        ->name('profile.update');

    Route::patch('/password', [AccountController::class, 'updatePassword'])
        ->name('password.update');

    // Addresses
    Route::get('/addresses', [AccountController::class, 'addresses'])
        ->name('addresses');

    Route::post('/addresses', [AccountController::class, 'storeAddress'])
        ->name('addresses.store');

    Route::patch('/addresses/{address}', [AccountController::class, 'updateAddress'])
        ->name('addresses.update');

    Route::patch('/addresses/{address}/default', [AccountController::class, 'setDefaultAddress'])
        ->name('addresses.default');

    Route::delete('/addresses/{address}', [AccountController::class, 'deleteAddress'])
        ->name('addresses.delete');

    // Orders
    Route::get('/orders', [AccountController::class, 'orders'])
        ->name('orders');

    Route::get('/orders/{number}', [AccountController::class, 'showOrder'])
        ->name('orders.show');
});

// logout (works for both admin and customer)
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ================= ADMIN LOGIN (login only) =================
Route::prefix('admin')->name('admin.')->middleware('guest')->group(function () {
    Route::get('login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
});

// ================= ADMIN PANEL (logged-in admins only) =================
Route::middleware(['auth', 'admin'])->group(function () {

    Route::get('/admin', function () {
        return redirect()->route('admin.dashboard');
    });

Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
Route::get('/notifications', [\App\Http\Controllers\Admin\NotificationController::class, 'index'])->name('admin.notifications.index');
Route::post('/notifications/read-all', [\App\Http\Controllers\Admin\NotificationController::class, 'readAll'])->name('admin.notifications.read-all');
Route::get('/notifications/{notification}/read', [\App\Http\Controllers\Admin\NotificationController::class, 'read'])->name('admin.notifications.read');
Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('orders', OrderController::class)->only(['index', 'show', 'update', 'destroy']);
        Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
        Route::get('orders/{order}/label', [OrderController::class, 'label'])->name('orders.label');
        Route::delete('products/{product}/gallery', [ProductController::class, 'deleteGalleryImage'])
        ->name('products.gallery.destroy');
        Route::resource('products', ProductController::class);
        Route::resource('categories', CategoryController::class);
        Route::resource('sub-categories', SubCategoryController::class);
        Route::resource('brands', BrandController::class);
        Route::resource('banners', BannerController::class)->except(['show']);
        Route::resource('users', UserController::class);
// Return management
Route::get('returns', [ReturnRequestController::class, 'index'])
    ->name('returns.index');

Route::get('returns/{returnRequest}', [ReturnRequestController::class, 'show'])
    ->name('returns.show');

Route::get('returns/{returnRequest}/media/{media}', [ReturnRequestController::class, 'media'])
    ->name('returns.media');

Route::post('returns/{returnRequest}/approve', [ReturnRequestController::class, 'approve'])
    ->name('returns.approve');

Route::post('returns/{returnRequest}/reject', [ReturnRequestController::class, 'reject'])
    ->name('returns.reject');

Route::post('returns/{returnRequest}/received', [ReturnRequestController::class, 'markReceived'])
    ->name('returns.received');

Route::post('returns/{returnRequest}/complete', [ReturnRequestController::class, 'complete'])
    ->name('returns.complete');

Route::patch('returns/{returnRequest}/refund', [ReturnRequestController::class, 'updateRefund'])
    ->name('returns.refund');
        // ================= ADMIN PRODUCT REVIEWS =================
        Route::get('reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
        Route::post('reviews/{review}/approve', [AdminReviewController::class, 'approve'])->name('reviews.approve');
        Route::post('reviews/{review}/reject', [AdminReviewController::class, 'reject'])->name('reviews.reject');
        Route::delete('reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');

        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    });
        Route::get('/profile', [App\Http\Controllers\Admin\ProfileController::class, 'show'])->name('admin.profile.show');
        Route::put('/profile', [App\Http\Controllers\Admin\ProfileController::class, 'update'])->name('admin.profile.update');
    // template pages (kept so existing links such as /profile still work)
    $pages = [
        'calendar' => ['pages.calendar', 'Calendar'],
        'form-elements' => ['pages.forms.form-elements', 'Form Elements'],
        'basic-tables' => ['pages.tables.basic-tables', 'Basic Tables'],
        'blank' => ['pages.pages.blank', 'Blank'],
        'error-404' => ['pages.errors.error-404', 'Error 404'],
        'line-chart' => ['pages.chart.line-chart', 'Line Chart'],
        'bar-chart' => ['pages.chart.bar-chart', 'Bar Chart'],
        'alerts' => ['pages.ui-elements.alerts', 'Alerts'],
        'avatars' => ['pages.ui-elements.avatars', 'Avatars'],
        'badge' => ['pages.ui-elements.badge', 'Badges'],
        'buttons' => ['pages.ui-elements.buttons', 'Buttons'],
        'images' => ['pages.ui-elements.images', 'Images'],
        'videos' => ['pages.ui-elements.videos', 'Videos'],
    ];

    foreach ($pages as $uri => [$view, $title]) {
        Route::get('/' . $uri, fn () => view($view, ['title' => $title]))->name($uri);
    }

    Route::redirect('/badges', '/badge');
});
// ================= VERSIONED STOREFRONT API (Next.js frontend) =================
// These routes intentionally run inside Laravel's web/session middleware so the
// Next.js storefront can use the existing secure session-based customer auth.
use App\Http\Controllers\Api\V1\StorefrontController as ApiStorefrontController;
use App\Http\Controllers\Api\V1\CustomerAuthController as ApiCustomerAuthController;
use App\Http\Controllers\Api\V1\CustomerCommerceController as ApiCustomerCommerceController;

Route::prefix('api/v1')->name('api.v1.')->group(function () {
    Route::get('/home', [ApiStorefrontController::class, 'home']);
    Route::get('/products', [ApiStorefrontController::class, 'products']);
    Route::get('/products/{slug}', [ApiStorefrontController::class, 'product']);
    Route::get('/categories', [ApiStorefrontController::class, 'categories']);
    Route::get('/brands', [ApiStorefrontController::class, 'brands']);
    Route::get('/settings', [ApiStorefrontController::class, 'settings']);
Route::post('/checkout', [ApiCheckoutController::class, 'place'])
    ->middleware('throttle:10,1');
// Customer returns
Route::get('/returns', [CustomerReturnController::class, 'index']);
Route::post('/orders/{number}/returns', [CustomerReturnController::class, 'store']);
Route::get('/returns/{returnRequest}', [CustomerReturnController::class, 'show']);

Route::post('/checkout/razorpay/verify', [ApiCheckoutController::class, 'verifyPayment'])
    ->middleware('throttle:10,1');
    
    Route::get('/customer', [ApiCustomerAuthController::class, 'me']);
    Route::post('/customer/register', [ApiCustomerAuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/customer/login', [ApiCustomerAuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/customer/logout', [ApiCustomerAuthController::class, 'logout']);

    Route::get('/cart', [ApiCustomerCommerceController::class, 'cart']);
    Route::post('/cart/items', [ApiCustomerCommerceController::class, 'addToCart'])->middleware('throttle:30,1');
    Route::patch('/cart/items', [ApiCustomerCommerceController::class, 'updateCart']);
    Route::delete('/cart', [ApiCustomerCommerceController::class, 'clearCart']);

    Route::middleware('auth')->group(function () {
        Route::patch('/customer/profile', [ApiCustomerAuthController::class, 'updateProfile']);
        Route::patch('/customer/password', [ApiCustomerAuthController::class, 'updatePassword']);
        Route::get('/wishlist', [ApiCustomerCommerceController::class, 'wishlist']);
        Route::post('/wishlist/{product}', [ApiCustomerCommerceController::class, 'toggleWishlist']);
        Route::get('/orders', [ApiCustomerCommerceController::class, 'orders']);
        Route::get('/orders/{number}', [ApiCustomerCommerceController::class, 'order']);
        Route::get('/addresses', [ApiCustomerCommerceController::class, 'addresses']);
        Route::post('/addresses', [ApiCustomerCommerceController::class, 'saveAddress']);
        Route::patch('/addresses/{address}', [ApiCustomerCommerceController::class, 'updateAddress']);
        Route::patch('/addresses/{address}/default', [ApiCustomerCommerceController::class, 'setDefaultAddress']);
        Route::delete('/addresses/{address}', [ApiCustomerCommerceController::class, 'deleteAddress']);
        Route::post('/products/{product}/reviews', [ApiCustomerCommerceController::class, 'submitReview'])->middleware('throttle:5,1');
    });
});
