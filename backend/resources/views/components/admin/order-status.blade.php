@props(['status'])

@php
    $map = [
        'pending' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400',
        'confirmed' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400',
        'shipped' => 'bg-purple-50 text-purple-600 dark:bg-purple-500/15 dark:text-purple-400',
        'delivered' => 'bg-green-50 text-green-600 dark:bg-green-500/15 dark:text-green-400',
        'cancelled' => 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400',
    ];
@endphp

<span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $map[$status] ?? $map['pending'] }}">
    {{ \App\Models\Order::STATUSES[$status] ?? ucfirst($status) }}
</span>