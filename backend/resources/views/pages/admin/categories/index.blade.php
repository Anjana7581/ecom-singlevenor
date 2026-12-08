@extends('layouts.app')

@section('content')
    @php
        $th = 'px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400';
        $td = 'px-5 py-4 text-start text-sm text-gray-500 sm:px-6 dark:text-gray-400';
        $thEnd = str_replace('text-start', 'text-end', $th);
        $tdEnd = str_replace('text-start', 'text-end', $td);
    @endphp

    <x-common.page-breadcrumb pageTitle="Categories" />
    <x-admin.flash />

    <x-admin.list-card :createUrl="route('admin.categories.create')" createLabel="Add Category" search="Search categories...">
        <table class="w-full min-w-[720px] table-fixed">
            <colgroup>
                <col class="w-[34%]">
                <col class="w-[16%]">
                <col class="w-[14%]">
                <col class="w-[16%]">
                <col class="w-[20%]">
            </colgroup>

            <thead class="border-b border-gray-100 dark:border-white/5">
                <tr>
                    <th class="{{ $th }}">Category</th>
                    <th class="{{ $th }}">Sub Categories</th>
                    <th class="{{ $th }}">Products</th>
                    <th class="{{ $th }}">Status</th>
                    <th class="{{ $thEnd }}">Actions</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($categories as $category)
                    <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
                        <td class="{{ $td }}">
                            <div class="flex items-center gap-3">
                                @if ($category->image_url)
                                    <img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="h-10 w-10 shrink-0 rounded-lg object-cover">
                                @else
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-sm font-medium text-gray-500 dark:bg-white/5">
                                        {{ strtoupper(mb_substr($category->name, 0, 1)) }}
                                    </div>
                                @endif
                                <span class="truncate font-medium text-gray-800 dark:text-white/90">{{ $category->name }}</span>
                            </div>
                        </td>
                        <td class="{{ $td }}">{{ $category->sub_categories_count }}</td>
                        <td class="{{ $td }}">{{ $category->products_count }}</td>
                        <td class="{{ $td }}">
                            <x-ui.badge size="sm" :color="$category->is_active ? 'success' : 'error'">{{ $category->is_active ? 'Active' : 'Inactive' }}</x-ui.badge>
                        </td>
                        <td class="{{ $tdEnd }}">
                            <div class="-me-1.5 flex items-center justify-end gap-1">
                                <x-admin.action-link type="view" :href="route('admin.categories.show', $category)" />
                                <x-admin.action-link type="edit" :href="route('admin.categories.edit', $category)" />
                                <x-admin.delete-button :action="route('admin.categories.destroy', $category)" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500">No categories found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $categories->links() }}</div>
@endsection