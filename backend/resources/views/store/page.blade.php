@extends('layouts.store')

@section('title', $title . ' — ' . ($setting?->site_name ?? 'Your Store'))

@section('content')
@php
    // Clean content: remove empty lines, remove duplicate title first line
    $lines = preg_split('/\r\n|\r|\n/', (string) $content);
    $paras = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if (empty($paras) && mb_strtolower($line) === mb_strtolower($title)) continue;
        $paras[] = $line;
    }
@endphp

    <section class="page-head" style="padding-top:48px;padding-bottom:24px;">
      <div class="container">
        <div class="crumbs"><a href="{{ route('store.home') }}">Home</a> <span class="sep">›</span> <span>{{ $title }}</span></div>
        <h1>{{ $title }}</h1>
        <p style="max-width:640px;">{{ $setting?->site_name ?? 'Your Store' }} — {{ $title }}. Please read carefully.</p>
      </div>
    </section>

    {{-- MORE SPACE ABOVE + BELOW CONTENT - works for small or big content --}}
    <section style="padding-top:56px;padding-bottom:80px;">
      <div class="container">
        <div style="max-width:760px;margin:0 auto;background:var(--paper);border:1px solid var(--rule);border-radius:var(--r);padding:48px 32px;min-height:320px;">
          @forelse($paras as $p)
            <p style="font-size:var(--text-base);line-height:1.7;color:var(--fg);margin:0 0 16px 0;">{{ $p }}</p>
          @empty
            <p style="font-size:var(--text-base);line-height:1.7;">Content coming soon. Please contact us.</p>
          @endforelse

          <div style="margin-top:36px;padding-top:24px;border-top:1px solid var(--rule);display:flex;gap:12px;flex-wrap:wrap;">
            <a href="{{ route('store.shop') }}" class="btn btn--indigo">Continue Shopping</a>
            <a href="{{ route('store.contact') }}" class="btn">Contact Us</a>
          </div>
        </div>
      </div>
    </section>
@endsection