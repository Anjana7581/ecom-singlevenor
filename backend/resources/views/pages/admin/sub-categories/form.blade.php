@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb :pageTitle="$subCategory->exists ? 'Edit Sub Category' : 'Add Sub Category'" />
    <x-admin.flash />

    <x-common.component-card :title="$subCategory->exists ? 'Edit Sub Category' : 'Add Sub Category'">
        <form method="POST"
            action="{{ $subCategory->exists ? route('admin.sub-categories.update', $subCategory) : route('admin.sub-categories.store') }}">
            @csrf
            @if ($subCategory->exists) @method('PUT') @endif

            <div class="grid gap-5 md:grid-cols-2">
                <x-admin.select name="category_id" label="Category" :options="$categories" :value="$subCategory->category_id" required />
                <x-admin.input name="name" label="Sub Category Name" :value="$subCategory->name" required />
                <x-admin.status :value="$subCategory->is_active" />
            </div>

            <div class="mt-6 flex gap-3">
                <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Save</button>
                <a href="{{ route('admin.sub-categories.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">Cancel</a>
            </div>
        </form>
    </x-common.component-card>
@endsection