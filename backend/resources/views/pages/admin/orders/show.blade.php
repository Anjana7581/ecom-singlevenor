@extends('layouts.app')

@section('content')
    @php
        $th = 'px-5 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400';
        $td = 'px-5 py-3 text-start text-sm text-gray-600 dark:text-gray-300';
        $label = 'py-2 pe-4 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 align-top w-28';
        $value = 'py-2 text-sm text-gray-800 dark:text-white/90';
        $waText = 'Hi ' . $order->name . ', this is ' . config('store.name') . ' regarding your order ' . $order->order_number . '.';
    @endphp

    <x-common.page-breadcrumb :pageTitle="'Order ' . $order->order_number" />
    <x-admin.flash />

    <div class="grid gap-6 lg:grid-cols-3">

        {{-- Items --}}
        <div class="rounded-xl border border-gray-200 bg-white dark:border-white/5 dark:bg-white/3 lg:col-span-2">
            <div class="flex items-center justify-between px-5 py-4">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Items</h3>
                <x-admin.order-status :status="$order->status" />
            </div>
            {{-- PACKING SUMMARY: exactly what to put in the parcel --}}
            <div style="margin:0 20px 16px;padding:12px 14px;border:1px dashed #fcd34d;background:#fffbeb;border-radius:10px">
                <div style="font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#92400e;margin-bottom:6px">📦 Pack this order — {{ $order->items->sum('qty') }} unit(s)</div>
                @foreach ($order->items as $item)
                    <div style="font-size:14px;color:#111827">
                        <strong>{{ $item->qty }} ×</strong> {{ $item->display_name }}@if ($item->variant_label) — <strong>{{ $item->variant_label }}</strong>@endif
                    </div>
                @endforeach
            </div>
            <div class="max-w-full overflow-x-auto border-t border-gray-100 dark:border-white/5">
                <table class="min-w-full">
                    <thead class="border-b border-gray-100 dark:border-white/5">
                        <tr>
                            <th class="{{ $th }}">Product</th>
                            <th class="{{ $th }}">Price</th>
                            <th class="{{ $th }}">Qty</th>
                            <th class="{{ $th }}">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="{{ $td }}">
                                    <div style="display:flex;gap:12px;align-items:flex-start">
                                        @if ($item->display_image)
                                            <img src="{{ $item->display_image }}" alt="" style="width:56px;height:56px;flex:none;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;background:#fff">
                                        @endif
                                        <div style="min-width:0">
                                            <span class="font-medium text-gray-800 dark:text-white/90">{{ $item->display_name }}</span>
                                            @if ($item->variant_label)
                                                {{-- THE VARIANT TO PACK --}}
                                                <span style="display:inline-block;margin-top:4px;padding:2px 10px;border-radius:999px;background:#fef3c7;color:#92400e;border:1px solid #fcd34d;font-size:12px;font-weight:700">Colour: {{ $item->variant_label }}</span>
                                            @endif
                                            <span class="block text-xs">SKU: {{ $item->sku ?: '-' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="{{ $td }}">₹{{ number_format($item->price, 2) }}</td>
                                <td class="{{ $td }}">{{ $item->qty }} {{ $item->unit }}</td>
                                <td class="{{ $td }}">₹{{ number_format($item->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="space-y-2 border-t border-gray-100 px-5 py-4 text-sm dark:border-white/5">
                <div class="flex justify-between text-gray-500 dark:text-gray-400"><span>Subtotal</span><span>₹{{ number_format($order->subtotal, 2) }}</span></div>
                @if ($order->shipping > 0)
                    <div class="flex justify-between text-gray-500 dark:text-gray-400"><span>Shipping</span><span>₹{{ number_format($order->shipping, 2) }}</span></div>
                @endif
                @if ($order->discount > 0)
                    <div class="flex justify-between text-gray-500 dark:text-gray-400"><span>Online payment discount</span><span>− ₹{{ number_format($order->discount, 2) }}</span></div>
                @endif
                <div class="flex justify-between text-base font-semibold text-gray-800 dark:text-white/90"><span>Order total</span><span>₹{{ number_format($order->total, 2) }}</span></div>
            </div>
        </div>

        {{-- Customer + status --}}
        <div class="space-y-6">
            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-white/5 dark:bg-white/3">
                <h3 class="mb-3 text-base font-semibold text-gray-800 dark:text-white/90">Customer</h3>
                <table class="w-full">
                    <tbody>
                        <tr><td class="{{ $label }}">Name</td><td class="{{ $value }}">{{ $order->name }}</td></tr>
                        <tr><td class="{{ $label }}">Phone</td><td class="{{ $value }}">{{ $order->phone }}</td></tr>
                        <tr><td class="{{ $label }}">Email</td><td class="{{ $value }}">{{ $order->email ?: '-' }}</td></tr>
                        <tr><td class="{{ $label }}">Address</td><td class="{{ $value }}">{{ $order->address }}<br>@if ($order->post_name)Post office: {{ $order->post_name }}<br>@endif{{ $order->city }}, {{ $order->state }} - {{ $order->pincode }}</td></tr>
                        <tr><td class="{{ $label }}">Payment</td><td class="{{ $value }}">{{ strtoupper($order->payment_method) }}</td></tr>
                        <tr><td class="{{ $label }}">Payment status</td><td class="{{ $value }}">{{ ucfirst($order->payment_status ?? 'pending') }}</td></tr>
                        <tr><td class="{{ $label }}">Razorpay payment</td><td class="{{ $value }}">{{ $order->razorpay_payment_id ?: '-' }}</td></tr>
                        <tr><td class="{{ $label }}">Notes</td><td class="{{ $value }}">{{ $order->notes ?: '-' }}</td></tr>
                        <tr><td class="{{ $label }}">Placed</td><td class="{{ $value }}">{{ $order->created_at?->format('d M Y, h:i A') }}</td></tr>
                    </tbody>
                </table>

                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="https://wa.me/{{ $order->whatsapp_phone }}?text={{ rawurlencode($waText) }}" target="_blank"
                        class="rounded-lg bg-green-500 px-4 py-2 text-sm font-medium text-white hover:bg-green-600">WhatsApp</a>
                    <a href="tel:{{ preg_replace('/\s+/', '', $order->phone) }}"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">Call</a>
                </div>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('admin.orders.label', $order->id) }}"
                style="background:#111827 !important; color:#ffffff !important; border:1px solid #111827; display:inline-flex; align-items:center; gap:6px; padding:10px 16px; border-radius:8px; font-size:14px; font-weight:600; text-decoration:none;">
                📦 Shipping Label
                </a>
                <a href="{{ route('admin.orders.invoice', $order->id) }}"
                style="background:#465fff !important; color:#ffffff !important; border:1px solid #465fff; display:inline-flex; align-items:center; gap:6px; padding:10px 16px; border-radius:8px; font-size:14px; font-weight:600; text-decoration:none;">
                🧾 Tax Invoice
                </a>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-white/5 dark:bg-white/3">
                <h3 class="mb-3 text-base font-semibold text-gray-800 dark:text-white/90">Update status</h3>

                @if ($order->status === 'cancelled')
                    <p class="text-sm text-gray-500">This order is cancelled and cannot be changed.</p>
                @else
                    <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <x-admin.select name="status" label="Status" placeholder="" :options="\App\Models\Order::STATUSES" :value="$order->status" />
                        <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Save status</button>
                        <p class="text-xs text-gray-400">Cancelling a COD or paid order restores stock. Pending online payments have not deducted stock.</p>
                    </form>
                @endif
            </div>

            <a href="{{ route('admin.orders.index') }}" class="inline-block text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400">← Back to orders</a>
        </div>
    </div>
@endsection