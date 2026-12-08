@extends('layouts.account')

@section('page_title', 'Order ' . $order->order_number)
@section('page_subtitle', 'Placed on ' . $order->created_at->format('d M Y, h:i A'))

@section('account_content')

<p style="margin:-8px 0 18px">
  <a href="{{ route('store.account.orders') }}" class="a-link">← Back to orders</a>
</p>

<div class="acct-two">
  <div class="acct-card">
    <h2>Order Information</h2>
    <div class="info-list">
      <p><span>Order Number</span> <strong>{{ $order->order_number }}</strong></p>
      <p><span>Date</span> <span>{{ $order->created_at->format('d M Y, h:i A') }}</span></p>
      <p><span>Status</span> <span class="badge badge-{{ strtolower($order->status) }}">{{ $order->status }}</span></p>
      <p><span>Payment Method</span> <span>{{ strtoupper($order->payment_method) }}</span></p>
      <p><span>Payment Status</span> <span class="badge badge-{{ strtolower($order->payment_status) }}">{{ $order->payment_status }}</span></p>
    </div>
  </div>

  <div class="acct-card">
    <h2>Delivery Address</h2>
    <div class="info-list">
      <p class="block"><strong>{{ $order->name }}</strong></p>
      <p class="block">{{ $order->phone }}</p>
      <p class="block">{{ $order->email }}</p>
      <p class="block muted">
        {{ $order->address }}, {{ $order->post_name ? $order->post_name . ', ' : '' }}{{ $order->city }}, {{ $order->state }} - {{ $order->pincode }}
      </p>
      @if($order->notes)
        <p class="block"><span class="muted">Notes:</span> {{ $order->notes }}</p>
      @endif
    </div>
  </div>
</div>

<div class="acct-card">
  <h2>Ordered Products</h2>

  @foreach($order->items as $item)
    <div class="line-item" style="display:flex;gap:12px;align-items:flex-start">
      @if($item->display_image)
        <div style="width:64px;height:64px;flex-shrink:0;display:flex;align-items:center;justify-content:center;border:1px solid #eee;border-radius:8px;background:#fff;padding:4px">
          <img src="{{ $item->display_image }}" alt="" style="max-width:100%;max-height:100%;object-fit:contain">
        </div>
      @endif
      <div style="flex:1">
        <strong>{{ $item->display_name }}</strong>
        @if($item->variant_label)
          <span style="display:inline-block;margin-top:4px;padding:2px 10px;border:1px solid #d1d5db;border-radius:999px;font-size:13px;font-weight:600">Colour: {{ $item->variant_label }}</span>
        @endif
        <span class="muted" style="display:block">SKU: {{ $item->sku }} · Qty: {{ $item->qty }} × {{ \App\Models\Product::rupees($item->price) }}</span>
      </div>
      <strong>{{ \App\Models\Product::rupees($item->line_total) }}</strong>
    </div>
  @endforeach

  <div class="totals">
    <div><span>Subtotal</span><span>{{ \App\Models\Product::rupees($order->subtotal) }}</span></div>
    @if ($order->shipping > 0)
      <div><span>Shipping</span><span>{{ \App\Models\Product::rupees($order->shipping) }}</span></div>
    @endif
    @if ($order->discount > 0)
      <div><span>Online payment discount</span><span>− {{ \App\Models\Product::rupees($order->discount) }}</span></div>
    @endif
    <div class="grand"><span>Total</span><span>{{ \App\Models\Product::rupees($order->total) }}</span></div>
  </div>
</div>

@endsection