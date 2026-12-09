@extends('emails.layout')

@section('content')
    <h2>Thank you for your order!</h2>

    <p>Hello {{ $order->name }},</p>

    <p>Your order has been placed successfully.</p>

    <h3>Order Details</h3>

    <p><strong>Order Number:</strong> {{ $order->order_number }}</p>
    <p><strong>Order Status:</strong> {{ ucfirst($order->status) }}</p>
    <p><strong>Payment Method:</strong> {{ strtoupper($order->payment_method) }}</p>

    <table width="100%" cellpadding="9" cellspacing="0" style="border-collapse:collapse;">
        <tr style="background:#f4f4f5;">
            <th align="left">Product</th>
            <th align="center">Qty</th>
            <th align="right">Total</th>
        </tr>

        @foreach($order->items as $item)
            <tr>
                <td style="border-bottom:1px solid #eee;">
                    {{ $item->name }}
                    @if($item->variant_name)
                        <br><small>{{ $item->variant_name }}</small>
                    @endif
                </td>
                <td align="center" style="border-bottom:1px solid #eee;">
                    {{ $item->qty }}
                </td>
                <td align="right" style="border-bottom:1px solid #eee;">
                    ₹{{ number_format((float) $item->line_total, 2) }}
                </td>
            </tr>
        @endforeach
    </table>

    <h3>Order Total: ₹{{ number_format((float) $order->total, 2) }}</h3>

    <p>We will keep you updated about your order.</p>
@endsection