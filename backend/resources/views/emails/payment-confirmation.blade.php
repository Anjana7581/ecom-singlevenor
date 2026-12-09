@extends('emails.layout')

@section('content')
    <h2>Payment Successful!</h2>

    <p>Hello {{ $order->name }},</p>

    <p>We have successfully received your payment.</p>

    <p><strong>Order Number:</strong> {{ $order->order_number }}</p>
    <p><strong>Payment ID:</strong> {{ $order->razorpay_payment_id }}</p>
    <p><strong>Amount Paid:</strong> ₹{{ number_format((float) $order->total, 2) }}</p>
    <p><strong>Payment Status:</strong> Paid</p>

    <p>Thank you for shopping with {{ $setting->site_name }}.</p>
@endsection