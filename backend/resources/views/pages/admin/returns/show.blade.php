
@extends('layouts.app')

@section('content')

    @php
        $currentStatus = strtolower(trim((string) $returnRequest->status));

        // Calculate refund from returned quantities and saved unit prices.
        $calculatedRefundAmount = round(
            $returnRequest->items->sum(function ($item) {
                return (int) $item->quantity * (float) $item->unit_price;
            }),
            2
        );

        $statusColors = [
            'pending' => 'background:#fff7ed;color:#c2410c;',
            'approved' => 'background:#eff6ff;color:#1d4ed8;',
            'rejected' => 'background:#fef2f2;color:#b91c1c;',
            'received' => 'background:#ecfeff;color:#0e7490;',
            'completed' => 'background:#f0fdf4;color:#15803d;',
        ];

        $statusLabels = [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'received' => 'Items Received',
            'completed' => 'Completed',
        ];

        $buttonBase = 'display:block;width:100%;padding:13px 16px;border-radius:9px;font-size:14px;font-weight:700;text-align:center;border:0;cursor:pointer;';
    @endphp

    <x-common.page-breadcrumb :pageTitle="'Return Request #' . $returnRequest->id" />
    <x-admin.flash />

    {{-- HEADER --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="mt-1 text-sm text-gray-500">
                Submitted {{ $returnRequest->created_at?->format('d M Y, h:i A') }}
            </p>
        </div>

        <span style="{{ $statusColors[$currentStatus] ?? 'background:#f3f4f6;color:#374151;' }}padding:8px 16px;border-radius:30px;font-size:13px;font-weight:700;">
            {{ $statusLabels[$currentStatus] ?? ucfirst($currentStatus) }}
        </span>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">

        {{-- LEFT COLUMN --}}
        <div class="space-y-6 lg:col-span-2">

            {{-- PRODUCTS --}}
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
                <h3 class="mb-4 text-base font-semibold text-gray-800 dark:text-white">
                    Products requested for return
                </h3>

                <div class="space-y-4">
                    @forelse ($returnRequest->items as $item)
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4 last:border-0 last:pb-0 dark:border-gray-800">
                            <div>
                                <p class="font-medium text-gray-800 dark:text-white">
                                    {{ $item->product_name }}
                                </p>

                                @if ($item->variant_name)
                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ $item->variant_name }}
                                    </p>
                                @endif

                                <p class="mt-1 text-sm text-gray-500">
                                    Quantity: {{ $item->quantity }}
                                    · Unit price: ₹{{ number_format($item->unit_price, 2) }}
                                </p>

                                <p class="mt-1 text-xs {{ $item->restocked_at ? 'text-green-600' : 'text-gray-400' }}">
                                    {{ $item->restocked_at
                                        ? 'Stock restored on ' . $item->restocked_at->format('d M Y, h:i A')
                                        : 'Stock not yet restored' }}
                                </p>
                            </div>

                            <strong class="text-gray-800 dark:text-white">
                                ₹{{ number_format($item->unit_price * $item->quantity, 2) }}
                            </strong>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No return items found.</p>
                    @endforelse
                </div>
            </section>

            {{-- CUSTOMER REASON --}}
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
                <h3 class="mb-3 text-base font-semibold text-gray-800 dark:text-white">
                    Customer's reason
                </h3>

                <p class="text-sm font-medium text-gray-800 dark:text-white">
                    {{ $returnRequest->reason }}
                </p>

                <p class="mt-3 whitespace-pre-line text-sm text-gray-500">
                    {{ $returnRequest->customer_note ?: 'No additional details provided.' }}
                </p>
            </section>

            {{-- CUSTOMER EVIDENCE --}}
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
                <h3 class="mb-4 text-base font-semibold text-gray-800 dark:text-white">
                    Customer photos and videos
                </h3>

                @if ($returnRequest->media->isEmpty())
                    <p class="text-sm text-gray-500">
                        No photos or videos were uploaded.
                    </p>
                @else
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach ($returnRequest->media as $media)
                            <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700">

                                @if ($media->media_type === 'image')
                                    <a
                                        href="{{ route('admin.returns.media', [$returnRequest, $media]) }}"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        <img
                                            src="{{ route('admin.returns.media', [$returnRequest, $media]) }}"
                                            alt="Return evidence"
                                            class="h-64 w-full bg-gray-50 object-contain dark:bg-gray-900"
                                        >
                                    </a>
                                @else
                                    <video controls preload="metadata" class="w-full bg-black">
                                        <source
                                            src="{{ route('admin.returns.media', [$returnRequest, $media]) }}"
                                            type="{{ $media->mime_type }}"
                                        >
                                        Your browser does not support video.
                                    </video>
                                @endif

                                <div class="p-3">
                                    <p class="truncate text-sm font-medium text-gray-800 dark:text-white">
                                        {{ $media->original_name }}
                                    </p>

                                    <p class="text-xs text-gray-500">
                                        {{ number_format($media->file_size / 1024 / 1024, 2) }} MB
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- ADMIN NOTE --}}
            @if ($returnRequest->admin_note)
                <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
                    <h3 class="mb-2 text-base font-semibold text-gray-800 dark:text-white">
                        Admin note
                    </h3>

                    <p class="whitespace-pre-line text-sm text-gray-500">
                        {{ $returnRequest->admin_note }}
                    </p>
                </section>
            @endif

        </div>

        {{-- RIGHT COLUMN --}}
        <div class="space-y-6">

            {{-- ORDER AND CUSTOMER --}}
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">
                <h3 class="mb-3 font-semibold text-gray-800 dark:text-white">
                    Order and customer
                </h3>

                <p class="text-sm text-gray-500">Order number</p>

                <a
                    href="{{ route('admin.orders.show', $returnRequest->order) }}"
                    class="font-semibold text-brand-500"
                >
                    {{ $returnRequest->order?->order_number }}
                </a>

                <div class="mt-4 border-t border-gray-100 pt-4 dark:border-gray-800">
                    <p class="font-medium text-gray-800 dark:text-white">
                        {{ $returnRequest->user?->name ?? $returnRequest->order?->name }}
                    </p>

                    <p class="text-sm text-gray-500">
                        {{ $returnRequest->user?->email }}
                    </p>

                    <p class="mt-2 text-sm text-gray-500">
                        Order status: {{ ucfirst($returnRequest->order?->status ?? '-') }}
                    </p>
                </div>
            </section>

            {{-- RETURN ACTIONS --}}
            <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">

                <h3 class="mb-4 font-semibold text-gray-800 dark:text-white">
                    Return actions
                </h3>

                {{-- PENDING --}}
                @if ($currentStatus === 'pending')

                    <div style="background:#fff7ed;color:#9a3412;padding:12px;border-radius:9px;font-size:13px;margin-bottom:18px;">
                        This return request is waiting for your review.
                    </div>

                    {{-- APPROVE MODAL --}}
                    <x-admin.confirm-modal
                        id="approveReturnModal"
                        title="Approve Return Request?"
                        :message="'Are you sure you want to approve return request #' . $returnRequest->id . '? The customer will be able to proceed with the return.'"
                        :action="route('admin.returns.approve', $returnRequest)"
                        trigger-text="✓  APPROVE RETURN"
                        confirm-text="Confirm Approval"
                        variant="success"
                        style="{{ $buttonBase }}background:#16a34a;color:#ffffff;"
                    >
                        <x-slot:details>
                            <p style="font-size:12px;color:#6b7280;">ORDER NUMBER</p>
                            <p style="font-size:14px;font-weight:700;color:#111827;margin-top:4px;">
                                {{ $returnRequest->order?->order_number }}
                            </p>

                            <p style="font-size:12px;color:#6b7280;margin-top:12px;">RETURN QUANTITY</p>
                            <p style="font-size:14px;font-weight:700;color:#111827;margin-top:4px;">
                                {{ $returnRequest->items->sum('quantity') }} unit(s)
                            </p>
                        </x-slot:details>
                    </x-admin.confirm-modal>

                    <p class="mt-3 text-xs text-gray-400">
                        Approval does not restore stock or automatically issue a refund.
                    </p>

                    <div style="border-top:1px solid #e5e7eb;margin:22px 0;"></div>

                    {{-- REJECT MODAL --}}
                    <x-admin.confirm-modal
                        id="rejectReturnModal"
                        title="Reject Return Request?"
                        message="Please provide a reason for rejecting this customer's return request."
                        :action="route('admin.returns.reject', $returnRequest)"
                        trigger-text="Reject Return"
                        confirm-text="Confirm Rejection"
                        variant="danger"
                        style="{{ $buttonBase }}background:#ffffff;color:#dc2626;border:1px solid #fecaca;"
                    >
                        <x-slot:fields>
                            <label class="block text-sm font-semibold text-gray-700" for="rejectAdminNote">
                                Reason for rejection
                            </label>

                            <textarea
                                id="rejectAdminNote"
                                name="admin_note"
                                required
                                rows="4"
                                class="mt-2 w-full rounded-lg border border-gray-300 bg-white p-3 text-sm text-gray-800"
                                placeholder="Explain why this return is rejected..."
                            ></textarea>
                        </x-slot:fields>
                    </x-admin.confirm-modal>

                {{-- APPROVED --}}
                @elseif ($currentStatus === 'approved')

                    <div style="background:#eff6ff;color:#1d4ed8;padding:12px;border-radius:9px;font-size:13px;">
                        Return approved. Wait until the returned parcel physically arrives.
                    </div>

                    {{-- CONFIRM ITEMS RECEIVED MODAL --}}
                    <x-admin.confirm-modal
                        id="receivedReturnModal"
                        title="Confirm Items Received?"
                        message="Only confirm after the returned products have physically arrived and have been inspected. This action will restore the eligible stock."
                        :action="route('admin.returns.received', $returnRequest)"
                        trigger-text="Confirm Items Received"
                        confirm-text="Yes, Items Received"
                        variant="success"
                        style="{{ $buttonBase }}background:#0891b2;color:#ffffff;margin-top:16px;"
                    >
                        <x-slot:details>
                            <p style="font-size:12px;color:#6b7280;">RETURN REQUEST</p>
                            <p style="font-size:14px;font-weight:700;color:#111827;margin-top:4px;">
                                #{{ $returnRequest->id }}
                            </p>

                            <p style="font-size:12px;color:#6b7280;margin-top:12px;">ITEM QUANTITY</p>
                            <p style="font-size:14px;font-weight:700;color:#111827;margin-top:4px;">
                                {{ $returnRequest->items->sum('quantity') }} unit(s)
                            </p>
                        </x-slot:details>
                    </x-admin.confirm-modal>

                {{-- RECEIVED --}}
                @elseif ($currentStatus === 'received')

                    <div style="background:#ecfeff;color:#0e7490;padding:12px;border-radius:9px;font-size:13px;">
                        Returned products received. Stock restoration has been recorded.
                    </div>

                    <form
                        method="POST"
                        action="{{ route('admin.returns.complete', $returnRequest) }}"
                        class="mt-4 space-y-3"
                    >
                        @csrf

                        {{-- AUTOMATIC REFUND AMOUNT --}}
                        <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 dark:border-blue-900 dark:bg-blue-950/30">
                            <p class="text-sm font-medium text-blue-800 dark:text-blue-300">
                                Automatically calculated refund amount
                            </p>

                            <p class="mt-1 text-2xl font-bold text-blue-900 dark:text-blue-200">
                                ₹{{ number_format($calculatedRefundAmount, 2) }}
                            </p>

                            <p class="mt-1 text-xs text-blue-700 dark:text-blue-400">
                                Calculated using returned quantity × original unit price.
                            </p>
                        </div>

                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Refund method
                        </label>

                        <input
                            type="text"
                            name="refund_method"
                            value="{{ old('refund_method', $returnRequest->refund_method) }}"
                            placeholder="UPI / Bank transfer / Original payment method"
                            class="w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2.5 text-sm dark:border-gray-700 dark:text-white"
                        >

                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Refund status
                        </label>

                        <select
                            name="refund_status"
                            required
                            class="w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2.5 text-sm dark:border-gray-700 dark:text-white"
                        >
                            <option value="pending" @selected(old('refund_status', $returnRequest->refund_status) === 'pending')>Pending</option>
                            <option value="processing" @selected(old('refund_status', $returnRequest->refund_status) === 'processing')>Processing</option>
                            <option value="completed" @selected(old('refund_status', $returnRequest->refund_status) === 'completed')>Completed — refund actually sent</option>
                            <option value="failed" @selected(old('refund_status', $returnRequest->refund_status) === 'failed')>Failed</option>
                        </select>

                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Admin note
                        </label>

                        <textarea
                            name="admin_note"
                            rows="3"
                            class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700 dark:text-white"
                        >{{ old('admin_note', $returnRequest->admin_note) }}</textarea>

                        <button
                            type="submit"
                            style="{{ $buttonBase }}background:#2563eb;color:#ffffff;"
                        >
                            Complete Return
                        </button>
                    </form>

                {{-- COMPLETED --}}
                @elseif ($currentStatus === 'completed')

                    <div style="background:#f0fdf4;color:#15803d;padding:12px;border-radius:9px;font-size:13px;">
                        This return has been completed.
                    </div>

                {{-- REJECTED --}}
                @elseif ($currentStatus === 'rejected')

                    <div style="background:#fef2f2;color:#b91c1c;padding:12px;border-radius:9px;font-size:13px;">
                        This return request was rejected.
                    </div>

                @else

                    <div style="background:#f3f4f6;color:#374151;padding:12px;border-radius:9px;font-size:13px;">
                        Unrecognized return status: {{ $returnRequest->status }}
                    </div>

                @endif

            </section>

            {{-- REFUND TRACKING --}}
            @if (in_array($currentStatus, ['received', 'completed']))

                <section class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/3">

                    <h3 class="mb-3 font-semibold text-gray-800 dark:text-white">
                        Refund information
                    </h3>

                    <p class="text-sm text-gray-500">
                        Refund status:
                        <strong>{{ ucfirst($returnRequest->refund_status) }}</strong>
                    </p>

                    <p class="mt-2 text-sm text-gray-500">
                        Amount:
                        <strong>
                            ₹{{ number_format($calculatedRefundAmount, 2) }}
                        </strong>
                    </p>

                    <p class="mt-2 text-sm text-gray-500">
                        Method: {{ $returnRequest->refund_method ?: 'Not set' }}
                    </p>

                    @if ($currentStatus === 'completed')

                        <form
                            method="POST"
                            action="{{ route('admin.returns.refund', $returnRequest) }}"
                            class="mt-4 space-y-3"
                        >
                            @csrf
                            @method('PATCH')

                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Update refund status
                            </label>

                            <select
                                name="refund_status"
                                class="w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2.5 text-sm dark:border-gray-700 dark:text-white"
                            >
                                @foreach (['pending', 'processing', 'completed', 'failed'] as $status)
                                    <option
                                        value="{{ $status }}"
                                        @selected($returnRequest->refund_status === $status)
                                    >
                                        {{ ucfirst($status) }}
                                    </option>
                                @endforeach
                            </select>

                            <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-white/5">
                                <p class="text-xs text-gray-500">
                                    Calculated refund amount
                                </p>

                                <p class="mt-1 font-semibold text-gray-800 dark:text-white">
                                    ₹{{ number_format($calculatedRefundAmount, 2) }}
                                </p>
                            </div>

                            <input
                                type="text"
                                name="refund_method"
                                value="{{ $returnRequest->refund_method }}"
                                placeholder="Refund method"
                                class="w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2.5 text-sm dark:border-gray-700 dark:text-white"
                            >

                            <textarea
                                name="admin_note"
                                rows="2"
                                placeholder="Admin note"
                                class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm dark:border-gray-700 dark:text-white"
                            >{{ $returnRequest->admin_note }}</textarea>

                            <button
                                type="submit"
                                style="{{ $buttonBase }}background:#ffffff;color:#374151;border:1px solid #d1d5db;"
                            >
                                Update Refund
                            </button>
                        </form>

                    @endif
                </section>

            @endif

            <a
                href="{{ route('admin.returns.index') }}"
                class="inline-block text-sm text-gray-500 hover:text-gray-700"
            >
                ← Back to return requests
            </a>

        </div>
    </div>

@endsection
