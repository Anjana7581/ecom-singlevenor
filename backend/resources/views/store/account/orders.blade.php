@extends('layouts.account')

@section('page_title', 'My Orders')
@section('page_subtitle', 'Track and review everything you have ordered.')

@section('account_content')

<div class="acct-card">
  @forelse($orders as $order)
    <div class="order-row">
      <div>
        <strong>{{ $order->order_number }}</strong>
        <span class="muted">{{ $order->created_at->format('d M Y, h:i A') }}</span>
        {{-- what was ordered, with the exact colour --}}
        @foreach ($order->items->take(3) as $item)
          <span style="display:flex;gap:8px;align-items:center;margin-top:6px;font-size:13px">
            @if ($item->display_image)
              <img src="{{ $item->display_image }}" alt="" style="width:32px;height:32px;object-fit:cover;border-radius:6px;border:1px solid #eee;flex:none">
            @endif
            <span>{{ $item->qty }} × {{ $item->display_name }}@if ($item->variant_label) <strong>({{ $item->variant_label }})</strong>@endif</span>
          </span>
        @endforeach
        @if ($order->items->count() > 3)
          <span class="muted" style="display:block;margin-top:4px">+ {{ $order->items->count() - 3 }} more item(s)</span>
        @endif
      </div>

      <div>
        <strong>{{ \App\Models\Product::rupees($order->total) }}</strong>
        <span class="muted">Payment:
          <span class="badge badge-{{ strtolower($order->payment_status) }}">{{ $order->payment_status }}</span>
        </span>
      </div>

      <div>
        <span class="badge badge-{{ strtolower($order->status) }}">{{ $order->status }}</span>
      </div>

      <a href="{{ route('store.account.orders.show', $order->order_number) }}" class="a-btn a-btn--ghost a-btn--sm">View Order</a>
    </div>
  @empty
    <div class="empty">
      <p>You haven't placed any orders yet.</p>
      <a href="{{ route('store.shop') }}" class="a-btn">Start Shopping</a>
    </div>
  @endforelse
</div>

@if($orders->hasPages())
  <div class="pager">
    @if($orders->onFirstPage())
      <span class="a-btn a-btn--ghost a-btn--sm" style="opacity:.5">← Previous</span>
    @else
      <a href="{{ $orders->previousPageUrl() }}" class="a-btn a-btn--ghost a-btn--sm">← Previous</a>
    @endif

    <span class="muted">Page {{ $orders->currentPage() }} of {{ $orders->lastPage() }}</span>

    @if($orders->hasMorePages())
      <a href="{{ $orders->nextPageUrl() }}" class="a-btn a-btn--ghost a-btn--sm">Next →</a>
    @else
      <span class="a-btn a-btn--ghost a-btn--sm" style="opacity:.5">Next →</span>
    @endif
  </div>
@endif

@endsection