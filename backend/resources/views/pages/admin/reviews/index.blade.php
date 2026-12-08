
@extends('layouts.app')

@section('content')

<x-common.page-breadcrumb pageTitle="Product Reviews" />
<x-admin.flash />

{{-- SUMMARY CARDS --}}
<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

    @foreach([
        ['Total Reviews', $totalReviews, 'text-gray-900'],
        ['Pending', $pendingReviews, 'text-amber-600'],
        ['Approved', $approvedReviews, 'text-emerald-600'],
        ['Rejected', $rejectedReviews, 'text-red-600'],
    ] as [$label, $count, $color])

        <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/5">
            <p class="text-sm text-gray-500">{{ $label }}</p>
            <h3 class="mt-2 text-2xl font-bold {{ $color }}">{{ $count }}</h3>
        </div>

    @endforeach

</div>

<x-common.component-card title="Manage Product Reviews">

    {{-- SEARCH AND FILTERS --}}
    <form method="GET" action="{{ route('admin.reviews.index') }}"
          class="mb-5 flex flex-wrap items-end gap-3">

        <div class="min-w-[220px] flex-1">
            <label class="mb-1 block text-sm font-medium">Search</label>
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Product, customer or review..."
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
            >
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Status</label>
            <select name="status"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">All statuses</option>
                <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                <option value="approved" @selected(request('status') === 'approved')>Approved</option>
                <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Rating</label>
            <select name="rating"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900">
                <option value="">All ratings</option>
                @foreach([5,4,3,2,1] as $rating)
                    <option value="{{ $rating }}" @selected((string) request('rating') === (string) $rating)>
                        {{ $rating }} Stars
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit"
                class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white">
            Filter
        </button>

        <a href="{{ route('admin.reviews.index') }}"
           class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm">
            Reset
        </a>

    </form>

    {{-- STATUS QUICK FILTERS --}}
    <div class="mb-5 flex flex-wrap gap-2">

        @foreach([
            '' => 'All',
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected'
        ] as $key => $label)

            <a href="{{ route('admin.reviews.index', array_merge(request()->except('page'), ['status' => $key])) }}"
               class="rounded-full border px-4 py-1.5 text-sm
               {{ request('status', '') === $key ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900' : 'border-gray-300 text-gray-600 dark:border-gray-700' }}">
                {{ $label }}
            </a>

        @endforeach

    </div>

    {{-- REVIEWS TABLE --}}
    <div class="overflow-x-auto">

        <table class="w-full text-left text-sm">

            <thead>
                <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                    <th class="px-3 py-3">Product</th>
                    <th class="px-3 py-3">Customer</th>
                    <th class="px-3 py-3">Rating</th>
                    <th class="px-3 py-3 min-w-[220px]">Review</th>
                    <th class="px-3 py-3">Status</th>
                    <th class="px-3 py-3">Date</th>
                    <th class="px-3 py-3 text-right">Actions</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">

                @forelse($reviews as $r)

                    <tr class="align-top">

                        {{-- PRODUCT --}}
                        <td class="px-3 py-4">
                            @if($r->product)
                                <a href="{{ route('admin.products.show', $r->product) }}"
                                   class="font-medium text-brand-500 hover:underline">
                                    {{ $r->product->name }}
                                </a>
                            @else
                                <span class="text-gray-400">Product unavailable</span>
                            @endif

                            <div class="mt-1 text-xs text-gray-500">
                                Order #{{ $r->order_id ?? '-' }}
                            </div>
                        </td>

                        {{-- CUSTOMER --}}
                        <td class="px-3 py-4">
                            <div class="font-medium">
                                {{ $r->user?->name ?? 'Deleted customer' }}
                            </div>
                            <div class="mt-1 text-xs text-gray-500">
                                {{ $r->user?->email ?? '' }}
                            </div>
                        </td>

                        {{-- RATING --}}
                        <td class="px-3 py-4 whitespace-nowrap">
                            <span class="text-amber-500">
                                {{ str_repeat('★', max(0, min(5, (int) $r->rating))) }}
                                {{ str_repeat('☆', 5 - max(0, min(5, (int) $r->rating))) }}
                            </span>
                            <div class="mt-1 text-xs text-gray-500">
                                {{ $r->rating }}/5
                            </div>
                        </td>

                        {{-- REVIEW --}}
                        <td class="px-3 py-4">
                            @if($r->title)
                                <div class="mb-1 font-semibold">{{ $r->title }}</div>
                            @endif

                            <p class="max-w-md whitespace-pre-line text-gray-600 dark:text-gray-300">
                                {{ $r->comment }}
                            </p>
                        </td>

                        {{-- STATUS --}}
                        <td class="px-3 py-4">
                            @php
                                $statusClasses = [
                                    'approved' => 'bg-emerald-100 text-emerald-700',
                                    'pending' => 'bg-amber-100 text-amber-700',
                                    'rejected' => 'bg-red-100 text-red-700',
                                ];
                            @endphp

                            <span class="rounded-full px-3 py-1 text-xs font-medium {{ $statusClasses[$r->status] ?? 'bg-gray-100 text-gray-600' }}">
                                {{ ucfirst($r->status ?? 'Unknown') }}
                            </span>
                        </td>

                        {{-- DATE --}}
                        <td class="px-3 py-4 whitespace-nowrap text-gray-500">
                            {{ $r->created_at?->format('d M Y') }}
                        </td>

                        {{-- ACTIONS --}}
                        <td class="px-3 py-4 text-right whitespace-nowrap">

                            @if($r->status !== 'approved')
                                <form method="POST"
                                      action="{{ route('admin.reviews.approve', $r) }}"
                                      class="mb-1 inline-block">
                                    @csrf
                                    <button type="submit"
                                            class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700">
                                        Approve
                                    </button>
                                </form>
                            @endif

                            @if($r->status !== 'rejected')
                                <form method="POST"
                                      action="{{ route('admin.reviews.reject', $r) }}"
                                      class="mb-1 inline-block">
                                    @csrf
                                    <button type="submit"
                                            class="rounded-lg bg-gray-200 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-300">
                                        Reject
                                    </button>
                                </form>
                            @endif

                            <form method="POST"
                                  action="{{ route('admin.reviews.destroy', $r) }}"
                                  class="inline-block"
                                  onsubmit="return confirm('Permanently delete this review? This cannot be undone.')">
                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                        class="rounded-lg bg-red-100 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-200">
                                    Delete
                                </button>
                            </form>

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="7" class="px-3 py-10 text-center text-gray-500">
                            No reviews found. Try changing your filters.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    <div class="mt-5">
        {{ $reviews->links() }}
    </div>

</x-common.component-card>

@endsection
