<x-ui.card {{ $attributes->merge(['class' => 'relative overflow-hidden border border-gray-200 p-5 sm:p-6 lg:p-7 dark:border-gray-700']) }}>
    <x-ui.dialog>
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-base font-semibold text-gray-800 sm:text-lg dark:text-white/90">
                Admin Profile
            </h2>
            <x-ui.button type="button" variant="outline" size="sm" class="h-9 gap-2 px-3.5" @click="show()">
                <x-svg.pencil class="size-4.5" />
                <span>Edit</span>
            </x-ui.button>
        </div>

        <div class="mt-6 flex items-center gap-4 sm:gap-5">
            <div class="flex size-16 shrink-0 items-center justify-center rounded-full bg-brand-500 text-xl font-semibold leading-none text-white sm:size-20 sm:text-2xl">
                <span class="leading-none">{{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
            </div>
            <div>
                <h3 class="text-base font-semibold text-gray-800 sm:text-lg dark:text-white/90">{{ auth()->user()->name }}</h3>
                <p class="text-xs text-gray-500 sm:text-sm dark:text-gray-400">Admin • Your Store</p>
            </div>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-6 border-t border-gray-100 pt-6 sm:grid-cols-3 dark:border-gray-800">
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Name</p>
                <p class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">{{ auth()->user()->name }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Email address</p>
                <p class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">{{ auth()->user()->email }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Phone</p>
                <p class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">{{ auth()->user()->phone ?: '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Role</p>
                <p class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">Admin</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Status</p>
                <p class="mt-1"><span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">Active</span></p>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Joined On</p>
                <p class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">{{ auth()->user()->created_at?->format('d M Y') ?? '—' }}</p>
            </div>
        </div>

        <x-main.profile.personal-information.edit-dialog />
    </x-ui.dialog>
</x-ui.card>