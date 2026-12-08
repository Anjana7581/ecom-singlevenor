@extends('layouts.store')

@section('title', 'Order placed — ' . config('store.name'))

@section('content')
    @php
        $waItems = $order->items->map(fn ($i) => $i->qty . ' x ' . $i->display_name . ($i->variant_label ? ' (' . $i->variant_label . ')' : ''))->implode(', ');
        $waText = 'Hi, I placed order ' . $order->order_number . ' (total ₹' . number_format($order->total, 2) . '). Name: ' . $order->name . '. Items: ' . $waItems . '.';
    @endphp

    <section class="section">
      <div class="container" style="max-width: 720px">
        <div style="text-align:center; margin-bottom: var(--s7)">
          <div style="width:64px; height:64px; margin:0 auto var(--s4); border-radius:999px; background:#ECFDF5; color:#047857; display:flex; align-items:center; justify-content:center; font-size:30px">✓</div>
          <h1 style="font-size: var(--text-3xl); margin-bottom: var(--s2)">Thank you, {{ $order->name }}!</h1>
          <p style="color: var(--fg-soft)">Your order <strong>{{ $order->order_number }}</strong> has been placed. @if ($order->payment_method === 'razorpay') Your online payment is confirmed. @else We will call or WhatsApp you on {{ $order->phone }} to confirm it. @endif</p>
        </div>

        <div class="contact-form">
          <h2 style="font-size: var(--text-xl); margin-bottom: var(--s4)">Order details</h2>

          @foreach ($order->items as $item)
            <div class="cart-line" style="align-items:flex-start; gap:12px">
              <span style="display:flex; gap:10px; align-items:flex-start; min-width:0">
                @if ($item->display_image)
                  <img src="{{ $item->display_image }}" alt="" style="width:48px; height:48px; flex:none; object-fit:cover; border-radius:8px; border:1px solid #e5e7eb" />
                @endif
                <span style="min-width:0">
                  {{ $item->display_name }}
                  @if ($item->variant_label)<small style="display:block; color:var(--ink); font-weight:600">Colour: {{ $item->variant_label }}</small>@endif
                  <small style="display:block; color:var(--fg-mute)">{{ $item->qty }} × {{ \App\Models\Product::rupees($item->price) }}</small>
                </span>
              </span>
              <span style="font-weight:600; color:var(--ink)">{{ \App\Models\Product::rupees($item->line_total) }}</span>
            </div>
          @endforeach

          <div class="cart-line"><span>Subtotal</span><span>{{ \App\Models\Product::rupees($order->subtotal) }}</span></div>
          @if ($order->shipping > 0)
            <div class="cart-line"><span>Shipping</span><span>{{ \App\Models\Product::rupees($order->shipping) }}</span></div>
          @endif
          @if ($order->discount > 0)
            <div class="cart-line" style="color:var(--emerald); font-weight:600"><span>Online payment discount</span><span>− {{ \App\Models\Product::rupees($order->discount) }}</span></div>
          @endif
          <div class="cart-line"><span>Payment method</span><span>{{ $order->payment_method === 'razorpay' ? 'Razorpay (Online)' : 'Cash on Delivery' }}</span></div>
          <div class="cart-line"><span>Payment status</span><span>{{ $order->payment_status === 'paid' ? 'Paid' : 'Pay on delivery' }}</span></div>
          <div class="cart-line is-total"><span>{{ $order->payment_status === 'paid' ? 'Order total' : 'Total to pay on delivery' }}</span><span>{{ \App\Models\Product::rupees($order->total) }}</span></div>

          <div style="margin-top: var(--s5); font-size:14px; color:var(--fg-soft); line-height:1.7">
            <strong style="color:var(--ink)">Delivery address</strong><br>
            {{ $order->address }}<br>@if ($order->post_name)Post: {{ $order->post_name }}<br>@endif{{ $order->city }}, {{ $order->state }} - {{ $order->pincode }}
          </div>
        </div>

        <div style="margin-top: var(--s5); display:flex; gap:12px; flex-wrap:wrap; justify-content:center">
          <a href="https://wa.me/{{ config('store.whatsapp') }}?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener" class="btn btn--indigo">💬 Send order details on WhatsApp</a>
          <a href="{{ route('store.shop') }}" class="btn btn--ghost">Continue shopping</a>
        </div>
      </div>
    </section>
@endsection