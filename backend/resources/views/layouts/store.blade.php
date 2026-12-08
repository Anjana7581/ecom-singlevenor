@php
    // ---------- REAL DATA FROM BACKEND (Admin > Settings) ----------
    // If the settings row is empty/missing, it falls back to the old config/inline values.
    $setting    = \App\Models\Setting::first();
    $brandName  = $setting?->site_name ?: config('store.name');
    $tagline    = $setting?->tagline ?: config('store.tagline');
    $logoUrl    = $setting?->logo ? asset('storage/' . $setting->logo) : null;   // null = text logo
    $waNumber   = preg_replace('/\D/', '', (string) ($setting?->whatsapp ?: config('store.whatsapp')));
    $waLink     = 'https://wa.me/' . $waNumber;
    $copyright  = $setting?->footer_copyright ?: '© ' . date('Y') . ' ' . $brandName . '. All Rights Reserved.';

    // ---------- INLINE VALUES (edit freely, no backend needed) ----------
    $freeMin    = number_format(config('store.free_shipping_min'));
    // TOP BLACK BAR — one by one, from Admin → Settings → Marquee
    $sTop = \App\Models\Setting::first();
    $announce = collect(preg_split("/\r\n|\n|\r/", (string) ($sTop?->marquee_text ?? '')))
        ->map(fn ($line) => trim($line))
        ->filter()->values()->all();
    if (empty($announce)) {
        $announce = [
            "Free shipping on all orders",
            'Cash on Delivery available',
            'Dispatch within 24 hours',
        ];
    }
    // Adds https:// if the admin typed a link without it. Empty value = icon is hidden.
    $fixUrl = function ($u) {
        $u = trim((string) $u);
        if ($u === '') return null;
        return preg_match('#^https?://#i', $u) ? $u : 'https://' . ltrim($u, '/');
    };
    $social = [                                   // all from backend; empty = icon not shown
        'facebook'  => $fixUrl($setting?->facebook),
        'instagram' => $fixUrl($setting?->instagram),
        'youtube'   => $fixUrl($setting?->youtube),
        'x'         => $fixUrl($setting?->x_link),
        'whatsapp'  => $waNumber !== '' ? $waLink : null,
    ];
    $hasSocial = collect($social)->filter()->isNotEmpty();
    $policies = [                                 // pages don't exist yet (see backend suggestions)
        'Privacy Policy'    => '#',
        'Terms & Conditions'=> '#',
        'Refund Policy'     => '#',
        'Shipping Policy'   => '#',
    ];
    // ---------- shared data ----------
    $cartCount     = collect(session('cart', []))->sum();
    $navCategories = \App\Models\Category::where('is_active', true)->orderBy('name')->get();
    $navMain       = $navCategories->take(4);
    $navMore       = $navCategories->slice(4);
    $activeCats    = (array) request()->input('category', []);
    $trackUrl      = auth()->check() ? route('store.account.orders') : route('signin');
@endphp
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  @include('layouts.meta-pixel')
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
  <title>@yield('title', $brandName)</title>
  <meta name="description" content="@yield('description', $tagline)" />
  <meta name="theme-color" content="#0068E8" />
  <link rel="canonical" href="{{ url()->current() }}" />

  {{-- Favicon / app icons --}}
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('storefront/img/placeholder.svg') }}" />
  <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('storefront/img/placeholder.svg') }}" />
  <link rel="apple-touch-icon" href="{{ asset('storefront/img/placeholder.svg') }}" />

  {{-- Open Graph / social share (WhatsApp, Facebook, etc.) --}}
  @php
    $ogImage = $logoUrl ?: asset('storefront/img/placeholder.svg');
    $ogTitle = $__env->yieldContent('title', $brandName);
    $ogDesc = $__env->yieldContent('description', $tagline);
    if (isset($product)) {
        $ogImage = $product->image_url ?: $ogImage;
        if (! \Illuminate\Support\Str::startsWith($ogImage, ['http://', 'https://'])) { $ogImage = url($ogImage); }
        $ogTitle = $product->name . ' — ₹' . number_format($product->final_price, 2) . ($product->on_sale ? ' (' . $product->discount_percent . '% OFF)' : '') . ' | ' . $brandName;
        $ogDesc = \Illuminate\Support\Str::limit(strip_tags((string) ($product->description ?: $product->name)), 150);
    }
  @endphp
  <meta property="og:type" content="{{ isset($product) ? 'product' : 'website' }}" />
  <meta property="og:site_name" content="{{ $brandName }}" />
  <meta property="og:title" content="{{ $ogTitle }}" />
  <meta property="og:description" content="{{ $ogDesc }}" />
  <meta property="og:url" content="{{ url()->current() }}" />
  <meta property="og:image" content="{{ $ogImage }}" />
  <meta property="og:image:alt" content="{{ isset($product) ? $product->name : $brandName }}" />
  <meta property="og:locale" content="en_IN" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="{{ $ogTitle }}" />
  <meta name="twitter:description" content="{{ $ogDesc }}" />
  <meta name="twitter:image" content="{{ $ogImage }}" />
  @if (isset($product))
  <meta property="product:price:amount" content="{{ number_format($product->final_price, 2, '.', '') }}" />
  <meta property="product:price:currency" content="INR" />
  <meta property="product:availability" content="{{ $product->stock > 0 ? 'in stock' : 'out of stock' }}" />
  @if ($product->brand)<meta property="product:brand" content="{{ $product->brand->name }}" />@endif
  @php
    $ld = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Product',
        'name'        => $product->name,
        'image'       => [$ogImage],
        'description' => $ogDesc,
        'sku'         => (string) $product->sku,
        'offers'      => [
            '@type'         => 'Offer',
            'url'           => url()->current(),
            'priceCurrency' => 'INR',
            'price'         => number_format($product->final_price, 2, '.', ''),
            'availability'  => $product->stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
        ],
    ];
    if ($product->brand) { $ld['brand'] = ['@type' => 'Brand', 'name' => $product->brand->name]; }
  @endphp
  <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
  @endif
  @stack('styles')
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" />
  <link rel="stylesheet" href="{{ asset('storefront/css/styles.css') }}" />
  <link rel="stylesheet" href="{{ asset('storefront/css/orbit.css') }}?v=4" />
  <style>
    /* Mobile menu: whole drawer scrolls when content is taller than the screen */
    .o-drawer { overflow-y: auto !important; overflow-x: hidden !important; -webkit-overflow-scrolling: touch; overscroll-behavior: contain; max-height: 100vh; max-height: 100dvh; }
    .o-drawer > * { flex-shrink: 0 !important; }
    /* nav links must not scroll in their own box: the drawer scrolls everything together */
    .o-drawer__nav { flex: none !important; height: auto !important; max-height: none !important; min-height: 0; overflow: visible !important; }
    .o-drawer__acc, .o-drawer__foot { flex: none !important; }
    .o-drawer__foot { padding-bottom: calc(16px + env(safe-area-inset-bottom, 0px)); }
  </style>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <!-- Announcement bar -->
  <div class="o-announce" id="announce">
    @foreach ($announce as $i => $msg)
      <span class="{{ $i === 0 ? 'is-on' : '' }}">{{ $msg }}</span>
    @endforeach
  </div>

  <!-- Header -->
  <header class="o-header">
    <div class="o-wrap o-header__row">
      <button class="o-icon o-burger nav-toggle" aria-label="Open menu" aria-expanded="false">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
      </button>

      <a href="{{ route('store.home') }}" class="o-logo" aria-label="{{ $brandName }}">
        @if ($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $brandName }}" />@else{{ $brandName }}@endif
      </a>

      <form class="o-search" role="search" method="GET" action="{{ route('store.shop') }}">
        <button type="submit" aria-label="Search"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg></button>
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search products..." aria-label="Search the store" />
      </form>

      <div class="o-actions">
        <a href="{{ $trackUrl }}" class="o-track">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>
          <span>Track Order</span>
        </a>

        @auth
          @if (auth()->user()->is_admin)
            <a href="{{ route('admin.dashboard') }}" class="o-track" title="Open admin panel"><span style="display:inline">Admin</span></a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="o-track"><span style="display:inline">Sign out</span></button></form>
          @else
            <div class="account-dropdown" id="accountDropdown">
              <button type="button" class="account-dropdown__toggle" aria-haspopup="true" aria-expanded="false">
                <span class="account-dropdown__avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span>{{ \Illuminate\Support\Str::limit(auth()->user()->name, 12) }}</span>
              </button>
              <div class="account-dropdown__menu" role="menu">
                <a href="{{ route('store.account.index') }}">My Account</a>
                <a href="{{ route('store.account.orders') }}">My Orders</a>
                <a href="{{ route('store.account.addresses') }}">Addresses</a>
                <a href="{{ route('store.wishlist') }}">♥ Wishlist</a>
                <div class="account-dropdown__divider"></div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="account-dropdown__logout">Sign out</button></form>
              </div>
            </div>
          @endif
        @else
          <a href="{{ route('signin') }}" class="o-icon" aria-label="Sign in" title="Sign in">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
          </a>
        @endauth

        <a href="{{ route('store.cart') }}" class="o-icon" aria-label="Cart">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
          @if ($cartCount > 0)<span class="o-count">{{ $cartCount }}</span>@endif
        </a>
      </div>
    </div>
  </header>

  <!-- Category nav -->
  <nav class="o-nav" aria-label="Primary">
    <div class="o-wrap o-nav__in">
      <a href="{{ route('store.home') }}" @if (request()->routeIs('store.home')) aria-current="page" @endif>Home</a>
      @foreach ($navMain as $c)
        <a href="{{ route('store.shop', ['category' => $c->slug]) }}" @if (in_array($c->slug, $activeCats)) aria-current="page" @endif>{{ $c->name }}</a>
      @endforeach
      <div class="o-more">
        <button type="button" aria-haspopup="true">More
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
        </button>
        <div class="o-more__menu">
          @foreach ($navMore as $c)
            <a href="{{ route('store.shop', ['category' => $c->slug]) }}">{{ $c->name }}</a>
          @endforeach
          <a href="{{ route('store.shop') }}">All Products</a>
          <a href="{{ route('store.shop', ['on_sale' => 1]) }}">Offers</a>
          <a href="{{ route('store.shop', ['sort' => 'newest']) }}">New Arrivals</a>
          @auth @if (!auth()->user()->is_admin)<a href="{{ route('store.wishlist') }}">♥ Wishlist</a>@endif @endauth
          <a href="{{ route('store.contact') }}">Contact</a>
        </div>
      </div>
    </div>
  </nav>

  <!-- Mobile drawer (behaviour handled by storefront/js/main.js) -->
  <div class="o-drawer" id="drawer" aria-hidden="true" role="dialog" aria-label="Menu">
    <div class="o-drawer__head">
      <button type="button" class="drawer-close o-drawer__close" aria-label="Close menu">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M5 5l14 14M19 5L5 19"/></svg>
      </button>
    </div>

    <nav class="o-drawer__nav">
      <a href="{{ route('store.home') }}" @class(['is-on' => request()->routeIs('store.home')])>Home</a>
      @foreach ($navCategories as $c)
        <a href="{{ route('store.shop', ['category' => $c->slug]) }}" @class(['is-on' => request('category') === $c->slug])>{{ $c->name }}</a>
      @endforeach
      <a href="{{ route('store.shop', ['on_sale' => 1]) }}">Offers</a>
      <a href="{{ route('store.contact') }}" @class(['is-on' => request()->routeIs('store.contact')])>Contact</a>
    </nav>

    <div class="o-drawer__acc">
      @guest
        <a href="{{ route('signin') }}">Sign in</a>
        <a href="{{ route('signup') }}">Create account</a>
      @else
        @if (auth()->user()->is_admin)
          <a href="{{ route('admin.dashboard') }}">Admin dashboard</a>
        @else
          <a href="{{ route('store.account.index') }}">My Account</a>
          <a href="{{ route('store.account.orders') }}">My Orders</a>
          <a href="{{ route('store.wishlist') }}">My Wishlist</a>
        @endif
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
      @endguest
    </div>

    <div class="o-drawer__foot">
      <a href="{{ $trackUrl }}" class="o-drawer__track">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
        Track Order
      </a>
    </div>
  </div>
  <div class="o-scrim" id="drawerScrim"></div>

  <main id="main">

    @if ($errors->has('cart'))
      <div class="o-wrap" style="padding-top:16px"><div style="padding:12px 16px;border-radius:6px;font-size:14px;background:#fef2f2;color:#b91c1c;border:1px solid #fecaca">{{ $errors->first('cart') }}</div></div>
    @endif

    @yield('content')
  </main>

  <!-- Trust strip -->
  <section class="o-trust">
    <div class="o-wrap o-trust__in">
      <div class="o-trust__item">
        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg>
        <b>Cash On Delivery</b><span>You can choose to pay after you receive your order.</span>
      </div>
      <div class="o-trust__item">
        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/></svg>
        <b>Free Shipping</b><span>Free delivery on every order, no extra charges.</span>
      </div>
      <div class="o-trust__item">
        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/></svg>
        <b>Secure Payment</b><span>Your payment information is processed securely.</span>
      </div>
      <div class="o-trust__accept">
        <b>We accept:</b>
        <div class="o-chips" style="justify-content:flex-start;margin:0">
          <span class="o-chip">Cash on delivery</span><span class="o-chip"><i>UPI</i></span>
        </div>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer class="o-footer">
    <div class="o-wrap">
      <div class="o-footer__grid">
        <a href="{{ route('store.home') }}" class="o-logo">@if ($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $brandName }}" />@else{{ $brandName }}@endif</a>
        <div>
          <h4>Categories</h4>
          <ul>
            @forelse ($navCategories->take(6) as $c)
              <li><a href="{{ route('store.shop', ['category' => $c->slug]) }}">{{ $c->name }}</a></li>
            @empty
              <li><a href="{{ route('store.shop') }}">All products</a></li>
            @endforelse
          </ul>
        </div>
        <div>
          <h4>Support</h4>
          <ul>
            @foreach ($policies as $label => $url)<li><a href="{{ $url }}">{{ $label }}</a></li>@endforeach
            <li><a href="{{ route('store.contact') }}">Contact us</a></li>
          </ul>
        </div>
        <div>
          @if ($hasSocial)
          <h4>Follow us:</h4>
          <div class="o-social">
            @if ($social['facebook'])<a href="{{ $social['facebook'] }}" style="background:#1877f2" aria-label="Facebook" target="_blank" rel="noopener"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M14 8V6.5c0-.8.2-1.2 1.3-1.2H17V2.1C16.6 2 15.6 2 14.6 2 12.2 2 10.5 3.5 10.5 6.2V8H8v3.4h2.5V22H14V11.4h2.7L17 8z"/></svg></a>@endif
            @if ($social['instagram'])<a href="{{ $social['instagram'] }}" style="background:linear-gradient(45deg,#f9ce34,#ee2a7b,#6228d7)" aria-label="Instagram" target="_blank" rel="noopener"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg></a>@endif
            @if ($social['youtube'])<a href="{{ $social['youtube'] }}" style="background:#ff0000" aria-label="YouTube" target="_blank" rel="noopener"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2C2 8.8 2 12 2 12s0 3.2.4 4.8a2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8c.4-1.6.4-4.8.4-4.8s0-3.2-.4-4.8zM10 15V9l5.2 3z"/></svg></a>@endif
            @if ($social['x'])<a href="{{ $social['x'] }}" style="background:#000000" aria-label="X (Twitter)" target="_blank" rel="noopener"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.3-8.3L2 3h6.4l4.4 5.9zm-1.1 16.2h1.7L7.4 4.7H5.6z"/></svg></a>@endif
            @if ($social['whatsapp'])<a href="{{ $social['whatsapp'] }}" style="background:#25d366" aria-label="WhatsApp" target="_blank" rel="noopener"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.1-1.3A10 10 0 1 0 12 2zm5.2 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.2-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.3.5-.4.4c-.1.2-.3.3-.1.6.2.3.7 1.2 1.5 1.9 1 .9 1.9 1.2 2.2 1.3.3.1.4.1.6-.1l.8-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.1.1.6-.1 1.2z"/></svg></a>@endif
          </div>
          @endif
        </div>
      </div>
      <div class="o-footer__bottom">{{ $copyright }}</div>
    </div>
  </footer>
  <nav class="o-tabbar" aria-label="Quick navigation">
    <a href="{{ route('store.home') }}" @class(['is-on' => request()->routeIs('store.home')])>
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
      Home
    </a>
    <a href="{{ route('store.shop') }}" @class(['is-on' => request()->routeIs('store.shop', 'store.product')])>
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
      Shop
    </a>
    <a href="{{ route('store.wishlist') }}" @class(['is-on' => request()->routeIs('store.wishlist')])>
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
      Wishlist
    </a>
    <a href="{{ route('store.cart') }}" @class(['is-on' => request()->routeIs('store.cart')])>
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M6 7h12l1 13H5L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
      Cart
      @if ($cartCount > 0)<span class="o-count">{{ $cartCount }}</span>@endif
    </a>
    <a href="{{ auth()->check() ? route('store.account.index') : route('signin') }}" @class(['is-on' => request()->routeIs('store.account.*', 'signin', 'signup')])>
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
      {{ auth()->check() ? 'Account' : 'Sign in' }}
    </a>
  </nav>

  @if ($waNumber !== '')
  <a href="{{ $waLink }}" target="_blank" rel="noopener" class="o-wa" aria-label="Chat on WhatsApp">
    <svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.1-1.3A10 10 0 1 0 12 2zm5.2 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.2-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.3.5-.4.4c-.1.2-.3.3-.1.6.2.3.7 1.2 1.5 1.9 1 .9 1.9 1.2 2.2 1.3.3.1.4.1.6-.1l.8-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.1.1.6-.1 1.2z"/></svg>
  </a>
  @endif
  <div class="o-toast" id="oToast" role="status"></div>

  <script src="{{ asset('storefront/js/main.js') }}" defer></script>
  <script>
    // toast helper
    window.oToast = function (msg) {
      var t = document.getElementById('oToast'); t.textContent = msg; t.classList.add('show');
      clearTimeout(t._h); t._h = setTimeout(function () { t.classList.remove('show'); }, 2600);
    };

    // Show success message
    @if (session('success'))
      setTimeout(function () {
        window.oToast(@json(session('success')));
      }, 500);
    @endif

    // Show error message
    @if (session('error'))
      setTimeout(function () {
        window.oToast(@json(session('error')));
      }, 500);
    @endif

    // Keep your original code below unchanged
    // generic auto-rotating slider: oSlider(slides, dots, ms)
    window.oSlider = function (slides, dots, ms) {
      if (!slides.length) return;
      var i = 0, timer;
      function go(n) {
        i = (n + slides.length) % slides.length;
        slides.forEach(function (s, k) { s.classList.toggle('is-on', k === i); });
        dots.forEach(function (d, k) { d.classList.toggle('is-on', k === i); });
      }
      function auto() { clearInterval(timer); if (slides.length > 1) timer = setInterval(function () { go(i + 1); }, ms || 5000); }
      dots.forEach(function (d, k) { d.addEventListener('click', function () { go(k); auto(); }); });
      go(0); auto();
    };
    // announcement bar rotation
    (function () {
      var s = document.querySelectorAll('#announce span'); if (s.length < 2) return;
      var i = 0; setInterval(function () { s[i].classList.remove('is-on'); i = (i + 1) % s.length; s[i].classList.add('is-on'); }, 4000);
    })();
    // account dropdown
    (function () {
      var dd = document.getElementById('accountDropdown'); if (!dd) return;
      var tg = dd.querySelector('.account-dropdown__toggle');
      function set(o) { dd.classList.toggle('open', o); tg.setAttribute('aria-expanded', o ? 'true' : 'false'); }
      tg.addEventListener('click', function (e) { e.stopPropagation(); set(!dd.classList.contains('open')); });
      document.addEventListener('click', function (e) { if (!dd.contains(e.target)) set(false); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
    })();
  </script>
  @stack('scripts')
</body>
</html>