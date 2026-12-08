@extends('layouts.app')

@section('content')
@php
    $setting = null;

    try {
        $setting = \App\Models\Setting::current();
    } catch (\Throwable $e) {}

    $siteName = $setting->site_name ?? 'Your Store';
    $sitePhone = $setting->phone ?? '+91 90000 00000';
    $siteEmail = $setting->email ?? 'hello@example.com';
    $siteAddress = $setting->address ?? $setting->location ?? 'Shop address line, City, Kerala, India';
    $gstin = $setting->gstin ?? '32XXXXXXXXX1Z5';
    $pan = $setting->pan ?? 'AAAXXXXXX1X';

    $subtotal = $order->subtotal ?? $order->items->sum('line_total');
    $shipping = $order->shipping ?? 0;
    $discount = $order->discount ?? 0;
    $total = $order->total ?? ($subtotal + $shipping - $discount);

    $invoiceNo = config('store.order_prefix', 'ORD') . $order->created_at->format('Ymd')
        . str_pad($order->id, 4, '0', STR_PAD_LEFT);

    $invoiceDate = $order->created_at->format('d-m-Y');
@endphp

<style>
    .invoice {
        max-width: 850px;
        margin: 20px auto;
        padding: 32px;
        background: #fff;
        color: #111;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 12px;
        line-height: 1.5;
    }

    .invoice-header {
        display: flex;
        justify-content: space-between;
        gap: 20px;
        padding-bottom: 18px;
        border-bottom: 2px solid #111;
    }

    .invoice-title {
        font-size: 23px;
        font-weight: 700;
        margin: 0 0 5px;
    }

    .invoice-number {
        font-size: 12px;
        line-height: 1.8;
        text-align: right;
    }

    .seller-name {
        font-size: 17px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .company-details {
        font-size: 11px;
        color: #444;
        line-height: 1.7;
    }

    .address-section {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 30px;
        padding: 20px 0;
        border-bottom: 1px solid #ccc;
    }

    .section-title {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .6px;
        margin-bottom: 8px;
    }

    .address-text {
        font-size: 12px;
        line-height: 1.7;
    }

    .invoice-meta {
        display: flex;
        justify-content: space-between;
        gap: 15px;
        padding: 12px 0;
        border-bottom: 1px solid #ccc;
    }

    .meta-label {
        display: block;
        font-size: 10px;
        color: #555;
        margin-bottom: 3px;
    }

    .meta-value {
        font-size: 12px;
        font-weight: 600;
    }

    .invoice-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 18px;
        font-size: 11px;
    }

    .invoice-table th {
        padding: 10px 6px;
        text-align: left;
        font-size: 10px;
        text-transform: uppercase;
        border-top: 1px solid #111;
        border-bottom: 1px solid #111;
        font-weight: 700;
    }

    .invoice-table td {
        padding: 10px 6px;
        border-bottom: 1px solid #ddd;
        vertical-align: top;
    }

    .invoice-table .center {
        text-align: center;
    }

    .invoice-table .right {
        text-align: right;
    }

    .totals {
        width: 280px;
        margin: 15px 0 0 auto;
        font-size: 12px;
    }

    .total-row {
        display: flex;
        justify-content: space-between;
        padding: 6px 0;
    }

    .grand-total {
        border-top: 2px solid #111;
        border-bottom: 2px solid #111;
        padding: 10px 0;
        font-size: 16px;
        font-weight: 700;
    }

    .invoice-footer {
        margin-top: 28px;
        padding-top: 14px;
        border-top: 1px solid #ccc;
        font-size: 11px;
        line-height: 1.7;
    }

    .signature-section {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-top: 35px;
    }

    .signature {
        width: 180px;
        text-align: center;
        padding-top: 35px;
        border-bottom: 1px solid #111;
    }

    .thank-you {
        text-align: center;
        border-top: 1px solid #ddd;
        margin-top: 25px;
        padding-top: 12px;
        font-size: 11px;
        color: #555;
    }

    @media (max-width: 640px) {
        .invoice {
            padding: 15px;
            overflow-x: auto;
        }

        .invoice-header {
            flex-wrap: wrap;
        }

        .invoice-number {
            text-align: left;
        }

        .invoice-table {
            min-width: 650px;
        }

        .address-section {
            gap: 15px;
        }
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 12mm;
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
            top: 0;
            left: 0;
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

        .invoice-table {
            page-break-inside: auto;
        }

        .invoice-table tr {
            page-break-inside: avoid;
        }

        .invoice-header,
        .address-section,
        .invoice-meta,
        .totals,
        .signature-section {
            page-break-inside: avoid;
        }

        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
</style>

<x-common.page-breadcrumb :pageTitle="'Tax Invoice ' . $order->order_number" />

{{-- ACTIONS --}}
<div class="no-print mb-4 flex flex-wrap gap-2">

    <a href="{{ route('admin.orders.show', $order->id) }}"
       class="px-4 py-2 border border-gray-300 text-sm">
        ← Back
    </a>

    <a href="{{ route('admin.orders.label', $order->id) }}"
       class="px-4 py-2 border border-gray-300 text-sm">
        Shipping Label
    </a>

    <button onclick="window.print()"
            class="px-4 py-2 bg-black text-white text-sm">
        Print / Save PDF
    </button>

</div>

{{-- INVOICE --}}
<div id="print-area" class="invoice">

    {{-- HEADER --}}
    <div class="invoice-header">

        <div>
            <h1 class="invoice-title">TAX INVOICE</h1>

            <div class="seller-name">{{ $siteName }}</div>

            <div class="company-details">
                {{ $siteAddress }}<br>
                Phone: {{ $sitePhone }}<br>
                Email: {{ $siteEmail }}
            </div>
        </div>

        <div class="invoice-number">
            <strong>Invoice No:</strong> {{ $invoiceNo }}<br>
            <strong>Invoice Date:</strong> {{ $invoiceDate }}<br>
            <strong>Order ID:</strong> {{ $order->order_number }}<br>
            <strong>GSTIN:</strong> {{ $gstin }}<br>
            <strong>PAN:</strong> {{ $pan }}
        </div>

    </div>

    {{-- ADDRESSES --}}
    <div class="address-section">

        <div>
            <div class="section-title">Sold By</div>

            <div class="address-text">
                <strong>{{ $siteName }}</strong><br>
                {{ $siteAddress }}<br>
                Phone: {{ $sitePhone }}<br>
                GSTIN: {{ $gstin }}
            </div>
        </div>

        <div>
            <div class="section-title">Bill To / Ship To</div>

            <div class="address-text">
                <strong>{{ $order->name }}</strong><br>
                {{ $order->address }}<br>
                @if($order->post_name)Post: {{ $order->post_name }}<br>@endif
                {{ $order->city }}, {{ $order->state }}<br>
                PIN: {{ $order->pincode }}<br>
                Phone: {{ $order->phone }}
            </div>
        </div>

    </div>

    {{-- ORDER INFORMATION --}}
    <div class="invoice-meta">

        <div>
            <span class="meta-label">Order Date</span>
            <span class="meta-value">
                {{ $order->created_at->format('d-m-Y, h:i A') }}
            </span>
        </div>

        <div>
            <span class="meta-label">Payment Method</span>
            <span class="meta-value">
                {{ strtoupper($order->payment_method ?? 'N/A') }}
            </span>
        </div>

        <div>
            <span class="meta-label">Order Status</span>
            <span class="meta-value">
                {{ ucfirst($order->status ?? 'Processing') }}
            </span>
        </div>

    </div>

    {{-- PRODUCTS TABLE --}}
    <table class="invoice-table">

        <thead>
            <tr>
                <th style="width: 5%">#</th>
                <th style="width: 25%">Product</th>
                <th style="width: 14%">HSN / Tax</th>
                <th class="center" style="width: 7%">Qty</th>
                <th class="right" style="width: 11%">Gross</th>
                <th class="right" style="width: 10%">Discount</th>
                <th class="right" style="width: 10%">Taxable</th>
                <th class="right" style="width: 8%">CGST</th>
                <th class="right" style="width: 8%">SGST</th>
                <th class="right" style="width: 12%">Total</th>
            </tr>
        </thead>

        <tbody>

            @foreach($order->items as $index => $item)
                @php
                    // Retains the existing 18% inclusive-tax calculation.
                    $taxable = round($item->line_total / 1.18, 2);
                    $tax = round($item->line_total - $taxable, 2);
                    $cgst = round($tax / 2, 2);
                    $sgst = round($tax - $cgst, 2);
                @endphp

                <tr>
                    <td>{{ $index + 1 }}</td>

                    <td>
                        <strong>{{ $item->display_name }}</strong>
                        @if($item->sku)
                            <div style="font-size:10px;color:#555;">{{ $item->sku }}</div>
                        @endif
                        @if($item->variant_label)
                            <div style="font-size:11px;font-weight:600;">Colour: {{ $item->variant_label }}</div>
                        @endif
                    </td>

                    <td>HSN: -<br>18%</td>

                    <td class="center">{{ $item->qty }}</td>

                    <td class="right">
                        {{ number_format($item->line_total, 2) }}
                    </td>

                    <td class="right">0.00</td>

                    <td class="right">
                        {{ number_format($taxable, 2) }}
                    </td>

                    <td class="right">
                        {{ number_format($cgst, 2) }}
                    </td>

                    <td class="right">
                        {{ number_format($sgst, 2) }}
                    </td>

                    <td class="right">
                        <strong>{{ number_format($item->line_total, 2) }}</strong>
                    </td>
                </tr>

            @endforeach

            @if($shipping > 0)
                <tr>
                    <td></td>
                    <td><strong>Shipping Charges</strong></td>
                    <td>-</td>
                    <td class="center">1</td>
                    <td class="right">{{ number_format($shipping, 2) }}</td>
                    <td class="right">0.00</td>
                    <td class="right">{{ number_format($shipping, 2) }}</td>
                    <td class="right">0.00</td>
                    <td class="right">0.00</td>
                    <td class="right">{{ number_format($shipping, 2) }}</td>
                </tr>
            @endif

        </tbody>

    </table>

    {{-- TOTALS --}}
    <div class="totals">

        <div class="total-row">
            <span>Total Items</span>
            <strong>{{ $order->items->sum('qty') }}</strong>
        </div>

        <div class="total-row">
            <span>Subtotal</span>
            <span>₹{{ number_format($subtotal, 2) }}</span>
        </div>

        @if($shipping > 0)
            <div class="total-row">
                <span>Shipping</span>
                <span>₹{{ number_format($shipping, 2) }}</span>
            </div>
        @endif

        @if($discount > 0)
            <div class="total-row">
                <span>Online Payment Discount</span>
                <span>- ₹{{ number_format($discount, 2) }}</span>
            </div>
        @endif

        <div class="total-row grand-total">
            <span>Grand Total</span>
            <span>₹{{ number_format($total, 2) }}</span>
        </div>

        <div class="total-row">
            <span>Payment</span>
            <strong>
                {{ $order->payment_method === 'cod' ? 'COD' : 'PREPAID' }}
            </strong>
        </div>

    </div>

    {{-- FOOTER --}}
    <div class="invoice-footer">

        <strong>Seller Registered Address</strong><br>
        {{ $siteName }}, {{ $siteAddress }}<br>
        GSTIN: {{ $gstin }} | PAN: {{ $pan }}

        <br><br>

        <strong>Declaration</strong><br>
        The goods sold are intended for end user consumption and not for resale.

        <div class="signature-section">

            <div>
                <strong>Terms:</strong><br>
                E. & O.E.<br>
                All amounts are in Indian Rupees (INR).
            </div>

            <div>
                <div class="signature"></div>

                <div style="text-align:center; margin-top:6px;">
                    <strong>{{ $siteName }}</strong><br>
                    Authorized Signature
                </div>
            </div>

        </div>

    </div>

    {{-- THANK YOU --}}
    <div class="thank-you">
        Thank you for shopping with {{ $siteName }}<br>
        {{ $sitePhone }} | {{ $siteEmail }}
    </div>

</div>

@endsection