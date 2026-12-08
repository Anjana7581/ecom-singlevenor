@php
    $storeName  = config('store.name');
    $pageMeta   = config('page-meta.' . str_replace('.', '\.', '/' . trim(request()->path(), '/')));
    $metaTitle  = $pageMeta['title'] ?? (($title ?? null) ? $title . ' — ' . $storeName : $storeName);
    $metaDescription = $pageMeta['description'] ?? config('store.tagline');
    $ogImage    = asset('storefront/img/placeholder.svg');
@endphp
<title>{{ $metaTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">

{{-- Favicon / app icons --}}
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('storefront/img/placeholder.svg') }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('storefront/img/placeholder.svg') }}">
<link rel="apple-touch-icon" href="{{ asset('storefront/img/placeholder.svg') }}">

{{-- Open Graph / social share (WhatsApp, Facebook, etc.) --}}
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $storeName }}">
<meta property="og:title" content="{{ $metaTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $metaTitle }}">
<meta name="twitter:description" content="{{ $metaDescription }}">
<meta name="twitter:image" content="{{ $ogImage }}">
