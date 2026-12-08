
@extends('layouts.app')

@section('content')
    @php
        $label = 'py-3 pe-4 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 w-40 align-top';
        $value = 'py-3 text-sm text-gray-800 dark:text-white/90';

        /*
         * Normalize product specifications.
         * Supports:
         * {"Warranty": "1 Year"}
         * [{"label": "Warranty", "value": "1 Year"}]
         * JSON strings containing either format.
         */
        $specifications = $product->specifications ?? [];

        if (is_string($specifications)) {
            $specifications = json_decode($specifications, true);
        }

        $specifications = is_array($specifications)
            ? $specifications
            : [];
    @endphp

    <x-common.page-breadcrumb pageTitle="Product Details" />
    <x-admin.flash />

    {{-- ============ COUNTS ROW ============ --}}
    <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-4">

        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/5">
            <div class="text-xs font-medium uppercase tracking-wide text-gray-500">In Stock</div>
            <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                {{ $stockCount ?? $product->stock }}
            </div>
            <div class="text-xs text-gray-500">{{ $product->unit_label }} available now</div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/5">
            <div class="text-xs font-medium uppercase tracking-wide text-gray-500">Sold</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $soldCount ?? 0 }}</div>
            <div class="text-xs text-gray-500">Delivered / Completed orders</div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/5">
            <div class="text-xs font-medium uppercase tracking-wide text-gray-500">Returned</div>
            <div class="mt-1 text-2xl font-bold text-red-600">{{ $returnedCount ?? 0 }}</div>
            <div class="text-xs text-gray-500">Returned / Refunded / Cancelled</div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/5">
            <div class="text-xs font-medium uppercase tracking-wide text-gray-500">Rating</div>
            <div class="mt-1 text-2xl font-bold text-amber-500">
                {{ number_format($avgRating ?? 0, 1) }} ★
            </div>
            <div class="text-xs text-gray-500">
                {{ $approvedCount ?? 0 }} approved • {{ $pendingCount ?? 0 }} pending
            </div>
        </div>

    </div>

    <x-common.component-card :title="$product->name">

        <div class="grid gap-8 md:grid-cols-3">

            {{-- ============ PRODUCT IMAGES ============ --}}
            <div>
                @if ($product->image_url)
                    <img
                        src="{{ $product->image_url }}"
                        alt="{{ $product->name }}"
                        class="w-full rounded-xl border border-gray-200 object-cover dark:border-gray-800"
                    >
                @else
                    <div class="flex aspect-square w-full items-center justify-center rounded-xl border border-dashed border-gray-300 bg-gray-50 text-sm text-gray-400 dark:border-gray-700 dark:bg-white/5">
                        No image
                    </div>
                @endif

                @if ($product->gallery_urls)
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($product->gallery_urls as $url)
                            @if ($url)
                                <img
                                    src="{{ $url }}"
                                    alt=""
                                    class="h-16 w-16 rounded-lg border border-gray-200 object-cover dark:border-gray-700"
                                >
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ============ PRODUCT DETAILS ============ --}}
            <div class="md:col-span-2">

                <table class="w-full">
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">

                        <tr>
                            <td class="{{ $label }}">SKU</td>
                            <td class="{{ $value }}">{{ $product->sku ?: '-' }}</td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Category</td>
                            <td class="{{ $value }}">{{ $product->category?->name ?? '-' }}</td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Sub category</td>
                            <td class="{{ $value }}">{{ $product->subCategory?->name ?? '-' }}</td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Brand</td>
                            <td class="{{ $value }}">{{ $product->brand?->name ?? '-' }}</td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Price</td>
                            <td class="{{ $value }}">
                                ₹{{ number_format($product->price, 2) }} / {{ $product->unit_label }}
                            </td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Offer price</td>
                            <td class="{{ $value }}">
                                {{ $product->sale_price ? '₹' . number_format($product->sale_price, 2) : '-' }}
                            </td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Stock</td>
                            <td class="{{ $value }}">
                                {{ $product->stock }}
                                {{ \Illuminate\Support\Str::plural($product->unit_label, $product->stock) }}
                            </td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Sold</td>
                            <td class="{{ $value }}">
                                <b class="text-emerald-600">{{ $soldCount ?? 0 }}</b>
                                {{ \Illuminate\Support\Str::plural($product->unit_label, $soldCount ?? 0) }} sold
                            </td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Returned</td>
                            <td class="{{ $value }}">
                                <b class="text-red-600">{{ $returnedCount ?? 0 }}</b>
                                {{ \Illuminate\Support\Str::plural($product->unit_label, $returnedCount ?? 0) }} returned
                            </td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Warranty</td>
                            <td class="{{ $value }}">{{ $product->warranty ?: '-' }}</td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Badge</td>
                            <td class="{{ $value }}">{{ $product->badge ?: '-' }}</td>
                        </tr>

                        {{-- ============ PRODUCT VARIANTS ============ --}}
                        @if ($product->variants->isNotEmpty())
                            <tr>
                                <td class="{{ $label }}">Colours (variants)</td>

                                <td class="{{ $value }}">
                                    <table class="w-full text-sm">
                                        <thead>
                                            <tr class="text-xs uppercase tracking-wide text-gray-500">
                                                <th class="py-1 pe-3 text-start">Colour</th>
                                                <th class="py-1 pe-3 text-start">Stock</th>
                                                <th class="py-1 text-start">Ordered</th>
                                            </tr>
                                        </thead>

                                        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                            @foreach ($product->variants as $v)
                                                <tr>
                                                    <td class="py-2 pe-3">
                                                        <span style="display:inline-flex;align-items:center;gap:8px">

                                                            @if ($v->image_url)
                                                                <img
                                                                    src="{{ $v->image_url }}"
                                                                    alt=""
                                                                    style="width:32px;height:32px;object-fit:cover;border-radius:6px;border:1px solid #e5e7eb"
                                                                >
                                                            @endif

                                                            {{ $v->name }}
                                                        </span>
                                                    </td>

                                                    <td class="py-2 pe-3">
                                                        @if ($v->stock <= 0)
                                                            <b class="text-red-600">Out of stock</b>
                                                        @elseif ($v->stock <= 5)
                                                            <b class="text-amber-600">{{ $v->stock }} (low)</b>
                                                        @else
                                                            {{ $v->stock }}
                                                        @endif
                                                    </td>

                                                    <td class="py-2">
                                                        {{ (int) ($variantOrdered[$v->id] ?? 0) }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </td>
                            </tr>
                        @endif

                        {{-- ============ COLOURS / OPTIONS ============ --}}
                        <tr>
                            <td class="{{ $label }}">Colours / options</td>

                            <td class="{{ $value }}">
                                @forelse ($product->colors ?? [] as $color)
                                    <span class="mb-1 me-1 inline-flex rounded-full border border-gray-200 bg-gray-50 px-3 py-0.5 text-xs dark:border-gray-700 dark:bg-white/5">
                                        {{ $color }}
                                    </span>
                                @empty
                                    -
                                @endforelse
                            </td>
                        </tr>

                        {{-- ============ STATUS ============ --}}
                        <tr>
                            <td class="{{ $label }}">Status</td>

                            <td class="{{ $value }}">
                                <x-ui.badge
                                    size="sm"
                                    :color="$product->is_active ? 'success' : 'error'"
                                >
                                    {{ $product->is_active ? 'Active' : 'Inactive' }}
                                </x-ui.badge>
                            </td>
                        </tr>

                        {{-- ============ SPECIFICATIONS (FIXED) ============ --}}
                        @forelse ($specifications as $key => $spec)
                            @php
                                if (is_array($spec)) {
                                    $specLabel = $spec['label'] ?? (
                                        is_string($key) ? $key : 'Specification'
                                    );

                                    $specValue = $spec['value'] ?? '-';
                                } else {
                                    $specLabel = is_string($key)
                                        ? $key
                                        : 'Specification';

                                    $specValue = $spec;
                                }
                            @endphp

                            <tr>
                                <td class="{{ $label }}">{{ $specLabel }}</td>

                                <td class="{{ $value }}">
                                    {{ is_scalar($specValue) ? $specValue : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="{{ $label }}">Specifications</td>
                                <td class="{{ $value }}">-</td>
                            </tr>
                        @endforelse

                        {{-- ============ DESCRIPTION ============ --}}
                        <tr>
                            <td class="{{ $label }}">Description</td>

                            <td class="{{ $value }}">
                                {!! $product->description
                                    ? nl2br(e($product->description))
                                    : '-' !!}
                            </td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Created</td>
                            <td class="{{ $value }}">
                                {{ $product->created_at?->format('d M Y, h:i A') }}
                            </td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Last updated</td>
                            <td class="{{ $value }}">
                                {{ $product->updated_at?->format('d M Y, h:i A') }}
                            </td>
                        </tr>

                    </tbody>
                </table>
            </div>
        </div>

        {{-- ============ ACTION BUTTONS ============ --}}
        <div class="mt-6 flex flex-wrap gap-3">

            <a
                href="{{ route('admin.products.edit', $product) }}"
                class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600"
            >
                Edit
            </a>

            @if ($product->is_active)
                <a
                    href="{{ route('store.product', $product->slug) }}"
                    target="_blank"
                    class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                >
                    View on website ↗
                </a>
            @endif

            <a
                href="{{ route('admin.products.index') }}"
                class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
            >
                Back
            </a>

        </div>

    </x-common.component-card>
<a href="{{ route('admin.reviews.index', ['q' => $product->name]) }}"
   class="mb-4 inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-all duration-200 hover:bg-brand-600 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900">
    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
         viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round"
              d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-4l-4 4v-4z"/>
    </svg>
    Manage Reviews
    <span aria-hidden="true">→</span>
</a>
    {{-- ============ RATINGS & REVIEWS ============ --}}
    <x-common.component-card
        title="Ratings & Reviews — {{ ($reviews ?? collect())->count() }} reviews • Avg {{ number_format($avgRating ?? 0, 1) }} ★"
    >

        @forelse($reviews ?? [] as $r)

            <div class="border-b border-gray-100 py-4 dark:border-white/5 last:border-0">

                <div class="flex flex-wrap items-center gap-2">

                    <b class="text-sm">{{ $r->user?->name ?? 'Customer' }}</b>

                    <span class="text-amber-500 text-sm">
                        {{ str_repeat('★', $r->rating) }}{{ str_repeat('☆', max(0, 5 - $r->rating)) }}
                    </span>

                    <span class="text-xs text-gray-500">
                        Order #{{ $r->order_id ?? '-' }}
                        • Verified Purchase
                        • {{ $r->created_at?->format('d M Y') }}
                    </span>

                </div>

                @if($r->title)
                    <p class="mt-1 text-sm font-medium">{{ $r->title }}</p>
                @endif

                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                    {{ $r->comment }}
                </p>

            </div>

        @empty

            <p class="py-4 text-center text-sm text-gray-500">
                No reviews for this product yet.
            </p>

        @endforelse

    </x-common.component-card>
@endsection
