@extends('layouts.store')

@section('title', 'My Wishlist — ' . config('store.name'))

@section('content')
<section class="o-pagehead"><div class="o-wrap"><h1>My Wishlist</h1></div></section>

<div class="o-wrap o-wl">
  @if ($items->isEmpty())
    <div class="o-empty">
      <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
      <h2>Your wishlist is empty</h2>
      <p>Tap the heart on any product to save it here.</p>
      <a href="{{ route('store.shop') }}" class="o-btn o-btn--solid">Explore products</a>
    </div>
  @else
    <div class="o-toolbar"><span>{{ $items->count() }} saved {{ \Illuminate\Support\Str::plural('product', $items->count()) }}</span></div>
    <div class="o-grid">
      @foreach ($items as $item)
        <x-store.product-card :product="$item->product" />
      @endforeach
    </div>
  @endif
</div>
@endsection