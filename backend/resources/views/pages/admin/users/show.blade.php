@extends('layouts.app')

@section('content')
    @php
        $label = 'py-3 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 w-40';
        $value = 'py-3 text-sm text-gray-800 dark:text-white/90';
    @endphp

    <x-common.page-breadcrumb pageTitle="User Details" />
    <x-admin.flash />

    <x-common.component-card :title="$user->name">
        <table class="w-full">
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                <tr><td class="{{ $label }}">ID</td><td class="{{ $value }}">{{ $user->id }}</td></tr>
                <tr><td class="{{ $label }}">Name</td><td class="{{ $value }}">{{ $user->name }}</td></tr>
                <tr><td class="{{ $label }}">Email</td><td class="{{ $value }}">{{ $user->email }}</td></tr>
                <tr><td class="{{ $label }}">Role</td><td class="{{ $value }}">{{ $user->is_admin ? 'Admin' : 'Customer' }}</td></tr>
                <tr><td class="{{ $label }}">Joined</td><td class="{{ $value }}">{{ $user->created_at?->format('d M Y, h:i A') }}</td></tr>
                <tr><td class="{{ $label }}">Last updated</td><td class="{{ $value }}">{{ $user->updated_at?->format('d M Y, h:i A') }}</td></tr>
            </tbody>
        </table>

        <div class="mt-6 flex gap-3">
            <a href="{{ route('admin.users.edit', $user) }}" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Edit</a>
            <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">Back</a>
        </div>
    </x-common.component-card>
@endsection