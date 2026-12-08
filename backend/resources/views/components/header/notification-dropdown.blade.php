@php
    $notifications = \App\Models\AdminNotification::latest()->take(20)->get();
    $unread = \App\Models\AdminNotification::where('is_read', false)->count();
@endphp

<div class="contents" x-data="{ notifying: {{ $unread > 0 ? 'true' : 'false' }} }">
    <x-ui.dropdown-menu>
        <x-ui.dropdown-menu.trigger as-child>
            <x-ui.button variant="outline" size="icon-lg" class="relative" aria-label="Toggle notifications">
                @if($unread > 0)
                <span class="absolute end-0 -top-0.5 z-10 flex h-5 w-5 items-center justify-center rounded-full bg-orange-400 text- font-bold text-white">
                    {{ $unread > 9 ? '9+' : $unread }}
                </span>
                @endif
                <x-svg.bell class="size-auto!" />
            </x-ui.button>
        </x-ui.dropdown-menu.trigger>

        <x-ui.dropdown-menu.content align="end" :side-offset="12" class="w-87.5 overflow-hidden p-3 sm:w-90.25 dark:bg-[#1E2635]">
            <div class="flex items-center justify-between pb-3">
                <h5 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Notifications</h5>
                <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                    @csrf
                    <button class="text-xs font-medium text-brand-500">Mark all read</button>
                </form>
            </div>

            <x-ui.dropdown-menu.separator class="my-0" />

            <div class="h-96 overflow-y-auto overflow-x-hidden custom-scrollbar">
                <div class="flex flex-col pe-2">
                    @forelse ($notifications as $item)
                        <a href="{{ route('admin.notifications.read', $item->id) }}" class="flex items-start gap-3 rounded-lg p-3 hover:bg-gray-100 dark:hover:bg-white/5 {{ $item->is_read ? '' : 'bg-brand-50/50 dark:bg-brand-500/5' }}">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gray-100 text-lg dark:bg-white/10">{{ $item->icon() }}</span>
                            <span class="block flex-1 text-start">
                                <span class="mb-1 block text-sm font-medium text-gray-800 dark:text-white/90">{{ $item->title }}</span>
                                <span class="block text-sm text-gray-500 dark:text-gray-400">{{ $item->message }}</span>
                                <span class="mt-1 block text-xs text-gray-400">{{ $item->created_at->diffForHumans() }}</span>
                            </span>
                            @if(!$item->is_read)
                                <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-brand-500"></span>
                            @endif
                        </a>
                        <x-ui.dropdown-menu.separator class="my-0.5 bg-gray-100 last-of-type:hidden dark:bg-gray-700" />
                    @empty
                        <p class="p-6 text-center text-sm text-gray-500">No notifications yet.</p>
                    @endforelse
                </div>
            </div>

            <x-ui.button as="a" href="{{ route('admin.notifications.index') }}" variant="outline" size="default" class="mt-3 w-full">
                View All
            </x-ui.button>
        </x-ui.dropdown-menu.content>
    </x-ui.dropdown-menu>
</div>