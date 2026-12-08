@extends('layouts.store')

@section('title', 'Your cart — ' . config('store.name'))

@section('content')
    <style>
        /* CART — MOBILE ONLY */
        @media (max-width: 768px) {
            .cart-layout {
                display: block !important;
            }

            .cart-list {
                display: flex;
                flex-direction: column;
                gap: 14px;
            }

            /* Row: pic left, info right — no overlap */
            .cart-row {
                display: grid !important;
                grid-template-columns: 76px 1fr !important;
                grid-template-areas:
                    "pic info"
                    "pic qty"
                    "pic subtotal";
                column-gap: 12px;
                row-gap: 8px;
                align-items: start;
                position: relative;
                padding: 14px 36px 14px 14px !important;
                box-sizing: border-box;
            }

            .cart-row .pic {
                grid-area: pic;
                width: 76px !important;
                height: 76px !important;
                min-width: 76px !important;
                flex: none !important;
                overflow: hidden;
                border-radius: 10px;
            }

            .cart-row .pic img {
                width: 100% !important;
                height: 100% !important;
                object-fit: cover;
                display: block;
            }

            .cart-row .info {
                grid-area: info;
                min-width: 0 !important;
                width: 100%;
            }

            .cart-row .info .name {
                display: block;
                font-size: 15px;
                line-height: 1.35;
                word-break: break-word;
                overflow-wrap: anywhere;
                white-space: normal !important;
            }

            .cart-row .info .variant {
                font-size: 13px;
                line-height: 1.4;
                word-break: break-word;
                overflow-wrap: anywhere;
                white-space: normal !important;
                margin-top: 4px;
            }

            .cart-row .qty {
                grid-area: qty;
                justify-self: start;
                display: inline-flex;
                align-items: center;
            }

            .cart-row .qty button {
                width: 34px;
                height: 34px;
                min-width: 34px;
            }

            .cart-row .qty input {
                width: 38px;
                height: 34px;
                text-align: center;
                padding: 0;
            }

            .cart-row .subtotal {
                grid-area: subtotal;
                justify-self: start;
                font-size: 15px;
                white-space: nowrap;
            }

            .cart-row .remove {
                position: absolute !important;
                top: 10px;
                right: 10px;
                left: auto !important;
                bottom: auto !important;
                width: 28px;
                height: 28px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            /* Buttons: full width, no clash */
            .cart-layout form > div[style*="display: flex"] {
                flex-direction: column !important;
            }

            .cart-layout form > div[style*="display: flex"] .btn {
                width: 100%;
                text-align: center;
                justify-content: center;
            }

            /* Summary: no cut by WhatsApp button */
            .cart-summary {
                width: 100% !important;
                max-width: 100% !important;
                box-sizing: border-box;
                margin-top: 20px;
                padding: 18px 16px !important;
                overflow: hidden;
            }

            .cart-summary .cart-line {
                display: flex;
                justify-content: space-between;
                gap: 12px;
                flex-wrap: nowrap;
            }

            .cart-summary .cart-line span:first-child {
                min-width: 0;
            }

            .cart-summary .cart-line span:last-child {
                white-space: nowrap;
                flex: none;
            }

            .cart-summary .btn--block {
                width: 100%;
            }
        }

        @media (max-width: 380px) {
            .cart-row {
                grid-template-columns: 64px 1fr !important;
                padding: 12px 34px 12px 12px !important;
            }

            .cart-row .pic {
                width: 64px !important;
                height: 64px !important;
                min-width: 64px !important;
            }
        }
    </style>

    <section class="page-head">
      <div class="container">
        <div class="crumbs"><a href="{{ route('store.home') }}">Home</a> <span class="sep">›</span> <span>Shopping cart</span></div>
        <h1>Your cart</h1>
        <p>{{ $items->sum('qty') }} {{ \Illuminate\Support\Str::plural('item', $items->sum('qty')) }}</p>
      </div>
    </section>

    <section class="section">
      <div class="container">
        @if ($items->isEmpty())
          <div style="text-align:center; padding: var(--s8) 0">
            <p style="color: var(--fg-mute); margin-bottom: var(--s5)">Your cart is empty.</p>
            <a href="{{ route('store.shop') }}" class="btn btn--indigo">Start shopping →</a>
          </div>
        @else
          <div class="cart-layout">

            <div>
              <form method="POST" action="{{ route('store.cart.update') }}">
                @csrf
                @method('PATCH')

                <div class="cart-list">
                  @foreach ($items as $item)
                    @php $product = $item->product; @endphp
                    <article class="cart-row">
                      <div class="pic"><img src="{{ $item->image ?? asset('storefront/img/placeholder.svg') }}" alt="{{ $item->color ? $product->name . ' - ' . $item->color : $product->name }}" /></div>
                      <div class="info">
                        <input type="hidden" name="items[{{ $loop->index }}][key]" value="{{ $item->key }}" />
                        <a href="{{ route('store.product', $product->slug) }}" class="name">{{ $product->name }}</a>
                        @if ($item->color)
                          <div class="variant" style="display:inline-block;margin-top:4px;padding:2px 10px;border:1px solid #d1d5db;border-radius:999px;font-weight:600;font-size:13px;color:#111">Colour: {{ $item->color }}</div>
                        @endif
                        <div class="variant">{{ \App\Models\Product::rupees($item->unit_price) }} / {{ $product->unit_label }}</div>
                        @if ($item->adjusted)
                          <div style="margin-top:4px;font-size:12px;font-weight:600;color:#b45309">Only {{ $item->max }} available{{ $item->color ? ' in ' . $item->color : '' }} — quantity adjusted.</div>
                        @endif
                      </div>
                      <div class="qty">
                        <button type="button" data-act="-" aria-label="Decrease">−</button>
                        <input type="text" name="items[{{ $loop->index }}][qty]" value="{{ $item->qty }}" inputmode="numeric" aria-label="Quantity" />
                        <button type="button" data-act="+" aria-label="Increase">+</button>
                      </div>
                      <span class="subtotal">{{ \App\Models\Product::rupees($item->line_total) }}</span>
                      <button type="submit" form="remove-{{ $loop->index }}" class="remove" aria-label="Remove">✕</button>
                    </article>
                  @endforeach
                </div>

                <div style="margin-top: var(--s5); display: flex; gap: var(--s3); flex-wrap: wrap">
                  <a href="{{ route('store.shop') }}" class="btn btn--ghost">← Continue shopping</a>
                  <button type="submit" class="btn btn--ghost">Update cart</button>
                </div>
              </form>

              @foreach ($items as $item)
                <form id="remove-{{ $loop->index }}" method="POST" action="{{ route('store.cart.remove') }}">
                  @csrf
                  @method('DELETE')
                  <input type="hidden" name="key" value="{{ $item->key }}" />
                </form>
              @endforeach
            </div>

            <aside class="cart-summary">
              <h3>Order summary</h3>

              <div class="cart-line"><span>Subtotal · {{ $items->sum('qty') }} items</span><span style="font-family:var(--ff-display); font-weight:600; color:var(--ink)">{{ \App\Models\Product::rupees($subtotal) }}</span></div>
              @if ($shipping > 0)
                <div class="cart-line">
                  <span>Shipping</span>
                  <span style="font-family:var(--ff-display); font-weight:600; color:var(--ink)">{{ \App\Models\Product::rupees($shipping) }}</span>
                </div>
              @endif
              @php $onlineSave = app(\App\Services\CartService::class)->onlineDiscount((float) $subtotal); @endphp
              @if ($onlineSave > 0)
                <p style="font-size:13px; color:var(--emerald); font-weight:600; margin-top:8px">💳 Pay online at checkout and save {{ \App\Models\Product::rupees($onlineSave) }} ({{ rtrim(rtrim(number_format(config('store.online_discount_percent'), 2), '0'), '.') }}% OFF)</p>
              @endif
              <div class="cart-line is-total"><span>Total</span><span>{{ \App\Models\Product::rupees($total) }}</span></div>

              <a href="{{ route('store.checkout') }}" class="btn btn--indigo btn--block">Proceed to checkout →</a>
            </aside>

          </div>
        @endif
      </div>
    </section>
@endsection