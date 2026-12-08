@props(['product'])
@php
    $isNew = $product->created_at?->gt(now()->subDays(30));
    $img   = $product->image_url ?? asset('storefront/img/placeholder.svg');
    $url   = route('store.product', $product->slug);

    // one wishlist query per request instead of one per card
    $wishIds = [];
    if (auth()->check()) {
        if (! app()->bound('orbit.wishlist')) {
            app()->instance('orbit.wishlist', \App\Models\WishlistItem::where('user_id', auth()->id())->pluck('product_id')->all());
        }
        $wishIds = app('orbit.wishlist');
    }
    $isWishlisted = in_array($product->id, $wishIds);

    // ---- variants (colours): shown like Flipkart / Meesho cards ----
    $variants  = $product->variants ?? collect();
    $vCount    = $variants->count();
    $available = $vCount ? (int) $variants->sum('stock') : (int) $product->stock;
    $lowStock  = $available > 0 && $available <= 5;
    $heart = '<svg width="18" height="18" viewBox="0 0 24 24" fill="' . ($isWishlisted ? 'currentColor' : 'none') . '" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>';
@endphp
<article class="o-card">
  <div class="o-card__img">
    <div class="o-badges">
      @if ($product->on_sale)
        <span class="o-badge">{{ $product->discount_percent }}% OFF</span>
      @elseif ($product->badge)
        <span class="o-badge">{{ $product->badge }}</span>
      @endif
      @if ($isNew)<span class="o-badge o-badge--new">NEW!</span>@endif
    </div>

    @auth
      <form method="POST" action="{{ route('store.wishlist.toggle', $product->id) }}">
        @csrf
        <button type="submit" class="o-heart {{ $isWishlisted ? 'is-on' : '' }}" aria-label="{{ $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' }}">{!! $heart !!}</button>
      </form>
    @else
      <a href="{{ route('signin') }}" class="o-heart" title="Sign in to save to wishlist" aria-label="Sign in to save to wishlist">{!! $heart !!}</a>
    @endauth

    <a href="{{ $url }}" style="display:block;height:100%"><img src="{{ $img }}" alt="{{ $product->name }}" loading="lazy" /></a>
    @if ($available <= 0)<div class="o-oos">Out of stock</div>@endif
  </div>

  <a href="{{ $url }}" class="o-card__name">{{ $product->name }}</a>
  <div class="o-card__brand">{{ $product->brand?->name ?? $product->category?->name }}</div>
  <div class="o-card__price">
    <b>₹{{ number_format($product->final_price, 2) }}</b>
    @if ($product->on_sale)<s>₹{{ number_format($product->price, 2) }}</s>@endif
  </div>

  {{-- colour options: small photo dots + "3 colours" --}}
  @if ($vCount)
    <a href="{{ $url }}" class="o-card__vars" aria-label="{{ $vCount }} colour options">
      <span class="o-card__dots">
        @foreach ($variants->take(4) as $v)
          <span class="o-card__dot {{ $v->stock <= 0 ? 'is-out' : '' }}" title="{{ $v->name }}{{ $v->stock <= 0 ? ' (out of stock)' : '' }}">
            @if ($v->image_url)
              <img src="{{ $v->image_url }}" alt="{{ $v->name }}" loading="lazy" />
            @else
              {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($v->name, 0, 1)) }}
            @endif
          </span>
        @endforeach
        @if ($vCount > 4)<span class="o-card__dot o-card__dot--more">+{{ $vCount - 4 }}</span>@endif
      </span>
      <span class="o-card__vtext">{{ $vCount }} {{ \Illuminate\Support\Str::plural('colour', $vCount) }}</span>
    </a>
  @endif

  @if ($lowStock)<div class="o-card__low">Only {{ $available }} left</div>@endif
</article>

@once
<style>
  .o-card__vars{display:flex;align-items:center;gap:8px;margin-top:8px;text-decoration:none;color:inherit}
  .o-card__dots{display:inline-flex;align-items:center}
  .o-card__dot{width:22px;height:22px;border-radius:50%;border:1.5px solid #fff;box-shadow:0 0 0 1px #d1d5db;background:#f3f4f6;margin-left:-6px;display:inline-flex;align-items:center;justify-content:center;font-size:10px;font-weight:600;color:#374151;overflow:hidden;flex:none}
  .o-card__dot:first-child{margin-left:0}
  .o-card__dot img{width:100%;height:100%;object-fit:cover;display:block}
  .o-card__dot.is-out{opacity:.35}
  .o-card__dot--more{background:#111;color:#fff;box-shadow:0 0 0 1px #111}
  .o-card__vtext{font-size:12px;color:#6b7280;white-space:nowrap}
  .o-card__low{margin-top:6px;font-size:12px;font-weight:600;color:#dc2626}
</style>
@endonce