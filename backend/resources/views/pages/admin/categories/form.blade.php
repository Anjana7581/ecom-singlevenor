@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb :pageTitle="$category->exists ? 'Edit Category' : 'Add Category'" />
    <x-admin.flash />

    <x-common.component-card :title="$category->exists ? 'Edit Category' : 'Add Category'">
        <form method="POST" enctype="multipart/form-data"
            action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
            @csrf
            @if ($category->exists) @method('PUT') @endif

            <div class="grid gap-5 md:grid-cols-2">
                <x-admin.input name="name" label="Category Name" :value="$category->name" required />
                <x-admin.status :value="$category->is_active" />

                <div class="md:col-span-2">
                    <x-admin.input name="image" label="Category Image" type="file" accept="image/*" class="h-auto py-2" />
                    <p class="mt-1 text-xs text-gray-400">Shown on the website category tiles. JPG or PNG, up to 2 MB.</p>

                    @if ($category->image_url)
                        <img src="{{ $category->image_url }}" alt="" class="mt-3 h-24 w-24 rounded-lg border border-gray-200 object-cover dark:border-gray-700">
                    @endif
                </div>
            </div>

            <div class="mt-6 flex gap-3">
                <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Save</button>
                <a href="{{ route('admin.categories.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">Cancel</a>
            </div>
        </form>
    </x-common.component-card>
@endsection