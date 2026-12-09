@extends('emails.layout')

@section('content')
    <h2>Welcome, {{ $user->name }}!</h2>

    <p>Thank you for joining {{ $setting->site_name }}.</p>

    <p>Your account has been created successfully. We're happy to have you with us!</p>

    <p style="margin-top:25px;">
        <a href="{{ $siteUrl }}"
           style="background:#18181b;color:#fff;padding:13px 22px;text-decoration:none;border-radius:5px;">
            Start Shopping
        </a>
    </p>
@endsection