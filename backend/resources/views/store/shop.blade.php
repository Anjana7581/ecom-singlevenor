@extends('layouts.store')

@section('title', 'Shop — ' . config('store.name'))

@section('content')
@php
    $products = $products->withQueryString();
    $one    = count($selectedCategories) === 1 ? $categories->firstWhere('slug', $selectedCategories[0]) : null;
    $title  = request('q') ? 'Results for “' . request('q') . '”' : ($one?->name ?? 'All Products');
    $scope  = $one ? ' on ' . $one->name : '';
    $pager  = $products->hasPages();
@endphp

<section class="o-pagehead"><div class="o-wrap"><h1>{{ $title }}</h1></div></section>

<div class="o-wrap">
  <div class="o-shop">

    <aside class="o-filter" id="oFilter" aria-label="Filters">
      <form id="filter-form" method="GET" action="{{ route('store.shop') }}">
        @if (request('q'))<input type="hidden" name="q" value="{{ request('q') }}" />@endif

        <div class="o-filter__head">
          <span style="display:inline-flex;gap:8px;align-items:center">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/></svg> Filter
          </span>
          <span style="display:inline-flex;gap:14px;align-items:center">
            <a href="{{ route('store.shop') }}">Clear Filters</a>
            <button type="button" class="o-filter-toggle" id="oFilterClose" style="font-size:13px;text-decoration:underline">Close</button>
          </span>
        </div>

        <h4>Availability</h4>
        <label><input type="checkbox" name="in_stock" value="1" @checked(request()->boolean('in_stock'))> In Stock</label>
        <label><input type="checkbox" name="on_sale" value="1" @checked(request()->boolean('on_sale'))> On Sale</label>

        @if ($categories->isNotEmpty())
          <h4>Categories</h4>
          <div class="o-scroll">
            @foreach ($categories as $c)
              <label><input type="checkbox" name="category[]" value="{{ $c->slug }}" @checked(in_array($c->slug, $selectedCategories))> {{ $c->name }} <span class="ct">{{ $c->products_count }}</span></label>
            @endforeach
          </div>
        @endif

        @if ($brands->isNotEmpty())
          <h4>Brands</h4>
          <div class="o-scroll">
            @foreach ($brands as $b)
              <label><input type="checkbox" name="brand[]" value="{{ $b->slug }}" @checked(in_array($b->slug, $selectedBrands))> {{ $b->name }} <span class="ct">{{ $b->products_count }}</span></label>
            @endforeach
          </div>
        @endif

        <h4>Price (₹)</h4>
        <div class="o-price">
          <input type="number" name="min" min="0" value="{{ request('min') }}" placeholder="Min" />
          <input type="number" name="max" min="0" value="{{ request('max') }}" placeholder="Max" />
        </div>
        <button type="submit" class="o-btn o-btn--solid o-btn--block" style="margin-top:12px;padding:10px">Apply price</button>
      </form>
    </aside>

    <div>
      <div class="o-toolbar" style="flex-wrap:wrap">
        <span>
          <button type="button" class="o-btn o-filter-toggle" id="oFilterToggle" aria-expanded="false" aria-controls="oFilter" style="padding:8px 14px;margin-right:8px;gap:6px">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M7 12h10M10 18h4"/></svg> Filters
          </button>
          Showing {{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }} of {{ $products->total() }} products{{ $scope }}
        </span>
        <select name="sort" form="filter-form" onchange="this.form.submit()" aria-label="Sort products">
          <option value="newest" @selected(request('sort', 'newest') === 'newest')>Newest First</option>
          <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: Low to High</option>
          <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: High to Low</option>
          <option value="name" @selected(request('sort') === 'name')>Name: A to Z</option>
        </select>
      </div>

      @if ($products->isEmpty())
        <p style="padding:56px 0;color:var(--o-mute)">No products match your filters. <a href="{{ route('store.shop') }}" style="text-decoration:underline">Clear filters</a></p>
      @else
        <div class="o-grid">
          @foreach ($products as $product)<x-store.product-card :product="$product" />@endforeach
        </div>
      @endif

      @if ($pager)
        <nav class="o-pager" aria-label="Pagination">
          @if ($products->onFirstPage())<span style="opacity:.4">‹</span>@else<a href="{{ $products->previousPageUrl() }}">‹</a>@endif
          @foreach ($products->getUrlRange(max(1, $products->currentPage() - 2), min($products->lastPage(), $products->currentPage() + 2)) as $page => $url)
            <a href="{{ $url }}" class="{{ $page == $products->currentPage() ? 'is-active' : '' }}">{{ $page }}</a>
          @endforeach
          @if ($products->hasMorePages())<a href="{{ $products->nextPageUrl() }}">›</a>@else<span style="opacity:.4">›</span>@endif
        </nav>
      @endif

      @if (! $products->hasMorePages())
        <div class="o-end">You've reached the end of the results<small>Showing all products{{ $scope }}</small></div>
      @endif
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  // filters apply instantly when a checkbox is ticked
  var f = document.getElementById('filter-form');
  f.addEventListener('change', function (e) { if (e.target.type === 'checkbox') f.submit(); });

  // mobile: show / hide the filter panel
  var panel = document.getElementById('oFilter');
  var tg = document.getElementById('oFilterToggle');
  var cl = document.getElementById('oFilterClose');
  function setFilter(open) {
    panel.classList.toggle('is-open', open);
    tg && tg.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  tg && tg.addEventListener('click', function () { setFilter(!panel.classList.contains('is-open')); });
  cl && cl.addEventListener('click', function () { setFilter(false); });
</script>
@endpush