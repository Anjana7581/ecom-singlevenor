@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb :pageTitle="$brand->exists ? 'Edit Brand' : 'Add Brand'" />
    <x-admin.flash />

    <x-common.component-card :title="$brand->exists ? 'Edit Brand' : 'Add Brand'">
        <form method="POST"
            action="{{ $brand->exists ? route('admin.brands.update', $brand) : route('admin.brands.store') }}">
            @csrf
            @if ($brand->exists) @method('PUT') @endif

            <div class="grid gap-5 md:grid-cols-2">
                <x-admin.input name="name" label="Brand Name" :value="$brand->name" required />
                <x-admin.status :value="$brand->is_active" />
            </div>

            <div class="mt-6 flex gap-3">
                <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Save</button>
                <a href="{{ route('admin.brands.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">Cancel</a>
            </div>
        </form>
    </x-common.component-card>
@endsection