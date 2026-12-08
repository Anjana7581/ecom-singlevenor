@extends('layouts.store')

@section('title', $product->name . ' — ' . config('store.name'))
@section('description', \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 150))

@section('content')
@php
    $payments     = ['Cash on delivery', 'UPI', 'Cards'];
    $freeMin      = number_format(config('store.free_shipping_min'));

    $variants = $product->variants ?? collect();
    $hasVariants = $variants->isNotEmpty();

    // Side thumbs = Main + Variant + Gallery, all, no duplicates
    $photos = [];
    $photoVariantIds = [];
    $seen = [];
    $addPhoto = function ($url, $variantId = null) use (&$photos, &$photoVariantIds, &$seen) {
        if (! $url || in_array($url, $seen, true)) return;
        $seen[] = $url;
        $photos[] = $url;
        $photoVariantIds[] = $variantId;
    };
    $addPhoto($product->image_url, null);
    foreach ($variants as $v) { if ($v->image_url) $addPhoto($v->image_url, $v->id); }
    foreach ($product->gallery_urls as $g) $addPhoto($g, null);
    if (! $photos) { $photos = [asset('storefront/img/placeholder.svg')]; $photoVariantIds = [null]; }

    $totalStock = $hasVariants ? (int) $variants->sum('stock') : (int) $product->stock;

    $rows = [
        'Category' => $product->category?->name,
        'Sub category' => $product->subCategory?->name,
        'Brand' => $product->brand?->name,
        'SKU' => $product->sku,
        'Warranty' => $product->warranty,
    ];
    foreach ($product->specifications ?? [] as $spec) { $rows[$spec['label']] = $spec['value']; }
    $rows = array_filter($rows);

    $waBase = 'https://wa.me/' . config('store.whatsapp') . '?text=' . rawurlencode(
        'Hi, I want to order: ' . $product->name . ' (SKU ' . $product->sku . ') - ₹' . number_format($product->final_price, 2) . '.'
    );

    $isWishlisted = auth()->check() && \App\Models\WishlistItem::where('user_id', auth()->id())->where('product_id', $product->id)->exists();

    $reviews = $reviews ?? collect();
    $rvCount = $rvCount ?? $reviews->count();
    $rvAvg   = $rvAvg ?? ($rvCount ? round($reviews->avg('rating'), 1) : 0);
@endphp

<div class="o-wrap">
  <div class="o-crumbs">
    <div>
      <a href="{{ route('store.home') }}">Home</a> / <a href="{{ route('store.shop') }}">Products</a> /
      <span class="cur">{{ $product->name }}</span>
    </div>
    <span class="code">Product Code: {{ $product->sku }}</span>
  </div>

  <section class="o-pdp">
    {{-- GALLERY --}}
    <div class="o-gal">
      <div class="gallery-thumbs" id="oThumbs">
        @foreach ($photos as $i => $photo)
          <button type="button" class="{{ $i === 0 ? 'is-active' : '' }}" data-variant-id="{{ $photoVariantIds[$i] ?? '' }}" data-photo="{{ $photo }}" aria-label="Photo {{ $i + 1 }}"><img src="{{ $photo }}" alt="" /></button>
        @endforeach
      </div>
      <figure class="o-gal__main gallery-main">
        <div class="o-fab">
          @auth
            <form method="POST" action="{{ route('store.wishlist.toggle', $product->id) }}">@csrf
              <button type="submit" class="o-heart {{ $isWishlisted ? 'is-on' : '' }}" aria-label="{{ $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="{{ $isWishlisted ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
              </button>
            </form>
          @else
            <a href="{{ route('signin') }}" class="o-heart" aria-label="Sign in to save to wishlist"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg></a>
          @endauth
          <button type="button" class="o-heart" id="oShare" aria-label="Share this product"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12M8 7l4-4 4 4M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/></svg></button>
        </div>
        <img id="main-photo" src="{{ $photos[0] }}" alt="{{ $product->name }}" style="cursor:pointer" title="Click to select colour" />
      </figure>
    </div>

    {{-- BUY BOX --}}
    <div class="o-info">
      <h1>{{ $product->name }}</h1>
      @if ($product->brand)<div class="brand">{{ $product->brand->name }}</div>@endif

      <div class="o-priceline">
        <span class="now">₹{{ number_format($product->final_price, 2) }}</span>
        @if ($product->on_sale)
          <s>₹{{ number_format($product->price, 2) }}</s>
          <span class="off">{{ $product->discount_percent }}% OFF</span>
        @endif
      </div>
      <hr class="o-rule" />

      <form method="POST" action="{{ route('store.cart.add') }}">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}" />

      @if ($hasVariants)
  <div class="o-label">Colour: <span id="oColorName">Select colour</span></div>
  <div class="o-pills o-color-pills" id="oVariants">
    @foreach ($variants as $v)
      <label class="o-pill o-color-pill {{ $v->stock <= 0 ? 'is-disabled' : '' }}"
             data-variant-id="{{ $v->id }}"
             data-variant-name="{{ $v->name }}"
             data-variant-stock="{{ $v->stock }}"
             data-variant-image="{{ $v->image_url ?? '' }}">
        <input type="radio" name="variant_id" value="{{ $v->id }}" @disabled($v->stock <= 0) />
        <span>{{ $v->name }}</span>
        @if ($v->stock <= 0)<small style="color:#dc2626">Out of stock</small>@else<small style="color:#6b7280">{{ $v->stock }} left</small>@endif
      </label>
    @endforeach
  </div>
  <p id="oVariantError" role="alert" aria-live="polite" hidden style="margin:8px 0 0;color:#dc2626;font-size:13px;font-weight:500;">
    Please select a colour before adding this product to your cart.
  </p>
  <hr class="o-rule" />
@endif

        <div class="o-feats" style="border-top:0;padding-top:0">
          <div><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/></svg>Free Delivery on all orders</div>
          <div><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>@if (config('store.online_discount_percent') > 0)Extra {{ rtrim(rtrim(number_format(config('store.online_discount_percent'), 2), '0'), '.') }}% OFF on online payment @else Secure Payment @endif</div>
          <div><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg>Pay on Delivery</div>
        </div>

        @if ($totalStock > 0)
          <div class="o-cta">
            <div class="qty">
              <button type="button" data-act="-" aria-label="Decrease">−</button>
              <input type="text" name="qty" value="1" inputmode="numeric" aria-label="Quantity" />
              <button type="button" data-act="+" aria-label="Increase">+</button>
            </div>
            <button type="submit" class="o-btn">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg> Add to cart
            </button>
          </div>
          <button type="submit" name="buy_now" value="1" class="o-btn o-btn--green o-btn--block">» Buy now</button>
        @else
          <button type="button" class="o-btn o-btn--block" disabled style="opacity:.55;cursor:not-allowed">Out of stock</button>
        @endif
      </form>

      <a id="wa-order" href="{{ $waBase }}" data-base="{{ $waBase }}" target="_blank" rel="noopener" class="o-btn o-btn--block" style="margin-top:14px;border-color:#d1d5db">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="#25d366"><circle cx="12" cy="12" r="11"/><path fill="#fff" d="M12 5.5a6.5 6.5 0 0 0-5.6 9.8L5.5 18.5l3.3-.9A6.5 6.5 0 1 0 12 5.5zm3.3 9.2c-.1.4-.8.8-1.2.8-.3 0-.7.1-2.1-.5-1.8-.8-3-2.6-3.1-2.7-.1-.1-.7-.9-.7-1.8s.5-1.3.6-1.5c.2-.2.3-.2.5-.2h.3c.1 0 .3 0 .4.3l.5 1.3c0 .1.1.2 0 .3l-.2.3-.3.3c-.1.1-.2.2-.1.4.1.2.5.8 1 1.2.7.6 1.2.8 1.4.9.2.1.3.1.4-.1l.5-.6c.1-.2.3-.1.4-.1l1.2.6c.2.1.3.1.3.2.1.1.1.4 0 .6z"/></svg>
        Enquire via WhatsApp
      </a>

      <div class="o-pay">Pay Securely Using:
        <div class="o-chips">@foreach ($payments as $p)<span class="o-chip">{{ $p }}</span>@endforeach</div>
      </div>
    </div>
  </section>

  {{-- DETAILS --}}
  @if ($rows || $product->description)
  <section class="o-details">
    @if ($rows)
      <div>
        <h2>Details</h2>
        <table><tbody>@foreach ($rows as $label => $value)<tr><td>{{ $label }}</td><td>{{ $value }}</td></tr>@endforeach</tbody></table>
      </div>
    @endif
    @if ($product->description)
      <div><h2>About this product</h2><p>{!! nl2br(e($product->description)) !!}</p></div>
    @endif
  </section>
  @endif

  {{-- RELATED --}}
  @if ($related->isNotEmpty())
  <section class="o-related">
    <h2>You May Also Like</h2>
    <div class="o-grid">@foreach ($related->take(4) as $item)<x-store.product-card :product="$item" />@endforeach</div>
  </section>
  @endif

  {{-- REVIEWS --}}
  <section class="o-reviews">
    <h2>Customer Reviews</h2>
    <div class="o-rv">
      <div class="o-rv__box">
        <div class="o-rv__avg">{{ number_format($rvAvg, 1) }}</div>
        <div class="o-rv__stars {{ $rvCount ? 'has' : '' }}">★★★★★</div>
        <div style="font-weight:500">Based on {{ $rvCount }} {{ \Illuminate\Support\Str::plural('review', $rvCount) }} • Verified Purchases Only</div>
        <div style="margin-top:22px">
          @foreach ([5, 4, 3, 2, 1] as $star)
            @php $n = $reviews->where('rating', $star)->count(); @endphp
            <div class="o-bar"><span>{{ $star }} <span style="color:#f5a623">★</span></span><i><b style="width:{{ $rvCount ? round($n / $rvCount * 100) : 0 }}%"></b></i><span style="color:#6b7280;text-align:right">{{ $n }}</span></div>
          @endforeach
        </div>
        @if(!empty($canReview))
          <button type="button" class="o-btn o-btn--solid o-btn--block" id="oReviewOpen">Submit your review</button>
          <a class="o-rv__link" href="{{ route('store.account.orders') }}">Manage your submissions</a>
        @endif
       </div>

      <div>
        <div class="o-rv__chips" id="oRvChips">
          <button type="button" class="is-on" data-star="all">All</button>
          @foreach ([5, 4, 3, 2, 1] as $star)<button type="button" data-star="{{ $star }}">{{ $star }} {{ $star === 1 ? 'star' : 'stars' }}</button>@endforeach
        </div>
        <div class="o-rv__list" id="oRvList">
          @foreach ($reviews as $r)
            <div class="o-rv__item" data-star="{{ $r->rating }}">
              <div class="o-stars" style="font-size:14px">{{ str_repeat('★', $r->rating) }}{{ str_repeat('☆', 5 - $r->rating) }}</div>
              <b>{{ $r->user?->name ?? 'Customer' }}</b> <span style="font-size:12px;color:#047857;">✓ Verified Purchase</span><small>{{ $r->created_at?->format('d M Y') }}</small>
              @if($r->title)<b style="display:block;margin-top:4px;">{{ $r->title }}</b>@endif
              <p>{{ $r->comment }}</p>
            </div>
          @endforeach
          <div class="o-rv__empty" id="oRvEmpty" @if ($rvCount) hidden @endif>No reviews found for this filter.</div>
        </div>
      </div>
    </div>
  </section>
</div>

<dialog class="o-dialog" id="oReviewDialog">
  <form id="oReviewForm" method="POST" action="{{ route('store.review.store', $product->id) }}">
    @csrf
    <h3>Write a review</h3>
    <label for="rvRating">Rating</label>
    <select id="rvRating" name="rating" required><option value="5">5</option><option value="4">4</option><option value="3">3</option><option value="2">2</option><option value="1">1</option></select>
    <label for="rvTitle">Title (optional)</label><input id="rvTitle" name="title" type="text" maxlength="100" />
    <label for="rvText">Your review</label><textarea id="rvText" name="comment" rows="4" required minlength="5" maxlength="1000"></textarea>
    <div class="o-dialog__row">
      <button type="button" class="o-btn" id="oReviewCancel">Cancel</button>
      <button type="submit" class="o-btn o-btn--solid" style="flex:1">Submit</button>
    </div>
  </form>
</dialog>
@endsection

@push('scripts')
<script>
  // Variant selection: the selected colour always follows the image being viewed.
  (function () {
    var variantBox = document.getElementById('oVariants');
    var variants = variantBox ? variantBox.querySelectorAll('label[data-variant-id]') : [];
    var main = document.getElementById('main-photo');
    var thumbs = document.querySelectorAll('#oThumbs button');
    var qtyInput = document.querySelector('input[name="qty"]');
    var colorName = document.getElementById('oColorName');
    var variantError = document.getElementById('oVariantError');
    var productForm = document.querySelector('.o-info form');
    var wa = document.getElementById('wa-order');

    function getSelectedVariant() {
      return variantBox ? variantBox.querySelector('input[name="variant_id"]:checked') : null;
    }

    function askForColour() {
      if (variantError) {
        variantError.hidden = false;
        variantError.textContent = 'Please select a colour before adding this product to your cart.';
      }
      if (variantBox) {
        variantBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }

    function clearColourError() {
      if (variantError) variantError.hidden = true;
    }

    function clearVariantSelection() {
      variants.forEach(function (label) {
        label.classList.remove('is-active');
        var radio = label.querySelector('input[type="radio"]');
        if (radio) radio.checked = false;
      });

      if (colorName) colorName.textContent = 'Select colour';
      if (qtyInput) qtyInput.removeAttribute('max');
    }

    function selectVariant(label) {
      if (!label || label.classList.contains('is-disabled')) return;

      variants.forEach(function (item) {
        item.classList.remove('is-active');
        var radio = item.querySelector('input[type="radio"]');
        if (radio) radio.checked = false;
      });

      label.classList.add('is-active');
      var radio = label.querySelector('input[type="radio"]');
      if (radio) radio.checked = true;

      if (colorName) colorName.textContent = label.dataset.variantName;
      clearColourError();

      var img = label.dataset.variantImage;
      var stock = parseInt(label.dataset.variantStock || '0', 10);

      if (qtyInput) {
        qtyInput.max = stock;
        if (parseInt(qtyInput.value || '1', 10) > stock) {
          qtyInput.value = stock;
        }
      }

      if (img && main) {
        main.src = img;
        thumbs.forEach(function (thumb) {
          thumb.classList.toggle('is-active', thumb.dataset.photo === img);
        });
      }
    }

    // Clicking a colour option selects that colour and its image.
    variants.forEach(function (label) {
      label.addEventListener('click', function () {
        selectVariant(label);
      });
    });

    // A variant thumbnail selects its matching colour.
    // A main-product or general gallery image clears any previous colour.
    thumbs.forEach(function (thumb) {
      thumb.addEventListener('click', function () {
        if (main) main.src = thumb.dataset.photo;
        thumbs.forEach(function (item) {
          item.classList.toggle('is-active', item === thumb);
        });

        var variantId = thumb.dataset.variantId;
        var matchingVariant = null;

        if (variantId && variantBox) {
          matchingVariant = Array.prototype.find.call(variants, function (label) {
            return String(label.dataset.variantId) === String(variantId);
          });
        }

        if (matchingVariant) {
          selectVariant(matchingVariant);
        } else {
          clearVariantSelection();
        }
      });
    });

    // Clicking the large image follows the image currently displayed:
    // select its matching variant, or clear the colour for a non-variant image.
    if (main && variants.length) {
      main.addEventListener('click', function () {
        var currentImage = main.getAttribute('src');
        var matchingVariant = Array.prototype.find.call(variants, function (label) {
          return label.dataset.variantImage && label.dataset.variantImage === currentImage;
        });

        if (matchingVariant) {
          selectVariant(matchingVariant);
        } else {
          clearVariantSelection();
          askForColour();
        }
      });
    }

    // Add to cart and Buy now both require an explicit colour selection.
    if (productForm && variants.length) {
      productForm.addEventListener('submit', function (event) {
        if (!getSelectedVariant()) {
          event.preventDefault();
          askForColour();
        }
      });
    }

    // WhatsApp enquiry also requires a colour when variants are available.
    if (wa) {
      wa.addEventListener('click', function (event) {
        var picked = getSelectedVariant();

        if (variants.length && !picked) {
          event.preventDefault();
          askForColour();
          return;
        }

        var label = picked ? picked.closest('label') : null;
        wa.href = wa.dataset.base + (
          label ? encodeURIComponent(' Colour: ' + label.dataset.variantName + '.') : ''
        );
      });
    }
  })();

  // share: clean product link + name, price and discount
  document.getElementById('oShare').addEventListener('click', function () {
    var data = {
      title: @json($product->name),
      text:  @json($product->name . ' — ₹' . number_format($product->final_price, 0) . ($product->on_sale ? ' (' . $product->discount_percent . '% OFF)' : '')),
      url:   @json(url()->current())
    };
    if (navigator.share) { navigator.share(data).catch(function () {}); return; }

    // desktop fallback: copy the clean link
    var done = function () { oToast('Link copied'); };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(data.url).then(done);
    } else {
      var t = document.createElement('textarea');
      t.value = data.url; document.body.appendChild(t); t.select();
      try { document.execCommand('copy'); done(); } catch (e) {}
      document.body.removeChild(t);
    }
  });

  // review filter chips
  var chips = document.querySelectorAll('#oRvChips button'), items = document.querySelectorAll('.o-rv__item'), empty = document.getElementById('oRvEmpty');
  chips.forEach(function (c) {
    c.addEventListener('click', function () {
      chips.forEach(function (x) { x.classList.remove('is-on'); }); c.classList.add('is-on');
      var shown = 0;
      items.forEach(function (it) { var ok = c.dataset.star === 'all' || it.dataset.star === c.dataset.star; it.hidden = !ok; if (ok) shown++; });
      empty.hidden = shown > 0;
    });
  });

  // review dialog — real backend POST
  var dlg = document.getElementById('oReviewDialog');
  var oReviewOpenBtn = document.getElementById('oReviewOpen');
  if (oReviewOpenBtn) { oReviewOpenBtn.addEventListener('click', function () { dlg.showModal(); }); }
  document.getElementById('oReviewCancel').addEventListener('click', function () { dlg.close(); });
</script>
@endpush