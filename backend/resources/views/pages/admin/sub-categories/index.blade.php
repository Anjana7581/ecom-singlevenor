@extends('layouts.app')

@section('content')
    @php
        $th = 'px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400';
        $td = 'px-5 py-4 text-start text-sm text-gray-500 sm:px-6 dark:text-gray-400';
        $thEnd = str_replace('text-start', 'text-end', $th);
        $tdEnd = str_replace('text-start', 'text-end', $td);
    @endphp

    <x-common.page-breadcrumb pageTitle="Sub Categories" />
    <x-admin.flash />

    <x-admin.list-card :createUrl="route('admin.sub-categories.create')" createLabel="Add Sub Category" search="Search sub categories...">
        <x-slot:filters>
            <select name="category_id" onchange="this.form.submit()"
                class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                <option value="">All categories</option>
                @foreach ($categories as $id => $name)
                    <option value="{{ $id }}" @selected(request('category_id') == $id)>{{ $name }}</option>
                @endforeach
            </select>
        </x-slot:filters>

        <table class="w-full min-w-[720px] table-fixed">
            <colgroup>
                <col class="w-[30%]">
                <col class="w-[22%]">
                <col class="w-[14%]">
                <col class="w-[14%]">
                <col class="w-[20%]">
            </colgroup>

            <thead class="border-b border-gray-100 dark:border-white/5">
                <tr>
                    <th class="{{ $th }}">Name</th>
                    <th class="{{ $th }}">Category</th>
                    <th class="{{ $th }}">Products</th>
                    <th class="{{ $th }}">Status</th>
                    <th class="{{ $thEnd }}">Actions</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($subCategories as $sub)
                    <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
                        <td class="{{ $td }}"><span class="truncate font-medium text-gray-800 dark:text-white/90">{{ $sub->name }}</span></td>
                        <td class="{{ $td }}">{{ $sub->category?->name }}</td>
                        <td class="{{ $td }}">{{ $sub->products_count }}</td>
                        <td class="{{ $td }}">
                            <x-ui.badge size="sm" :color="$sub->is_active ? 'success' : 'error'">{{ $sub->is_active ? 'Active' : 'Inactive' }}</x-ui.badge>
                        </td>
                        <td class="{{ $tdEnd }}">
                            <div class="-me-1.5 flex items-center justify-end gap-1">
                                <x-admin.action-link type="view" :href="route('admin.sub-categories.show', $sub)" />
                                <x-admin.action-link type="edit" :href="route('admin.sub-categories.edit', $sub)" />
                                <x-admin.delete-button :action="route('admin.sub-categories.destroy', $sub)" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500">No sub categories found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $subCategories->links() }}</div>
@endsection