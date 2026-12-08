@extends('layouts.app')

@section('content')
    @php
        $th = 'px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400';
        $td = 'px-5 py-4 text-start text-sm text-gray-500 sm:px-6 dark:text-gray-400';
        $thEnd = str_replace('text-start', 'text-end', $th);
        $tdEnd = str_replace('text-start', 'text-end', $td);
        $positions = \App\Http\Controllers\Admin\BannerController::POSITIONS;
    @endphp

    <x-common.page-breadcrumb pageTitle="Banners" />
    <x-admin.flash />

    <x-admin.list-card :createUrl="route('admin.banners.create')" createLabel="Add Banner" search="Search banners...">
        <table class="w-full min-w-full">
            <thead class="border-b border-gray-100 dark:border-white/5">
                <tr>
                    <th class="{{ $th }}">Image</th>
                    <th class="{{ $th }}">Title</th>
                    <th class="{{ $th }}">Position</th>
                    <th class="{{ $th }}">Order</th>
                    <th class="{{ $th }}">Status</th>
                    <th class="{{ $thEnd }}">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($banners as $banner)
                    <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
                        <td class="{{ $td }}">
                            @if ($banner->image_url)
                                <img src="{{ $banner->image_url }}" alt="" class="h-12 w-20 rounded-md border border-gray-200 object-cover dark:border-gray-700">
                            @endif
                        </td>
                        <td class="{{ $td }}"><span class="font-medium text-gray-800 dark:text-white/90">{{ $banner->title }}</span></td>
                        <td class="{{ $td }}">{{ $positions[$banner->position] ?? $banner->position }}</td>
                        <td class="{{ $td }}">{{ $banner->sort_order }}</td>
                        <td class="{{ $td }}">
                            <x-ui.badge size="sm" :color="$banner->is_active ? 'success' : 'error'">{{ $banner->is_active ? 'Active' : 'Inactive' }}</x-ui.badge>
                        </td>
                        <td class="{{ $tdEnd }}">
                            <div class="flex items-center justify-end gap-2">
                                <x-admin.action-link type="edit" :href="route('admin.banners.edit', $banner)" />
                                <x-admin.delete-button :action="route('admin.banners.destroy', $banner)" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">No banners yet. The home page shows the default design until you add one.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $banners->links() }}</div>
@endsection