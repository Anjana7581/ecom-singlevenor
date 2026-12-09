@extends('emails.layout')

@section('content')
    <h2>Your Order Has Been Updated</h2>

    <p>Hello {{ $order->name }},</p>

    <p>Your order status has changed.</p>

    <p><strong>Order Number:</strong> {{ $order->order_number }}</p>
    <p><strong>Previous Status:</strong> {{ $oldStatus }}</p>
    <p><strong>Current Status:</strong> {{ ucfirst($order->status) }}</p>

    <p>Thank you for choosing {{ $setting->site_name }}.</p>
@endsection