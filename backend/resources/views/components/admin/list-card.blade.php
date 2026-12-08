@props(['createUrl' => null, 'createLabel' => 'Add New', 'search' => 'Search...'])

<div class="rounded-xl border border-gray-200 bg-white dark:border-white/5 dark:bg-white/3">
    <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <form method="GET" class="flex w-full flex-col gap-2 sm:max-w-xl sm:flex-row">
            {{ $filters ?? '' }}
            <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ $search }}"
                class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-4 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
            <button type="submit"
                class="h-10 rounded-lg border border-gray-300 px-4 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">
                Search
            </button>
        </form>

        @if ($createUrl)
            <a href="{{ $createUrl }}"
                class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600">
                + {{ $createLabel }}
            </a>
        @endif
    </div>

    <div class="max-w-full overflow-x-auto border-t border-gray-100 dark:border-white/5">
        {{ $slot }}
    </div>
</div>