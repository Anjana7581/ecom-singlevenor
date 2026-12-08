@extends('layouts.app')

@section('content')
    @php
        $th = 'px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400';
        $td = 'px-5 py-4 text-start text-sm text-gray-500 sm:px-6 dark:text-gray-400';
        $thEnd = str_replace('text-start', 'text-end', $th);
        $tdEnd = str_replace('text-start', 'text-end', $td);
    @endphp

    <x-common.page-breadcrumb pageTitle="Brands" />
    <x-admin.flash />

    <x-admin.list-card :createUrl="route('admin.brands.create')" createLabel="Add Brand" search="Search brands...">
        <table class="w-full min-w-full">
            <thead class="border-b border-gray-100 dark:border-white/5">
                <tr>
                    <th class="{{ $th }}">Name</th>
                    <th class="{{ $th }}">Products</th>
                    <th class="{{ $th }}">Status</th>
                    <th class="{{ $thEnd }}">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($brands as $brand)
                    <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
                        <td class="{{ $td }}"><span class="font-medium text-gray-800 dark:text-white/90">{{ $brand->name }}</span></td>
                        <td class="{{ $td }}">{{ $brand->products_count }}</td>
                        <td class="{{ $td }}">
                            <x-ui.badge size="sm" :color="$brand->is_active ? 'success' : 'error'">{{ $brand->is_active ? 'Active' : 'Inactive' }}</x-ui.badge>
                        </td>
                        <td class="{{ $tdEnd }}">
                            <div class="flex items-center justify-end gap-2">
                                <x-admin.action-link type="view" :href="route('admin.brands.show', $brand)" />
                                <x-admin.action-link type="edit" :href="route('admin.brands.edit', $brand)" />
                                <x-admin.delete-button :action="route('admin.brands.destroy', $brand)" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-10 text-center text-sm text-gray-500">No brands found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $brands->links() }}</div>
@endsection