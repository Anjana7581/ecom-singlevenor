@extends('layouts.app')

@section('content')
    @php
        $th = 'px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400';
        $td = 'px-5 py-4 text-start text-sm text-gray-500 sm:px-6 dark:text-gray-400';
    @endphp

    <x-common.page-breadcrumb pageTitle="Products" />
    <x-admin.flash />

    <x-admin.list-card :createUrl="route('admin.products.create')" createLabel="Add Product" search="Search name or SKU...">
        <x-slot:filters>
            <select name="category_id" onchange="this.form.submit()"
                class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                <option value="">All categories</option>
                @foreach ($categories as $id => $name)
                    <option value="{{ $id }}" @selected(request('category_id') == $id)>{{ $name }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        <table class="min-w-full">
            <thead class="border-b border-gray-100 dark:border-white/5">
                <tr>
                    <th class="{{ $th }}">Product</th>
                    <th class="{{ $th }}">Category</th>
                    <th class="{{ $th }}">Brand</th>
                    <th class="{{ $th }}">Price</th>
                    <th class="{{ $th }}">Stock</th>
                    <th class="{{ $th }}">Status</th>
                    <th class="{{ $th }}">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($products as $product)
                    <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
                        <td class="{{ $td }}">
                            <div class="flex items-center gap-3">
                                @if ($product->image_url)
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="h-10 w-10 rounded-lg object-cover">
                                @else
                                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-gray-100 text-sm font-medium text-gray-500 dark:bg-white/5">
                                        {{ strtoupper(mb_substr($product->name, 0, 1)) }}
                                    </div>
                                @endif
                                <div>
                                    <span class="block text-sm font-medium text-gray-800 dark:text-white/90">{{ $product->name }}</span>
                                    <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $product->sku }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="{{ $td }}">
                            {{ $product->category?->name }}
                            @if ($product->subCategory)
                                <span class="block text-xs">{{ $product->subCategory->name }}</span>
                            @endif
                        </td>
                        <td class="{{ $td }}">{{ $product->brand?->name ?? '-' }}</td>
                        <td class="{{ $td }}">
                            @if ($product->sale_price)
                                <span class="font-medium text-gray-800 dark:text-white/90">₹{{ number_format($product->sale_price, 2) }}</span>
                                <span class="block text-xs line-through">₹{{ number_format($product->price, 2) }}</span>
                            @else
                                ₹{{ number_format($product->price, 2) }}
                            @endif
                        </td>
                        <td class="{{ $td }}">
                            {{ $product->stock }} {{ \Illuminate\Support\Str::plural($product->unit_label, $product->stock) }}
                            @if ($product->variants->isNotEmpty())
                                <span class="block text-xs">{{ $product->variants->count() }} {{ \Illuminate\Support\Str::plural('colour', $product->variants->count()) }}</span>
                            @endif
                        </td>
                        <td class="{{ $td }}">
                            <x-ui.badge size="sm" :color="$product->is_active ? 'success' : 'error'">{{ $product->is_active ? 'Active' : 'Inactive' }}</x-ui.badge>
                        </td>
                        <td class="{{ $td }}">
                            <div class="flex items-center gap-2">
                                <x-admin.action-link type="view" :href="route('admin.products.show', $product)" />
                                <x-admin.action-link type="edit" :href="route('admin.products.edit', $product)" />
                                <x-admin.delete-button :action="route('admin.products.destroy', $product)" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-gray-500">No products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $products->links() }}</div>
@endsection