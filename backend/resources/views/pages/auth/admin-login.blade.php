@extends('layouts.fullscreen-layout')

@section('content')
<style>
    .al-wrap { display:flex; min-height:100vh; width:100%; background:#fff; font-family:inherit; }
    .al-wrap *, .al-wrap *::before, .al-wrap *::after { box-sizing:border-box; }

    /* ---------- Left brand panel (desktop only) ---------- */
    .al-brand {
        display:none; position:relative; overflow:hidden; width:50%;
        flex-direction:column; justify-content:space-between;
        padding:48px; color:#fff;
        background:linear-gradient(135deg,#2a31d8 0%,#3641f5 50%,#1d2299 100%);
    }
    .al-glow { position:absolute; border-radius:50%; background:rgba(255,255,255,.1); filter:blur(60px); pointer-events:none; }
    .al-glow.one { width:380px; height:380px; right:-90px; top:-90px; }
    .al-glow.two { width:320px; height:320px; left:40px; bottom:-120px; }
    .al-brand-top, .al-brand-mid, .al-brand-bottom { position:relative; z-index:1; }
    .al-brand-logo { display:inline-flex; align-items:center; gap:12px; text-decoration:none; color:#fff; }
    .al-brand-logo img { height:56px; width:auto; border-radius:16px; box-shadow:0 8px 20px rgba(0,0,0,.2); }
    .al-brand-logo span { font-size:24px; font-weight:700; letter-spacing:-.01em; }
    .al-brand h2 { margin:0; max-width:380px; font-size:36px; line-height:1.15; font-weight:800; letter-spacing:-.02em; color:#fff; }
    .al-brand p.lead { margin:16px 0 0; max-width:380px; font-size:16px; color:rgba(255,255,255,.8); }
    .al-features { list-style:none; margin:40px 0 0; padding:0; }
    .al-features li { display:flex; align-items:center; gap:12px; margin-bottom:16px; font-size:14px; color:rgba(255,255,255,.92); }
    .al-feat-icon { display:flex; align-items:center; justify-content:center; width:36px; height:36px; border-radius:12px; background:rgba(255,255,255,.15); flex-shrink:0; }
    .al-feat-icon svg { width:20px; height:20px; }
    .al-copy { margin:0; font-size:12px; color:rgba(255,255,255,.6); }

    /* ---------- Right form side ---------- */
    .al-form-side { display:flex; flex-direction:column; justify-content:center; width:100%; padding:40px 24px; }
    .al-box { width:100%; max-width:430px; margin:0 auto; }

    .al-mobile-logo { display:inline-flex; align-items:center; gap:12px; margin-bottom:28px; text-decoration:none; color:#1f2937; }
    .al-mobile-logo img { height:48px; width:auto; border-radius:12px; }
    .al-mobile-logo span { font-size:20px; font-weight:700; }

    .al-badge { display:inline-flex; align-items:center; gap:8px; padding:5px 12px; border-radius:999px; background:#ecf3ff; color:#3641f5; font-size:12px; font-weight:600; }
    .al-badge i { width:6px; height:6px; border-radius:50%; background:#465fff; display:inline-block; }

    .al-title { margin:16px 0 0; font-size:30px; font-weight:700; color:#1f2937; line-height:1.2; }
    .al-sub { margin:8px 0 0; font-size:14px; color:#6b7280; }

    .al-error { display:flex; align-items:flex-start; gap:12px; margin-top:24px; padding:12px 16px; border:1px solid #fecaca; background:#fef2f2; color:#b91c1c; border-radius:12px; font-size:14px; }
    .al-error svg { width:20px; height:20px; flex-shrink:0; margin-top:1px; }

    .al-form { margin-top:28px; }
    .al-field { margin-bottom:20px; }
    .al-label { display:block; margin-bottom:6px; font-size:14px; font-weight:500; color:#374151; }
    .al-input-wrap { position:relative; }
    .al-icon-left { position:absolute; top:0; bottom:0; left:0; width:44px; display:flex; align-items:center; justify-content:center; color:#9ca3af; pointer-events:none; }
    .al-icon-left svg { width:20px; height:20px; }
    .al-input {
        display:block; width:100%; height:48px; padding:0 44px 0 44px;
        border:1px solid #d1d5db; border-radius:12px; background:#fff;
        font-size:14px; color:#1f2937; outline:none; transition:border-color .15s, box-shadow .15s;
    }
    .al-input::placeholder { color:#9ca3af; }
    .al-input:focus { border-color:#9cb9ff; box-shadow:0 0 0 4px rgba(70,95,255,.12); }
    .al-eye {
        position:absolute; top:0; bottom:0; right:0; width:44px;
        display:flex; align-items:center; justify-content:center;
        background:none; border:0; padding:0; color:#9ca3af; cursor:pointer;
    }
    .al-eye:hover { color:#4b5563; }
    .al-eye svg { width:20px; height:20px; }

    .al-remember { display:flex; align-items:center; gap:8px; margin-bottom:20px; font-size:14px; color:#374151; cursor:pointer; }
    .al-remember input { width:16px; height:16px; accent-color:#465fff; margin:0; }

    .al-btn {
        display:flex; align-items:center; justify-content:center; gap:8px; width:100%;
        padding:14px 16px; border:0; border-radius:12px; cursor:pointer;
        background:#465fff; color:#fff; font-size:14px; font-weight:600;
        box-shadow:0 1px 2px rgba(16,24,40,.05); transition:background .15s, transform .1s;
    }
    .al-btn:hover { background:#3641f5; }
    .al-btn:active { transform:scale(.99); }
    .al-btn svg { width:16px; height:16px; }

    .al-back { display:inline-flex; align-items:center; gap:6px; margin-top:32px; font-size:14px; color:#6b7280; text-decoration:none; }
    .al-back:hover { color:#374151; }
    .al-back svg { width:16px; height:16px; }

    /* Desktop: show brand panel, form takes the other half */
    @media (min-width: 992px) {
        .al-brand { display:flex; }
        .al-form-side { width:50%; padding:40px 56px; }
        .al-mobile-logo { display:none; }
    }
    @media (min-width: 576px) and (max-width: 991px) {
        .al-form-side { padding:40px; }
    }
</style>

<div class="al-wrap">

    {{-- Left: brand panel (desktop only) --}}
    <div class="al-brand">
        <span class="al-glow one"></span>
        <span class="al-glow two"></span>

        <div class="al-brand-top">
            <a href="{{ route('store.home') }}" class="al-brand-logo">
                <img src="{{ asset('storefront/img/placeholder.svg') }}" alt="">
                <span>{{ config('store.name') }}</span>
            </a>
        </div>

        <div class="al-brand-mid">
            <h2>Welcome back to your store dashboard.</h2>
            <p class="lead">Manage products, orders, banners and offers — all from one place.</p>

            <ul class="al-features">
                <li>
                    <span class="al-feat-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 7h18M3 12h18M3 17h18" stroke-linecap="round"/></svg>
                    </span>
                    Add &amp; edit products in seconds
                </li>
                <li>
                    <span class="al-feat-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" stroke-linejoin="round"/><path d="M3 6h18M16 10a4 4 0 0 1-8 0" stroke-linecap="round"/></svg>
                    </span>
                    Track orders and customers
                </li>
                <li>
                    <span class="al-feat-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 2 2.4 7.4H22l-6 4.3 2.3 7.3-6.3-4.6L5.7 21 8 14 2 9.4h7.6z" stroke-linejoin="round"/></svg>
                    </span>
                    Run offers, banners &amp; settings
                </li>
            </ul>
        </div>

        <p class="al-copy al-brand-bottom">© {{ date('Y') }} {{ config('store.name') }} · Admin</p>
    </div>

    {{-- Right: login form --}}
    <div class="al-form-side">
        <div class="al-box">

            {{-- logo (mobile / tablet only) --}}
            <a href="{{ route('store.home') }}" class="al-mobile-logo">
                <img src="{{ asset('storefront/img/placeholder.svg') }}" alt="">
                <span>{{ config('store.name') }}</span>
            </a>

            <div><span class="al-badge"><i></i> Admin panel</span></div>

            <h1 class="al-title">Sign in to continue</h1>
            <p class="al-sub">Enter your admin email and password below.</p>

            @if ($errors->any())
                <div class="al-error">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01" stroke-linecap="round"/></svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.post') }}" class="al-form">
                @csrf

                {{-- Email --}}
                <div class="al-field">
                    <label for="email" class="al-label">Email</label>
                    <div class="al-input-wrap">
                        <span class="al-icon-left">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                               placeholder="admin@example.com" class="al-input">
                    </div>
                </div>

                {{-- Password --}}
                <div class="al-field">
                    <label for="password" class="al-label">Password</label>
                    <div class="al-input-wrap">
                        <span class="al-icon-left">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4" stroke-linecap="round"/></svg>
                        </span>
                        <input type="password" id="password" name="password" required
                               placeholder="Enter your password" class="al-input">
                        <button type="button" class="al-eye" id="alToggle" aria-label="Show password">
                            <svg id="alEyeOpen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg id="alEyeClosed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="display:none;"><path d="M3 3l18 18M10.6 10.6a3 3 0 0 0 4.2 4.2M9.9 4.2A10.9 10.9 0 0 1 12 4c6.5 0 10 7 10 7a18 18 0 0 1-3.2 4.2M6.6 6.6A18 18 0 0 0 2 11s3.5 7 10 7a10.9 10.9 0 0 0 3-.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    </div>
                </div>

                <label class="al-remember">
                    <input type="checkbox" name="remember" value="1">
                    Keep me logged in
                </label>

                <button type="submit" class="al-btn">
                    Sign in
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </form>

            <a href="{{ route('store.home') }}" class="al-back">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M11 18l-6-6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Back to website
            </a>
        </div>
    </div>
</div>

<script>
    (function () {
        var input = document.getElementById('password');
        var btn = document.getElementById('alToggle');
        var open = document.getElementById('alEyeOpen');
        var closed = document.getElementById('alEyeClosed');
        btn.addEventListener('click', function () {
            var showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            open.style.display = showing ? '' : 'none';
            closed.style.display = showing ? 'none' : '';
            btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
        });
    })();
</script>
@endsection