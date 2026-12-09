
@extends('layouts.app')

@section('content')
    @php
        $th = 'px-5 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400';
        $td = 'px-5 py-4 text-start text-sm text-gray-600 dark:text-gray-300';

        $statusColors = [
            'pending' => 'bg-amber-50 text-amber-700',
            'approved' => 'bg-blue-50 text-blue-700',
            'rejected' => 'bg-red-50 text-red-700',
            'received' => 'bg-cyan-50 text-cyan-700',
            'completed' => 'bg-green-50 text-green-700',
        ];
    @endphp

    <x-common.page-breadcrumb pageTitle="Return Requests" />
    <x-admin.flash />

    <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            'pending' => 'Pending review',
            'approved' => 'Approved',
            'received' => 'Items received',
            'completed' => 'Completed',
        ] as $key => $label)
            <a href="{{ route('admin.returns.index', ['status' => $key]) }}"
                class="rounded-xl border border-gray-200 bg-white p-5 transition hover:border-brand-300 dark:border-gray-800 dark:bg-white/3">
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</p>
                <p class="mt-2 text-2xl font-bold text-gray-800 dark:text-white">
                    {{ \App\Models\ReturnRequest::where('status', $key)->count() }}
                </p>
            </a>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-gray-100 p-4 dark:border-gray-800">
            <input type="text" name="q" value="{{ request('q') }}"
                placeholder="Search order number or customer..."
                class="h-10 min-w-[220px] rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:text-white">

            <select name="status"
                class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:text-white">
                <option value="">All return statuses</option>
                @foreach (\App\Models\ReturnRequest::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            <button class="rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white">
                Filter
            </button>

            <a href="{{ route('admin.returns.index') }}" class="text-sm text-gray-500">
                Reset
            </a>
        </form>

        <div class="max-w-full overflow-x-auto">
            <table class="min-w-full">
                <thead class="border-b border-gray-100 dark:border-white/5">
                    <tr>
                        <th class="{{ $th }}">Request</th>
                        <th class="{{ $th }}">Order</th>
                        <th class="{{ $th }}">Customer</th>
                        <th class="{{ $th }}">Products</th>
                        <th class="{{ $th }}">Reason</th>
                        <th class="{{ $th }}">Status</th>
                        <th class="{{ $th }}">Date</th>
                        <th class="{{ $th }}">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($returns as $return)
                        <tr>
                            <td class="{{ $td }}">#{{ $return->id }}</td>

                            <td class="{{ $td }}">
                                <span class="font-medium text-gray-800 dark:text-white">
                                    {{ $return->order?->order_number ?? '-' }}
                                </span>
                            </td>

                            <td class="{{ $td }}">
                                {{ $return->user?->name ?? $return->order?->name ?? '-' }}
                                <span class="block text-xs">{{ $return->user?->email }}</span>
                            </td>

                            <td class="{{ $td }}">
                                {{ $return->items->sum('quantity') }} unit(s)
                                <span class="block text-xs">
                                    {{ $return->items->count() }} product line(s)
                                </span>
                            </td>

                            <td class="{{ $td }}">{{ $return->reason }}</td>

                            <td class="{{ $td }}">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusColors[$return->status] ?? 'bg-gray-100 text-gray-700' }}">
                                    {{ \App\Models\ReturnRequest::STATUSES[$return->status] ?? ucfirst($return->status) }}
                                </span>
                            </td>

                            <td class="{{ $td }}">
                                {{ $return->created_at?->format('d M Y') }}
                            </td>

                            <td class="{{ $td }}">
                                <a href="{{ route('admin.returns.show', $return) }}"
                                    class="rounded-lg bg-brand-500 px-3 py-2 text-xs font-semibold text-white">
                                    Review
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-sm text-gray-500">
                                No return requests found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-gray-100 p-4 dark:border-gray-800">
            {{ $returns->links() }}
        </div>
    </div>
@endsection
