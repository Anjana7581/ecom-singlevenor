@extends('layouts.store')

@section('title', 'Checkout — ' . config('store.name'))

@section('content')
    @php
        $err = 'color:#B91C1C; font-size:13px';
        $savedAddresses = $savedAddresses ?? collect();
        $defaultAddress = $defaultAddress ?? $savedAddresses->firstWhere('is_default', true) ?? $savedAddresses->first();
        $isGuest = !auth()->check();
        $onlinePercent = $onlinePercent ?? (float) config('store.online_discount_percent');
        $pctLabel = rtrim(rtrim(number_format($onlinePercent, 2), '0'), '.');
        $onlineChosen = old('payment_method') === '【entity-razorpay¦canonical_name=Razorpay】';
        $discountNow = $onlineChosen ? round($subtotal * $onlinePercent / 100, 2) : 0;
        $hasSaved = auth()->check() && $savedAddresses->isNotEmpty();
        $savedJson = $hasSaved ? $savedAddresses->map(function ($a) {
            return [
                'id' => $a->id, 'name' => $a->name, 'phone' => $a->phone,
                'address' => $a->address, 'post_name' => $a->post_name,
                'city' => $a->city, 'state' => $a->state, 'pincode' => $a->pincode,
            ];
        })->keyBy('id')->toJson() : '{}';
    @endphp

    <style>
      /* Safety: never let checkout content push page wider than screen */
      .cart-layout, .contact-form, .cart-summary { min-width: 0; }
      .contact-form input, .contact-form select, .contact-form textarea { max-width: 100%; }

      /* --- Payment method fix (all screens) --- */
      .payment-box {
        padding: 16px;
        border: 1px solid var(--rule-strong);
        border-radius: 12px;
        display: flex !important;
        flex-direction: column !important;
        gap: 14px !important;
        text-align: left !important;
        align-items: stretch !important;
      }
      .payment-box > strong { text-align: left; display: block; }
      .pay-opt {
        display: flex !important;
        align-items: flex-start !important;
        justify-content: flex-start !important;
        gap: 10px !important;
        cursor: pointer;
        text-align: left !important;
        width: 100%;
        margin: 0 !important;
      }
      .pay-opt input[type="radio"] {
        flex: none !important;
        width: 18px !important;
        height: 18px !important;
        margin: 2px 0 0 0 !important;
        accent-color: #2563eb;
      }
      .pay-opt > span {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        text-align: left !important;
        white-space: normal !important;
      }
      .pay-opt strong {
        display: block;
        text-align: left !important;
        text-transform: none !important;
        letter-spacing: normal !important;
        line-height: 1.35;
        font-size: 15px;
      }
      .pay-opt small {
        display: block;
        text-align: left !important;
        text-transform: none !important;
        letter-spacing: normal !important;
        line-height: 1.45;
        margin-top: 3px;
        white-space: normal !important;
      }
      .pay-badge {
        display: inline-block;
        margin: 6px 0 0 0;
        padding: 2px 8px;
        border-radius: 999px;
        background: #ecfdf5;
        color: #047857;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
      }

      @media (max-width: 900px) {
        .section { padding-left: 14px; padding-right: 14px; }
        .section > .container { width: 100%; max-width: 100%; padding-left: 0; padding-right: 0; }

        /* Stack form + summary */
        .cart-layout { display: flex !important; flex-direction: column !important; gap: 20px !important; width: 100% !important; }
        .contact-form, .cart-summary { width: 100% !important; max-width: 100% !important; flex: none !important; margin: 0 !important; }

        /* Page head */
        .page-head { padding: 18px 14px 10px !important; }
        .page-head h1 { font-size: 26px !important; line-height: 1.2; }
        .page-head p { font-size: 14px !important; }

        .contact-form { padding: 18px 14px !important; }
        .contact-form h2 { font-size: 21px !important; }

        /* 2-col rows -> 1 col */
        .field-row { display: flex !important; flex-direction: column !important; gap: 0 !important; }
        .field-row .field { width: 100% !important; }

        .field { min-width: 0; }
        .field input, .field select, .field textarea {
          width: 100% !important;
          box-sizing: border-box !important;
          font-size: 16px !important; /* stops iOS auto-zoom */
        }
        /* Long saved-address text must not widen the page */
        #saved_address_id { white-space: normal; text-overflow: ellipsis; }

        /* Summary: product rows wrap */
        .cart-summary { padding: 18px 14px !important; }
        .cart-summary .cart-line { flex-wrap: wrap; gap: 8px; }
        .cart-summary .cart-line > span:first-child { min-width: 0; flex: 1 1 160px; }
        .cart-summary .cart-line > span:last-child { flex-shrink: 0; white-space: nowrap; }

        .btn--block { width: 100% !important; padding: 13px 12px !important; font-size: 15px !important; white-space: normal; text-align: center; }

        .payment-box { padding: 14px 12px !important; gap: 16px !important; }
        .pay-opt { gap: 12px !important; }
      }

      @media (max-width: 480px) {
        .section { padding-left: 10px; padding-right: 10px; }
        .contact-form, .cart-summary { padding: 16px 12px !important; border-radius: 12px !important; }
        .page-head h1 { font-size: 23px !important; }
        .crumbs { font-size: 13px; white-space: normal; }
      }

      /* WhatsApp float: don't cover inputs / bottom nav on mobile */
      @media (max-width: 900px) {
        .whatsapp-float, a[href*="wa.me"], a[href*="whatsapp"] {
          bottom: 88px !important; /* above bottom nav */
          right: 12px !important;
        }
      }
    </style>

    <section class="page-head">
      <div class="container">
        <div class="crumbs"><a href="{{ route('store.home') }}">Home</a> <span class="sep">›</span> <a href="{{ route('store.cart') }}">Cart</a> <span class="sep">›</span> <span>Checkout</span></div>
        <h1>Checkout</h1>
        <p>Enter your delivery details and choose your preferred payment method.</p>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <form method="POST" action="{{ route('store.checkout.place') }}" class="cart-layout">
          @csrf

          <div class="contact-form">
            <h2 style="font-size: var(--text-xl); margin-bottom: var(--s5)">Delivery details</h2>

            @if($hasSaved)
              <div class="field">
                <label for="saved_address_id">Choose saved address</label>
                <select id="saved_address_id" name="saved_address_id">
                  <option value="">— Use new / edited address below —</option>
                  @foreach($savedAddresses as $addr)
                    <option value="{{ $addr->id }}" @selected($defaultAddress && $defaultAddress->id === $addr->id)>
                      {{ $addr->label }} — {{ $addr->name }}, {{ $addr->post_name }}, {{ $addr->city }} - {{ $addr->pincode }} @if($addr->is_default)(Default)@endif
                    </option>
                  @endforeach
                </select>
                <small style="color:var(--fg-mute)">Selecting one fills the form below. You can still edit it — editing here does not change your saved address.</small>
              </div>
            @endif

            <div class="field-row">
              <div class="field">
                <label for="name">Full name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $defaultAddress?->name ?? auth()->user()?->name) }}" required />
                @error('name')<small style="{{ $err }}">{{ $message }}</small>@enderror
              </div>
              <div class="field">
                <label for="phone">Phone / WhatsApp</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $defaultAddress?->phone) }}" placeholder="10 digit mobile number" required />
                @error('phone')<small style="{{ $err }}">{{ $message }}</small>@enderror
              </div>
            </div>

            <div class="field">
              <label for="email">Email (optional)</label>
              <input id="email" name="email" type="email" value="{{ old('email', auth()->user()?->email) }}" />
              @error('email')<small style="{{ $err }}">{{ $message }}</small>@enderror
            </div>

            <div class="field">
              <label for="address">Full address</label>
              <textarea id="address" name="address" style="min-height:90px" placeholder="House / building, street, landmark" required>{{ old('address', $defaultAddress?->address) }}</textarea>
              @error('address')<small style="{{ $err }}">{{ $message }}</small>@enderror
            </div>

            <div class="field">
              <label for="post_name">Post Name (Post Office)</label>
              <input id="post_name" name="post_name" type="text" value="{{ old('post_name', $defaultAddress?->post_name) }}" placeholder="e.g. Thenhippalam" required />
              @error('post_name')<small style="{{ $err }}">{{ $message }}</small>@enderror
            </div>

            <div class="field-row">
              <div class="field">
                <label for="city">City / town</label>
                <input id="city" name="city" type="text" value="{{ old('city', $defaultAddress?->city) }}" required />
                @error('city')<small style="{{ $err }}">{{ $message }}</small>@enderror
              </div>
              <div class="field">
                <label for="pincode">Pincode</label>
                <input id="pincode" name="pincode" type="text" inputmode="numeric" maxlength="6" value="{{ old('pincode', $defaultAddress?->pincode) }}" required />
                @error('pincode')<small style="{{ $err }}">{{ $message }}</small>@enderror
              </div>
            </div>

            <div class="field">
              <label for="state">State</label>
              <input id="state" name="state" type="text" value="{{ old('state', $defaultAddress?->state ?? 'Kerala') }}" required />
              @error('state')<small style="{{ $err }}">{{ $message }}</small>@enderror
            </div>

            @if(auth()->check() && !$hasSaved)
              <label style="display:flex;gap:8px;align-items:center;cursor:pointer;font-size:14px;margin-bottom:16px">
                <input type="checkbox" name="save_address" value="1" checked>
                Save this address to my account
              </label>
            @endif

            <div class="field">
              <label for="notes">Order notes (optional)</label>
              <textarea id="notes" name="notes" style="min-height:70px" placeholder="Anything we should know? e.g. preferred colour">{{ old('notes') }}</textarea>
              @error('notes')<small style="{{ $err }}">{{ $message }}</small>@enderror
            </div>

            <div class="field payment-box">
              <strong style="font-size:16px">Choose payment method</strong>

              <label class="pay-opt">
                <input type="radio" name="payment_method" value="cod" {{ old('payment_method', 'cod') === 'cod' ? 'checked' : '' }} required />
                <span>
                  <strong>Cash on Delivery</strong>
                  <small style="color:var(--fg-soft)">Pay when your order is delivered.</small>
                </span>
              </label>

              <label class="pay-opt">
                <input type="radio" name="payment_method" value="razorpay" {{ old('payment_method') === 'razorpay' ? 'checked' : '' }} required />
                <span>
                  <strong>Pay Online with Razorpay</strong>
                  @if ($onlinePercent > 0)
                    <span class="pay-badge">EXTRA {{ $pctLabel }}% OFF</span>
                  @endif
                  <small style="color:var(--fg-soft)">UPI, cards, net banking and supported payment options.</small>
                </span>
              </label>

              @error('payment_method')<small style="{{ $err }}">{{ $message }}</small>@enderror
            </div>
          </div>

          <aside class="cart-summary">
            <h3>Your order</h3>

            @foreach ($items as $item)
              <div class="cart-line" style="align-items:flex-start; gap:12px">
                <span style="display:flex; gap:10px; align-items:flex-start; min-width:0">
                  <img src="{{ $item->image ?? asset('storefront/img/placeholder.svg') }}" alt="" style="width:48px; height:48px; flex:none; object-fit:cover; border-radius:8px; border:1px solid #e5e7eb" />
                  <span style="min-width:0">
                    {{ $item->product->name }}
                    @if ($item->color)<small style="display:block; color:var(--ink); font-weight:600">Colour: {{ $item->color }}</small>@endif
                    <small style="display:block; color:var(--fg-mute)">{{ $item->qty }} × {{ \App\Models\Product::rupees($item->unit_price) }}</small>
                  </span>
                </span>
                <span style="font-weight:600; color:var(--ink)">{{ \App\Models\Product::rupees($item->line_total) }}</span>
              </div>
            @endforeach

            <div class="cart-line"><span>Subtotal</span><span style="font-weight:600; color:var(--ink)">{{ \App\Models\Product::rupees($subtotal) }}</span></div>
            @if ($shipping > 0)
              <div class="cart-line"><span>Shipping</span><span style="font-weight:600; color:var(--ink)">{{ \App\Models\Product::rupees($shipping) }}</span></div>
            @endif
            {{-- online payment discount: shown only when "Pay Online" is selected --}}
            <div class="cart-line" id="discountRow" style="color:var(--emerald); font-weight:600; {{ $discountNow > 0 ? '' : 'display:none' }}">
              <span>Online payment discount ({{ $pctLabel }}%)</span>
              <span id="discountAmt">− {{ \App\Models\Product::rupees($discountNow) }}</span>
            </div>
            <div class="cart-line is-total"><span>Total</span><span id="totalAmt">{{ \App\Models\Product::rupees($subtotal + $shipping - $discountNow) }}</span></div>

            <button type="submit" class="btn btn--indigo btn--block">Continue to payment / Place order →</button>
            <a href="{{ route('store.cart') }}" style="display:block; text-align:center; margin-top:12px; font-size:14px; color:var(--fg-mute)">← Back to cart</a>
          </aside>
        </form>
      </div>
    </section>

    <script>
      // Show / hide the online-payment discount live when the customer changes the payment method.
      // (The server calculates the real amount again when the order is placed.)
      (function () {
        var subtotal = {{ (float) $subtotal }}, shipping = {{ (float) $shipping }}, pct = {{ $onlinePercent }};
        var row = document.getElementById('discountRow');
        var amt = document.getElementById('discountAmt');
        var tot = document.getElementById('totalAmt');
        function rupees(n) {
          var whole = Math.abs(n - Math.round(n)) < 0.005;
          return '₹' + n.toLocaleString('en-IN', { minimumFractionDigits: whole ? 0 : 2, maximumFractionDigits: whole ? 0 : 2 });
        }
        function update() {
          var online = document.querySelector('input[name="payment_method"]:checked');
          var isOnline = online && online.value === 'razorpay';
          var discount = isOnline ? Math.round(subtotal * pct) / 100 : 0;
          if (row) row.style.display = discount > 0 ? '' : 'none';
          if (amt) amt.textContent = '− ' + rupees(discount);
          if (tot) tot.textContent = rupees(subtotal + shipping - discount);
        }
        document.querySelectorAll('input[name="payment_method"]').forEach(function (r) { r.addEventListener('change', update); });
        update();
      })();
    </script>

    @if($hasSaved)
    <script>
      const saved = {!! $savedJson !!};
      document.getElementById('saved_address_id')?.addEventListener('change', function() {
        const a = saved[this.value];
        if (!a) return;
        document.getElementById('name').value = a.name || '';
        document.getElementById('phone').value = a.phone || '';
        document.getElementById('address').value = a.address || '';
        document.getElementById('post_name').value = a.post_name || '';
        document.getElementById('city').value = a.city || '';
        document.getElementById('state').value = a.state || '';
        document.getElementById('pincode').value = a.pincode || '';
      });
    </script>
    @endif
@endsection