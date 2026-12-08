@extends('layouts.app')

@section('content')
    @php
        $th = 'px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400';
        $td = 'px-5 py-4 text-start text-sm text-gray-500 sm:px-6 dark:text-gray-400';
    @endphp

    <x-common.page-breadcrumb pageTitle="Notifications" />
    <x-admin.flash />

    <x-admin.list-card>
        <table class="min-w-full">
            <thead class="border-b border-gray-100 dark:border-white/5">
                <tr>
                    <th class="{{ $th }}">Notification</th>
                    <th class="{{ $th }}">Message</th>
                    <th class="{{ $th }}">Time</th>
                    <th class="{{ $th }}">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($notifications as $n)
                    <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2 {{ $n->is_read ? '' : 'bg-brand-50/40 dark:bg-brand-500/5' }}">
                        <td class="{{ $td }}">
                            <span class="flex items-center gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gray-100 text-lg dark:bg-white/10">{{ $n->icon() }}</span>
                                <span class="font-medium text-gray-800 dark:text-white/90">{{ $n->title }}</span>
                                @if(!$n->is_read)
                                    <span class="h-2 w-2 rounded-full bg-brand-500"></span>
                                @endif
                            </span>
                        </td>
                        <td class="{{ $td }}">{{ $n->message }}</td>
                        <td class="{{ $td }}">{{ $n->created_at?->format('d M Y, h:i A') }}</td>
                        <td class="{{ $td }}">
                            @if($n->link)
                                <x-admin.action-link type="view" :href="$n->link" />
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-10 text-center text-sm text-gray-500">No notifications yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $notifications->links() }}</div>
@endsection