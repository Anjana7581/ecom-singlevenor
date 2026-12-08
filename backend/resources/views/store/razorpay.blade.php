@extends('layouts.store')

@section('title', 'Complete Payment — ' . config('store.name'))

@section('content')
<section class="page-head">
  <div class="container">
    <div class="crumbs"><a href="{{ route('store.home') }}">Home</a> <span class="sep">›</span> <a href="{{ route('store.checkout') }}">Checkout</a> <span class="sep">›</span> <span>Payment</span></div>
    <h1>Complete your payment</h1>
    <p>Order {{ $order->order_number }} · Pay securely using Razorpay.</p>
  </div>
</section>
<section class="section">
  <div class="container" style="max-width:620px">
    <div class="cart-summary" style="padding:28px">
      <p style="margin:0 0 8px;color:var(--fg-soft)">Amount payable</p>
      <h2 style="font-size:34px;margin:0 0 20px">{{ \App\Models\Product::rupees($order->total) }}</h2>
      <p id="payment-message" role="status" style="color:var(--fg-soft);margin-bottom:18px">Your order is created. Click below to open the secure Razorpay payment window.</p>
      <button type="button" id="pay-now" class="btn btn--indigo btn--block">Pay {{ \App\Models\Product::rupees($order->total) }} securely</button>
      <a href="{{ route('store.checkout') }}" style="display:block;text-align:center;margin-top:14px;font-size:14px;color:var(--fg-mute)">Return to checkout</a>
      <small style="display:block;margin-top:20px;color:var(--fg-mute);text-align:center">Do not refresh or close this page while payment is being verified.</small>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(() => {
  const button = document.getElementById('pay-now');
  const message = document.getElementById('payment-message');
  const options = {
    key: @json($razorpayKey),
    amount: {{ (int) round(((float) $order->total) * 100) }},
    currency: 'INR',
    name: @json(config('store.name')),
    description: @json('Order ' . $order->order_number),
    order_id: @json($order->razorpay_order_id),
    prefill: { name: @json($order->name), email: @json($order->email), contact: @json($order->phone) },
    theme: { color: '#0068E8' },
    handler: async function (response) {
      button.disabled = true;
      message.textContent = 'Verifying your payment securely…';
      try {
        const result = await fetch(@json(route('store.checkout.razorpay.verify')), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
          body: JSON.stringify(response)
        });
        const data = await result.json();
        if (!result.ok) throw new Error(data.message || 'Payment verification could not be completed.');
        window.location.href = data.redirect;
      } catch (error) {
        message.textContent = error.message + ' Please do not pay again until you check with the store.';
        button.disabled = false;
      }
    },
    modal: { ondismiss: function () { message.textContent = 'Payment window closed. You can try again using the button below.'; } }
  };
  button.addEventListener('click', () => {
    const checkout = new Razorpay(options);
    checkout.on('payment.failed', function (response) {
      message.textContent = response.error.description || 'Payment failed. Please try again.';
    });
    checkout.open();
  });
})();
</script>
@endpush
