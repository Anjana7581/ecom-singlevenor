@extends('layouts.app')

@section('content')
    @php
        $label = 'py-3 pe-4 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 w-40';
        $value = 'py-3 text-sm text-gray-800 dark:text-white/90';
        $th = 'py-2 text-start text-xs font-medium text-gray-500 dark:text-gray-400';
        $td = 'py-3 text-sm text-gray-500 dark:text-gray-400';
    @endphp

    <x-common.page-breadcrumb pageTitle="Sub Category Details" />
    <x-admin.flash />

    <x-common.component-card :title="$subCategory->name">
        <table class="w-full">
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                <tr><td class="{{ $label }}">ID</td><td class="{{ $value }}">{{ $subCategory->id }}</td></tr>
                <tr><td class="{{ $label }}">Name</td><td class="{{ $value }}">{{ $subCategory->name }}</td></tr>
                <tr><td class="{{ $label }}">Slug</td><td class="{{ $value }}">{{ $subCategory->slug }}</td></tr>
                <tr>
                    <td class="{{ $label }}">Category</td>
                    <td class="{{ $value }}">
                        @if ($subCategory->category)
                            <a href="{{ route('admin.categories.show', $subCategory->category) }}" class="text-brand-500 hover:text-brand-600">{{ $subCategory->category->name }}</a>
                        @else
                            -
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="{{ $label }}">Status</td>
                    <td class="{{ $value }}">
                        <x-ui.badge size="sm" :color="$subCategory->is_active ? 'success' : 'error'">{{ $subCategory->is_active ? 'Active' : 'Inactive' }}</x-ui.badge>
                    </td>
                </tr>
                <tr><td class="{{ $label }}">Products</td><td class="{{ $value }}">{{ $subCategory->products_count }}</td></tr>
                <tr><td class="{{ $label }}">Created</td><td class="{{ $value }}">{{ $subCategory->created_at?->format('d M Y, h:i A') }}</td></tr>
                <tr><td class="{{ $label }}">Last updated</td><td class="{{ $value }}">{{ $subCategory->updated_at?->format('d M Y, h:i A') }}</td></tr>
            </tbody>
        </table>

        @if ($products->isNotEmpty())
            <h3 class="mt-8 mb-2 text-sm font-semibold text-gray-800 dark:text-white/90">
                Products in this sub category @if ($subCategory->products_count > $products->count()) (latest {{ $products->count() }}) @endif
            </h3>
            <table class="w-full">
                <thead class="border-b border-gray-100 dark:border-white/5">
                    <tr>
                        <th class="{{ $th }}">Name</th>
                        <th class="{{ $th }}">SKU</th>
                        <th class="{{ $th }}">Price</th>
                        <th class="{{ $th }}">Stock</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($products as $product)
                        <tr>
                            <td class="{{ $td }}">
                                <a href="{{ route('admin.products.show', $product) }}" class="font-medium text-gray-800 hover:text-brand-500 dark:text-white/90">{{ $product->name }}</a>
                            </td>
                            <td class="{{ $td }}">{{ $product->sku }}</td>
                            <td class="{{ $td }}">₹{{ number_format($product->final_price, 2) }}</td>
                            <td class="{{ $td }}">{{ $product->stock }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="mt-6 flex gap-3">
            <a href="{{ route('admin.sub-categories.edit', $subCategory) }}" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Edit</a>
            <a href="{{ route('admin.sub-categories.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">Back</a>
        </div>
    </x-common.component-card>
@endsection