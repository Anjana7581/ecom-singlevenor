@extends('layouts.app')

@section('content')
@php
    $setting = null;
    try {
        $setting = \App\Models\Setting::current();
    } catch (\Throwable $e) {}

    $siteName = $setting->site_name ?? 'Your Store';
    $sitePhone = $setting->phone ?? '+91 90000 00000';
    $siteAddress = $setting->address ?? $setting->location ?? 'Shop address line, City, Kerala, India';

    $total = $order->total ?? (($order->subtotal ?? $order->items->sum('line_total')) + ($order->shipping ?? 0));

    $barcodeUrl = 'https://bwipjs-api.metafloor.com/?bcid=code128&text='
        . urlencode($order->order_number)
        . '&scale=3&height=18&includetext=false&backgroundcolor=FFFFFF';
@endphp

<style>
    .shipping-label {
        width: 100%;
        max-width: 480px;
        margin: 20px auto;
        padding: 20px;
        background: #fff;
        color: #000;
        border: 1px solid #d1d5db;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 12px;
        line-height: 1.4;
    }

    .label-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-bottom: 10px;
        border-bottom: 2px solid #000;
    }

    .label-header strong {
        font-size: 15px;
        font-weight: 700;
    }

    .payment-type {
        font-size: 11px;
        font-weight: 700;
        border: 1px solid #000;
        padding: 3px 8px;
    }

    .label-section {
        padding: 12px 0;
        border-bottom: 1px solid #999;
    }

    .section-heading {
        font-size: 10px;
        font-weight: 700;
        letter-spacing: .7px;
        margin-bottom: 6px;
        text-transform: uppercase;
    }

    .customer-name {
        font-size: 17px;
        font-weight: 700;
        margin: 0 0 5px;
    }

    .customer-address {
        font-size: 13px;
        line-height: 1.5;
        margin: 0;
    }

    .customer-phone {
        font-size: 13px;
        font-weight: 700;
        margin: 5px 0 0;
    }

    .from-details {
        font-size: 12px;
        line-height: 1.6;
    }

    .details-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
    }

    .detail-item {
        padding: 9px 8px 9px 0;
        border-bottom: 1px solid #ddd;
    }

    .detail-label {
        display: block;
        font-size: 9px;
        font-weight: 700;
        color: #555;
        letter-spacing: .5px;
        margin-bottom: 3px;
    }

    .detail-value {
        font-size: 12px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .collection {
        padding: 12px 0;
        border-bottom: 2px solid #000;
    }

    .collection-title {
        font-size: 10px;
        font-weight: 700;
        margin: 0 0 4px;
    }

    .collection-amount {
        font-size: 22px;
        font-weight: 800;
        margin: 0;
    }

    .barcode-section {
        text-align: center;
        padding: 14px 0 0;
    }

    .barcode-section img {
        display: block;
        width: 85%;
        height: 55px;
        object-fit: fill;
        margin: 0 auto;
    }

    .barcode-number {
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 2px;
        margin: 5px 0 0;
    }

    .remarks {
        overflow-wrap: anywhere;
    }

    @media print {
        @page {
            size: A5 portrait;
            margin: 8mm;
        }

        html, body {
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }

        body * {
            visibility: hidden !important;
        }

        #print-area,
        #print-area * {
            visibility: visible !important;
        }

        #print-area {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            max-width: none;
            margin: 0;
            padding: 0;
            border: none;
            box-shadow: none;
            box-sizing: border-box;
        }

        .no-print {
            display: none !important;
        }

        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
</style>

<x-common.page-breadcrumb :pageTitle="'Shipping Label ' . $order->order_number" />

<div class="no-print mb-4 flex gap-2">
    <a href="{{ route('admin.orders.show', $order->id) }}"
       class="px-4 py-2 border rounded text-sm">
        ← Back
    </a>

    <button onclick="window.print()"
            class="px-4 py-2 bg-black text-white rounded text-sm">
        Print Label
    </button>
</div>

<div id="print-area" class="shipping-label">

    {{-- HEADER --}}
    <div class="label-header">
        <strong>{{ strtoupper($siteName) }}</strong>
        <span class="payment-type">
            {{ $order->payment_method === 'cod' ? 'COD' : 'PREPAID' }}
        </span>
    </div>

    {{-- DELIVERY ADDRESS --}}
    <div class="label-section">
        <div class="section-heading">Deliver To</div>

        <p class="customer-name">{{ $order->name }}</p>

        <p class="customer-address">
            {{ $order->address }},
            @if($order->post_name)Post: {{ $order->post_name }},@endif
            {{ $order->city }},
            {{ $order->state }} - {{ $order->pincode }}
        </p>

        <p class="customer-phone">
            Phone: {{ $order->phone }}
        </p>
    </div>

    {{-- SELLER ADDRESS --}}
    <div class="label-section">
        <div class="section-heading">Return Address</div>

        <div class="from-details">
            <strong>{{ $siteName }}</strong><br>
            {{ $siteAddress }}<br>
            Phone: {{ $sitePhone }}
        </div>
    </div>

    {{-- ORDER DETAILS --}}
    <div class="details-grid">

        <div class="detail-item">
            <span class="detail-label">ORDER ID</span>
            <span class="detail-value">{{ $order->order_number }}</span>
        </div>

        <div class="detail-item">
            <span class="detail-label">ORDER DATE</span>
            <span class="detail-value">{{ $order->created_at->format('d-m-Y') }}</span>
        </div>

        <!-- <div class="detail-item">
            <span class="detail-label">WEIGHT</span>
            <span class="detail-value">________ KG</span>
        </div> -->

        <!-- <div class="detail-item">
            <span class="detail-label">DIMENSIONS</span>
            <span class="detail-value">____ x ____ x ____ cm</span>
        </div> -->

        <div class="detail-item">
            <span class="detail-label">ITEMS</span>
            <span class="detail-value">{{ $order->items->sum('qty') }}</span>
        </div>

        <div class="detail-item">
            <span class="detail-label">PAYMENT</span>
            <span class="detail-value">
                {{ $order->payment_method === 'cod' ? 'Cash on Delivery' : 'Prepaid' }}
            </span>
        </div>

    </div>

    {{-- COLLECTION --}}
    <div class="collection">
        <p class="collection-title">
            {{ $order->payment_method === 'cod' ? 'AMOUNT TO COLLECT' : 'PAYMENT STATUS' }}
        </p>

        <p class="collection-amount">
            {{ $order->payment_method === 'cod'
                ? '₹' . number_format($total, 2)
                : 'PAID - ₹' . number_format($total, 2) }}
        </p>
    </div>

    {{-- REMARKS --}}
    @if($order->notes || $order->items->isNotEmpty())
        <div class="label-section remarks">
            <div class="section-heading">Package Contents / Remarks</div>

            @foreach($order->items as $item)
                <div style="margin-bottom:3px">
                    <strong>{{ $item->qty }} ×</strong> {{ $item->display_name }}@if($item->variant_label) — <strong>{{ $item->variant_label }}</strong>@endif
                </div>
            @endforeach

            @if($order->notes)
                <br>{{ $order->notes }}
            @endif
        </div>
    @endif

    {{-- BARCODE --}}
    <div class="barcode-section">
        <img src="{{ $barcodeUrl }}" alt="Order Barcode">

        <p class="barcode-number">
            {{ $order->order_number }}
        </p>
    </div>

</div>
@endsection