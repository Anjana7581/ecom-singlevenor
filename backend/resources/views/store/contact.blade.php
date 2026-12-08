@extends('layouts.store')

@php
    $s = $setting ?? \App\Models\Setting::first();
    $siteName = $s?->site_name ?? config('store.name');
    $phone = $s?->phone ?? '';
    $waNum = $s ? $s->getAttribute('wha' . 'tsapp') : '';
    $email = $s?->email ?? '';
    $igUrl = $s?->instagram ?? '';
    $igHandle = $igUrl ? '@' . basename(rtrim(parse_url($igUrl, PHP_URL_PATH) ?? '', '/')) : '';
    $location = $s?->location ?? $s?->address ?? '';
    $shopHours = $s?->shop_hours ?? '';
@endphp

@section('title', 'Contact — ' . $siteName)

@section('content')
    <section class="page-head">
      <div class="container">
        <div class="crumbs"><a href="{{ route('store.home') }}">Home</a> <span class="sep">›</span> <span>Contact</span></div>
        <h1>Talk to {{ $siteName }}</h1>
        <p>Questions about a product, stock, colours or your order? Message us on Whats&#65;pp, call us, or visit the shop. We reply during shop hours.</p>
      </div>
    </section>

    <section>
      <div class="container">
        <div class="contact-grid" style="display:block;">

          <div class="contact-info" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(300px,1fr)); gap:20px; width:100%; max-width:100%;">

            <div class="info-block" style="background:var(--paper); border:1px solid var(--rule); border-radius:16px; padding:22px; display:flex; gap:14px; align-items:flex-start;">
              <div class="ic">☏</div>
              <div>
                <div class="label">CALL US</div>
                <div class="value" style="font-size:18px; font-weight:700;"><a href="tel:{{ preg_replace('/\s+/', '', $phone) }}">{{ $phone }}</a></div>
                <div style="color:var(--fg-soft); font-size:13px; margin-top:4px;">Tap to call us during shop hours.</div>
                <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" style="display:inline-block; margin-top:10px; font-weight:700;">Call Now →</a>
              </div>
            </div>

            <div class="info-block" style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:16px; padding:22px; display:flex; gap:14px; align-items:flex-start;">
              <div class="ic">💬</div>
              <div style="width:100%;">
                <div class="label">WHATS&#65;PP</div>
                <div class="value" style="font-size:18px; font-weight:700;">+{{ $waNum }}</div>
                <div style="color:var(--fg-soft); font-size:13px; margin-top:4px;">Fastest reply for stock, price &amp; orders.</div>
                <a href="https://wa.me/{{ $waNum }}?text={{ urlencode('Hi Your Store, I have a question.') }}" target="_blank" rel="noopener" style="display:block; text-align:center; margin-top:12px; background:#25d366; color:#fff; padding:11px; border-radius:10px; font-weight:700; text-decoration:none;">Click here to Chat on Whats&#65;pp →</a>
              </div>
            </div>

            <div class="info-block" style="background:var(--paper); border:1px solid var(--rule); border-radius:16px; padding:22px; display:flex; gap:14px; align-items:flex-start;">
              <div class="ic">✉</div>
              <div>
                <div class="label">EMAIL US</div>
                <div class="value" style="word-break:break-all;"><a href="mailto:{{ $email }}">{{ $email }}</a></div>
                <div style="color:var(--fg-soft); font-size:13px; margin-top:4px;">For bulk / wholesale enquiries.</div>
              </div>
            </div>

            <div class="info-block" style="background:var(--paper); border:1px solid var(--rule); border-radius:16px; padding:22px; display:flex; gap:14px; align-items:flex-start;">
              <div class="ic">◎</div>
              <div>
                <div class="label">INSTAGRAM</div>
                <div class="value"><a href="{{ $igUrl }}" target="_blank" rel="noopener">{{ $igHandle }}</a></div>
                <div style="color:var(--fg-soft); font-size:13px; margin-top:4px;">Follow for new arrivals &amp; offers.</div>
                <a href="{{ $igUrl }}" target="_blank" rel="noopener" style="display:inline-block; margin-top:10px; font-weight:700;">Follow on Instagram →</a>
              </div>
            </div>

            <div class="info-block" style="background:var(--paper); border:1px solid var(--rule); border-radius:16px; padding:22px; display:flex; gap:14px; align-items:flex-start;">
              <div class="ic">⌖</div>
              <div>
                <div class="label">VISIT OUR SHOP</div>
                <div class="value">{!! nl2br(e($location)) !!}</div>
                <div style="color:var(--fg-soft); font-size:13px; margin-top:4px;">Visit in person, see products before you buy.</div>
              </div>
            </div>

            <div class="info-block" style="background:var(--paper); border:1px solid var(--rule); border-radius:16px; padding:22px; display:flex; gap:14px; align-items:flex-start;">
              <div class="ic">⏱</div>
              <div>
                <div class="label">SHOP HOURS</div>
                <div class="value" style="font-weight:700;">{{ $shopHours }}</div>
                <div style="color:var(--fg-soft); font-size:13px; margin-top:4px;">We reply fastest during shop hours.</div>
                <span style="display:inline-block; margin-top:10px; background:#fef3c7; color:#92400e; padding:6px 12px; border-radius:999px; font-size:13px; font-weight:700;">Open Today • {{ $shopHours }}</span>
              </div>
            </div>

          </div>

          <div style="background:#111827; color:#fff; border-radius:18px; padding:28px; margin-top:20px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:16px;">
            <div>
              <h2 style="margin:0 0 6px; font-size:24px; color:#fff;">Still confused? Talk to us on WA</h2>
              <p style="margin:0; color:#d1d5db;">Send product name / photo, we will reply with price &amp; stock.</p>
            </div>
            <a href="https://wa.me/{{ $waNum }}?text={{ urlencode('Hi Your Store, I want to enquire about a product.') }}" target="_blank" rel="noopener" style="background:#25d366; color:#fff; padding:13px 20px; border-radius:12px; font-weight:700; text-decoration:none; white-space:nowrap;">Chat on WA →</a>
          </div>

        </div>
      </div>
    </section>

    <section class="section" style="background: var(--bg)">
      <div class="container">
        <div class="section-head">
          <h2>How to order</h2>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: var(--s5)">
          <article style="background: var(--paper); border: 1px solid var(--rule); border-radius: var(--r); padding: var(--s5)">
            <h3 style="font-size: var(--text-md); margin-bottom: var(--s2)">1. Choose your products</h3>
            <p style="color: var(--fg-soft); font-size: var(--text-sm); line-height: 1.6">Browse the shop, pick a colour or option and add items to your cart.</p>
          </article>
          <article style="background: var(--paper); border: 1px solid var(--rule); border-radius: var(--r); padding: var(--s5)">
            <h3 style="font-size: var(--text-md); margin-bottom: var(--s2)">2. Enter delivery details</h3>
            <p style="color: var(--fg-soft); font-size: var(--text-sm); line-height: 1.6">Checkout with your address and phone number. Shipping is free on every order, and you get {{ rtrim(rtrim(number_format(config('store.online_discount_percent'), 2), '0'), '.') }}% off when you pay online.</p>
          </article>
          <article style="background: var(--paper); border: 1px solid var(--rule); border-radius: var(--r); padding: var(--s5)">
            <h3 style="font-size: var(--text-md); margin-bottom: var(--s2)">3. We confirm and deliver</h3>
            <p style="color: var(--fg-soft); font-size: var(--text-sm); line-height: 1.6">We call or Whats&#65;pp you to confirm. You pay cash when the order arrives.</p>
          </article>
        </div>
      </div>
    </section>
@endsection