@extends('layouts.store')

@section('title', config('store.name') . ' — ' . config('store.tagline'))

@section('content')
@php
    // =================== INLINE VALUES — edit these ===================
    $chev = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>';
    $brandName = config('store.name');
    $freeMin   = number_format(config('store.free_shipping_min'));

    $h = $hero->values();   // latest products — used as fallback artwork until real banners are added

    // Hero slides (defaults — replaced by admin banners below when any exist)
    $slides = [
        ['title' => 'Bold style, made for everyday.',     'text' => 'Fresh drops in shoes, watches and more — at offer prices.', 'cta' => 'Shop Now',      'link' => route('store.shop'),                         'image' => $h->get(0)?->image_url],
        ['title' => 'Time that defines your style.',      'text' => 'Statement pieces picked to complete your look.',           'cta' => 'View Offers',    'link' => route('store.shop', ['on_sale' => 1]),       'image' => $h->get(1)?->image_url],
        ['title' => 'New arrivals, every single week.',   'text' => 'Be the first to grab the latest drops.',                    'cta' => 'New Arrivals',   'link' => route('store.shop', ['sort' => 'newest']),   'image' => $h->get(2)?->image_url],
    ];

    // =================== ONE MARQUEE — FROM ADMIN SETTINGS ===================
    // Admin → Settings → Marquee: one item per line. Same content in all 3 places.
    $s = \App\Models\Setting::first();
    $marquee = collect(preg_split("/\r\n|\n|\r/", (string) ($s?->marquee_text ?? '')))->map(fn ($line) => trim($line))->filter()->values()->all();
    if (empty($marquee)) {
        $marquee = ['FREE SHIPPING ON ALL ORDERS 🚚', 'EXTRA ' . rtrim(rtrim(number_format(config('store.online_discount_percent'), 2), '0'), '.') . '% OFF ON ONLINE PAYMENT 💳', 'CASH ON DELIVERY 💵', 'DISPATCH WITHIN 48 HOURS 💗', 'EASY 7-DAY RETURNS 🔁', 'NEW DROPS EVERY WEEK ✨'];
    }

    $sale = [
        'eyebrow' => 'Shop before it ends:',
        'title'   => 'Festive coupon codes are live 🎉',
        'cta'     => 'Shop Now',
        'link'    => route('store.shop', ['on_sale' => 1]),
        'ends'    => '2026-12-31T23:59:59',   // sale end date (local time)
    ];

    $banner  = ['title' => 'Beyond the basics.', 'text' => 'Highlight your best work in one place so your visitors can find exactly what they need.', 'cta' => 'Explore', 'link' => route('store.shop'), 'image' => $topDeal?->image_url];
    $halves  = [
        ['class' => 'o-half--brand', 'title' => $brandName . ' Collection', 'text' => 'Explore our carefully selected collection of watches, shoes, accessories and trending fashion — designed for those who want to stand out with confidence.', 'image' => $h->get(3)?->image_url],
        ['class' => '', 'title' => 'Time that defines your style', 'text' => 'Discover stylish watches and modern statement pieces. Find the perfect watch to complete your everyday look.', 'image' => $h->get(4)?->image_url],
    ];
    $collections = $categories->take(3);

    $feature = ['eyebrow' => 'Just arrived', 'title' => $newest?->name ?? 'The Collective', 'text' => 'Fresh in store and ready to ship. Be the first to get it — limited stock available.', 'cta' => 'Shop Now', 'link' => $newest ? route('store.product', $newest->slug) : route('store.shop'), 'image' => $newest?->image_url];

    $testimonials = [
        ['text' => 'The perfect blend of form and function. It\'s exactly what I was looking for and has quickly become a staple in my daily routine. Highly recommended for anyone who values true craftsmanship.', 'name' => 'Sidharth Ravi'],
        ['text' => 'Delivery was quick and the quality honestly beats what I paid for. Packaging was neat and the colour matched the photos perfectly.', 'name' => 'Aswin K.'],
        ['text' => 'Ordered on Cash on Delivery, got it in 3 days. Great value — will be ordering again for sure.', 'name' => 'Nikhil M.'],
        ['text' => 'Customer support on Whatspp helped me pick the right size within minutes. Loved the experience.', 'name' => 'Fathima S.'],
        ['text' => 'Stylish, comfortable and well priced. My friends keep asking where I got it from.', 'name' => 'Arjun P.'],
    ];

    $faqs = [
        ['q' => 'Is there a shipping fee?',                 'a' => "No. Delivery charges are already included in the product price, so you pay nothing extra at checkout."],
        ['q' => 'How long will it take to receive my order?', 'a' => 'Orders are dispatched within 24–48 hours and usually reach you in 3–7 working days depending on your location.'],
        ['q' => 'How do I return a product?',               'a' => 'Contact us on Whatsapp within 7 days of delivery with your order number and photos. We will arrange a pickup or replacement.'],
        ['q' => 'How long will it take to receive my refund?', 'a' => 'Refunds are processed within 5–7 working days after the returned product reaches us.'],
    ];

    $story = ['title' => 'Established in 2026', 'text' => 'We started with a simple goal: to create the things we couldn\'t find elsewhere. Today, we focus on functional design and premium quality, so you can focus on what matters most.'];

    // Featured products (first 8 unique from category rows + picks + hero)
    $featured = $categories->flatMap(fn ($c) => $c->products)->merge($picks)->merge($hero)->unique('id')->take(8);

    // =================== BANNERS FROM ADMIN ===================
    // Banners added in Admin → Banners replace the defaults above.
    // If none are added for a position, the default design stays.
$mk = fn ($b) => [
    'title' => $b->display_title ?: ($b->title ?? $b->heading ?? $b->name ?? ''),
    'text'  => $b->display_subtitle ?: ($b->subtitle ?? $b->description ?? $b->text ?? ''),
    'cta' => (str_starts_with((string)($b->display_cta_label ?? ''), '/') || str_starts_with((string)($b->display_cta_label ?? ''), 'http')) ? 'Shop Now' : ($b->display_cta_label ?: 'Shop Now'),
    'link'  => $b->display_cta_url ?: ($b->cta_url ?? $b->link ?? $b->url ?? route('store.shop')),
    'image' => $b->image_url,
];
    $bn = fn ($pos) => ($banners[$pos] ?? collect());

    if ($bn('hero')->isNotEmpty())    { $slides  = $bn('hero')->map($mk)->values()->all(); }
    if ($bn('banner')->isNotEmpty())  { $banner  = $mk($bn('banner')->first()); }
    if ($bn('split')->isNotEmpty()) {
        $fromAdmin = $bn('split')->take(2)->map(fn ($b) => $mk($b) + ['class' => ''])->values()->all();
        $halves = array_slice(array_merge($fromAdmin, array_slice($halves, count($fromAdmin))), 0, 2);
    }
    if ($bn('feature')->isNotEmpty()) { $feature = $mk($bn('feature')->first()) + ['eyebrow' => '']; }
@endphp

{{-- HERO SLIDER --}}
<section class="o-hero" data-hero>
  @foreach ($slides as $i => $s)
    <div class="o-hero__slide o-bg {{ $i === 0 ? 'is-on' : '' }}" @if ($s['image']) style="--bg:url('{{ $s['image'] }}')" @endif>
      @if ($s['image'])<img class="o-img" src="{{ $s['image'] }}" alt="" @if ($i > 0) loading="lazy" @endif>@endif
      <div class="o-hero__in">
        <h2>{{ $s['title'] }}</h2>
        <p>{{ $s['text'] }}</p>
        <a href="{{ $s['link'] }}" class="o-btn o-btn--light">{{ $s['cta'] }} {!! $chev !!}</a>
      </div>
    </div>
  @endforeach
  <div class="o-dots">@foreach ($slides as $i => $s)<button type="button" aria-label="Slide {{ $i + 1 }}" class="{{ $i === 0 ? 'is-on' : '' }}"></button>@endforeach</div>
</section>

<x-store.marquee :items="$marquee" />

{{-- SALE COUNTDOWN --}}
<!-- <section class="o-sale" data-countdown data-end="{{ $sale['ends'] }}">
  <div class="o-wrap o-sale__in">
    <div>
      <small>{{ $sale['eyebrow'] }}</small>
      <h2>{{ $sale['title'] }}</h2>
      <a href="{{ $sale['link'] }}" class="o-btn o-btn--light" style="border-radius:99px">{{ $sale['cta'] }} {!! $chev !!}</a>
    </div>
    <div class="o-cd">
      <div><b data-d>00</b><i>DAYS</i></div><div><b data-h>00</b><i>HOURS</i></div>
      <div><b data-m>00</b><i>MINS</i></div><div><b data-s>00</b><i>SECS</i></div>
    </div>
  </div>
</section> -->

{{-- FEATURED PRODUCTS --}}
<section class="o-section">
  <div class="o-wrap">
    <div class="o-head">
      <h2>Featured Products</h2>
      <a href="{{ route('store.shop') }}" class="o-btn" style="padding:10px 18px;border-color:#d1d5db;border-radius:99px">View All {!! $chev !!}</a>
    </div>
    @if ($featured->isEmpty())
      <p style="color:var(--o-mute)">No products yet. Add categories and products from the admin panel.</p>
    @else
      <div class="o-grid">
        @foreach ($featured as $product)<x-store.product-card :product="$product" />@endforeach
      </div>
    @endif
  </div>
</section>

{{-- BIG BANNER --}}
<section class="o-banner o-bg" @if ($banner['image']) style="--bg:url('{{ $banner['image'] }}')" @endif>
  @if ($banner['image'])<img class="o-img" src="{{ $banner['image'] }}" alt="" loading="lazy">@endif
  <div>
    <h2>{{ $banner['title'] }}</h2>
    <p>{{ $banner['text'] }}</p>
    <a href="{{ $banner['link'] }}" class="o-btn o-btn--light">{{ $banner['cta'] }} {!! $chev !!}</a>
  </div>
</section>

{{-- SPLIT PANELS --}}
<section class="o-split">
  @foreach ($halves as $hf)
    <div class="o-half {{ $hf['class'] }} o-bg" @if ($hf['image']) style="--bg:url('{{ $hf['image'] }}')" @endif>
      @if ($hf['image'])<img class="o-img" src="{{ $hf['image'] }}" alt="" loading="lazy">@endif
      <div><h2>{{ $hf['title'] }}</h2><p>{{ $hf['text'] }}</p></div>
    </div>
  @endforeach
</section>

{{-- COLLECTIONS (from your categories) --}}
@if ($collections->isNotEmpty())
<section class="o-section">
  <div class="o-wrap">
    <div class="o-center">
      <h2>Shop Favorite Collections</h2>
      <p>Find exactly what you're looking for with our curated collections, organized for easy browsing.</p>
    </div>
    <div class="o-collections">
      @foreach ($collections as $c)
        @php $cimg = \App\Support\StorageImage::url($c->cover, (int) $c->id, $c->slug); @endphp
        <a href="{{ route('store.shop', ['category' => $c->slug]) }}" class="o-tile o-bg" @if ($cimg) style="--bg:url('{{ $cimg }}')" @endif>
          @if ($cimg)<img class="o-img" src="{{ $cimg }}" alt="" loading="lazy">@endif
          <div><h3>{{ $c->name }}</h3><p>{{ $c->products_count }} {{ \Illuminate\Support\Str::plural('product', $c->products_count) }} — tap to explore the collection.</p></div>
        </a>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- FEATURE SPLIT --}}
<section class="o-feature">
  <div class="o-feature__img o-bg" @if ($feature['image']) style="--bg:url('{{ $feature['image'] }}')" @endif>
    @if ($feature['image'])<img class="o-img" src="{{ $feature['image'] }}" alt="" loading="lazy">@endif
  </div>
  <div class="o-feature__txt">
    <small>{{ $feature['eyebrow'] }}</small>
    <h2>{{ \Illuminate\Support\Str::limit($feature['title'], 40) }}</h2>
    <p>{{ $feature['text'] }}</p>
    <a href="{{ $feature['link'] }}" class="o-btn" style="border-color:#bbb">{{ $feature['cta'] }} {!! $chev !!}</a>
  </div>
</section>

{{-- TESTIMONIALS --}}
<section class="o-section">
  <div class="o-wrap">
    <div class="o-quote" data-quotes>
      @foreach ($testimonials as $i => $t)
        <div class="o-quote__slide {{ $i === 0 ? 'is-on' : '' }}">
          <div class="o-stars">★★★★★</div>
          <blockquote>{{ $t['text'] }}</blockquote>
          <cite>— {{ $t['name'] }}</cite>
        </div>
      @endforeach
      <div class="o-dots">@foreach ($testimonials as $i => $t)<button type="button" aria-label="Testimonial {{ $i + 1 }}" class="{{ $i === 0 ? 'is-on' : '' }}"></button>@endforeach</div>
    </div>
  </div>
</section>

{{-- FAQ --}}
<section class="o-section o-section--tight">
  <div class="o-wrap">
    <div class="o-center"><h2>Frequently Asked</h2></div>
    <div class="o-faq">
      @foreach ($faqs as $f)
        <details><summary>{{ $f['q'] }}</summary><p>{{ $f['a'] }}</p></details>
      @endforeach
    </div>
  </div>
</section>

{{-- STORY --}}
<section class="o-section" style="background:#fafafa">
  <div class="o-wrap"><div class="o-story"><h2>{{ $story['title'] }}</h2><p>{{ $story['text'] }}</p></div></div>
</section>

@endsection

@push('scripts')
<script>
  // hero + testimonials
  var hero = document.querySelector('[data-hero]');
  if (hero) oSlider(hero.querySelectorAll('.o-hero__slide'), hero.querySelectorAll('.o-dots button'), 5500);
  var q = document.querySelector('[data-quotes]');
  if (q) oSlider(q.querySelectorAll('.o-quote__slide'), q.querySelectorAll('.o-dots button'), 7000);

  // sale countdown
  (function () {
    var el = document.querySelector('[data-countdown]'); if (!el) return;
    var end = new Date(el.dataset.end).getTime();
    function pad(n) { return String(n).padStart(2, '0'); }
    function tick() {
      var s = Math.floor(Math.max(0, end - Date.now()) / 1000);
      var v = { d: Math.floor(s / 86400), h: Math.floor(s % 86400 / 3600), m: Math.floor(s % 3600 / 60), s: s % 60 };
      for (var k in v) { var n = el.querySelector('[data-' + k + ']'); if (n) n.textContent = pad(v[k]); }
    }
    tick(); setInterval(tick, 1000);
  })();
</script>
@endpush