@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb :pageTitle="$user->exists ? 'Edit User' : 'Add User'" />
    <x-admin.flash />

    <x-common.component-card :title="$user->exists ? 'Edit User' : 'Add User'">
        <form method="POST"
            action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
            @csrf
            @if ($user->exists) @method('PUT') @endif

            <div class="grid gap-5 md:grid-cols-2">
                <x-admin.input name="name" label="Full Name" :value="$user->name" required />
                <x-admin.input name="email" label="Email" type="email" :value="$user->email" required />

                <x-admin.select name="is_admin" label="Role" placeholder="" :options="['0' => 'Customer', '1' => 'Admin']" :value="(int) $user->is_admin" />

                <x-admin.input name="password"
                    :label="$user->exists ? 'New Password (leave blank to keep current)' : 'Password'"
                    type="password" :required="! $user->exists" />
            </div>

            <div class="mt-6 flex gap-3">
                <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Save</button>
                <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">Cancel</a>
            </div>
        </form>
    </x-common.component-card>
@endsection