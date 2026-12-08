@extends('layouts.app')

@section('content')
    @php
        $th = 'px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400';
        $td = 'px-5 py-4 text-start text-sm text-gray-500 sm:px-6 dark:text-gray-400';
    @endphp

    <x-common.page-breadcrumb pageTitle="Users" />
    <x-admin.flash />

    <x-admin.list-card :createUrl="route('admin.users.create')" createLabel="Add User" search="Search name or email...">
        <table class="min-w-full">
            <thead class="border-b border-gray-100 dark:border-white/5">
                <tr>
                    <th class="{{ $th }}">#</th>
                    <th class="{{ $th }}">Name</th>
                    <th class="{{ $th }}">Email</th>
                    <th class="{{ $th }}">Role</th>
                    <th class="{{ $th }}">Joined</th>
                    <th class="{{ $th }}">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($users as $user)
                    <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">
                        <td class="{{ $td }}">{{ $user->id }}</td>
                        <td class="{{ $td }}"><span class="font-medium text-gray-800 dark:text-white/90">{{ $user->name }}</span></td>
                        <td class="{{ $td }}">{{ $user->email }}</td>
                        <td class="{{ $td }}">
                            @if ($user->is_admin)
                                <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-500 dark:bg-brand-500/15 dark:text-brand-400">Admin</span>
                            @else
                                <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-white/5 dark:text-gray-400">Customer</span>
                            @endif
                        </td>
                        <td class="{{ $td }}">{{ $user->created_at?->format('d M Y') }}</td>
                        <td class="{{ $td }}">
                            <div class="flex items-center gap-2">
                                <x-admin.action-link type="view" :href="route('admin.users.show', $user)" />
                                <x-admin.action-link type="edit" :href="route('admin.users.edit', $user)" />
                                @if ($user->id !== auth()->id())
                                    <x-admin.delete-button :action="route('admin.users.destroy', $user)" />
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">No users found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection