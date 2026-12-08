@extends('layouts.app')

@section('content')
    @php
        $label = 'py-3 pe-4 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 w-40';
        $value = 'py-3 text-sm text-gray-800 dark:text-white/90';
    @endphp

    <x-common.page-breadcrumb pageTitle="Category Details" />
    <x-admin.flash />

    <x-common.component-card :title="$category->name">
        <div class="grid gap-8 md:grid-cols-3">

            <div>
                @if ($category->image_url)
                    <img src="{{ $category->image_url }}" alt="{{ $category->name }}"
                        class="w-full rounded-xl border border-gray-200 object-cover dark:border-gray-800">
                @else
                    <div class="flex aspect-square w-full items-center justify-center rounded-xl border border-dashed border-gray-300 bg-gray-50 text-sm text-gray-400 dark:border-gray-700 dark:bg-white/5">
                        No image
                    </div>
                @endif
            </div>

            <div class="md:col-span-2">
                <table class="w-full">
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        <tr><td class="{{ $label }}">ID</td><td class="{{ $value }}">{{ $category->id }}</td></tr>
                        <tr><td class="{{ $label }}">Name</td><td class="{{ $value }}">{{ $category->name }}</td></tr>
                        <tr><td class="{{ $label }}">Slug</td><td class="{{ $value }}">{{ $category->slug }}</td></tr>
                        <tr>
                            <td class="{{ $label }}">Status</td>
                            <td class="{{ $value }}">
                                <x-ui.badge size="sm" :color="$category->is_active ? 'success' : 'error'">{{ $category->is_active ? 'Active' : 'Inactive' }}</x-ui.badge>
                            </td>
                        </tr>
                        <tr><td class="{{ $label }}">Sub categories</td><td class="{{ $value }}">{{ $category->sub_categories_count }}</td></tr>
                        <tr><td class="{{ $label }}">Products</td><td class="{{ $value }}">{{ $category->products_count }}</td></tr>
                        <tr>
                            <td class="{{ $label }}">Sub category list</td>
                            <td class="{{ $value }}">
                                @forelse ($subCategories as $sub)
                                    <span class="mb-1 me-1 inline-flex rounded-full border border-gray-200 bg-gray-50 px-3 py-0.5 text-xs dark:border-gray-700 dark:bg-white/5">{{ $sub->name }}</span>
                                @empty
                                    -
                                @endforelse
                            </td>
                        </tr>
                        <tr><td class="{{ $label }}">Created</td><td class="{{ $value }}">{{ $category->created_at?->format('d M Y, h:i A') }}</td></tr>
                        <tr><td class="{{ $label }}">Last updated</td><td class="{{ $value }}">{{ $category->updated_at?->format('d M Y, h:i A') }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('admin.categories.edit', $category) }}" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Edit</a>
            @if ($category->is_active)
                <a href="{{ route('store.shop', ['category' => $category->slug]) }}" target="_blank" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">View on website ↗</a>
            @endif
            <a href="{{ route('admin.categories.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">Back</a>
        </div>
    </x-common.component-card>
@endsection