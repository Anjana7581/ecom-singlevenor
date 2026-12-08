@extends('layouts.app')

@section('content')
    @php
        $th = 'px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400';
        $td = 'px-5 py-4 text-start text-sm text-gray-500 sm:px-6 dark:text-gray-400';
    @endphp

    <x-common.page-breadcrumb pageTitle="Orders" />
    <x-admin.flash />

    <x-admin.list-card search="Search order no, name or phone...">
        <x-slot:filters>
            <select name="status" onchange="this.form.submit()"
                class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                <option value="">All statuses</option>
                @foreach (\App\Models\Order::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        <table class="min-w-full">
            <thead class="border-b border-gray-100 dark:border-white/5">
                <tr>
                    <th class="{{ $th }}">Order</th>
                    <th class="{{ $th }}">Customer</th>
                    <th class="{{ $th }}">Items</th>
                    <th class="{{ $th }}">Total</th>
                    <th class="{{ $th }}">Status</th>
                    <th class="{{ $th }}">Date</th>
                    <th class="{{ $th }}">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($orders as $order)
                    <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
                        <td class="{{ $td }}"><span class="font-medium text-gray-800 dark:text-white/90">{{ $order->order_number }}</span></td>
                        <td class="{{ $td }}">
                            {{ $order->name }}
                            <span class="block text-xs">{{ $order->phone }}</span>
                        </td>
                        <td class="{{ $td }}">
                            @foreach ($order->items->take(2) as $item)
                                <span class="block text-xs">{{ $item->qty }} × {{ \Illuminate\Support\Str::limit($item->display_name, 28) }}@if ($item->variant_label) <b class="text-gray-800 dark:text-white/90">({{ $item->variant_label }})</b>@endif</span>
                            @endforeach
                            @if ($order->items->count() > 2)
                                <span class="block text-xs">+ {{ $order->items->count() - 2 }} more</span>
                            @endif
                        </td>
                        <td class="{{ $td }}">₹{{ number_format($order->total, 2) }}</td>
                        <td class="{{ $td }}"><x-admin.order-status :status="$order->status" /></td>
                        <td class="{{ $td }}">{{ $order->created_at?->format('d M Y, h:i A') }}</td>
                        <td class="{{ $td }}">
                            <div class="flex items-center gap-2">
                                <x-admin.action-link type="view" :href="route('admin.orders.show', $order)" />
                                @if ($order->status === 'cancelled')
                                    <x-admin.delete-button :action="route('admin.orders.destroy', $order)" />
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-gray-500">No orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $orders->links() }}</div>
@endsection