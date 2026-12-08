@php
    $admin = auth()->user();
    $initial = strtoupper(mb_substr($admin?->name ?? 'A', 0, 1));
@endphp

<x-ui.dropdown-menu>
    <x-ui.dropdown-menu.trigger class="dropdown-toggle flex items-center text-gray-700 dark:text-gray-400">
        <span class="me-3 flex h-11 w-11 items-center justify-center overflow-hidden rounded-lg bg-brand-500 text-base font-bold text-white">
            {{ $initial }}
        </span>

        <span class="me-1 block text-sm font-medium">{{ $admin?->name ?? 'Admin' }}</span>

        <x-svg.chevron-down class="size-5 text-gray-500 duration-200 dark:text-gray-400" x-bind:class="open ? 'rotate-180' : 'rotate-0'" />
    </x-ui.dropdown-menu.trigger>

    <x-ui.dropdown-menu.content align="end" :side-offset="12" class="w-65 p-3">
        <div class="px-3 py-2">
            <span class="block text-sm font-medium text-gray-700 dark:text-gray-400">{{ $admin?->name ?? 'Admin' }}</span>
            <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">{{ $admin?->email ?? '' }}</span>
            @if($admin?->phone)
                <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">+91 {{ $admin->phone }}</span>
            @endif
        </div>

        <x-ui.dropdown-menu.separator />

        <x-ui.dropdown-menu.item to="/profile">
            <x-svg.user-circle class="size-6" />
            {{ __('userDropdown.editProfile') }}
        </x-ui.dropdown-menu.item>

        <x-ui.dropdown-menu.item to="/profile">
            <x-svg.gear class="size-6" />
            {{ __('userDropdown.accountSettings') }}
        </x-ui.dropdown-menu.item>

        <x-ui.dropdown-menu.separator />

        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>
        <x-ui.dropdown-menu.item variant="destructive" x-on:click.capture="document.getElementById('logout-form').submit()">
            <x-svg.log-out />
            {{ __('userDropdown.signOut') }}
        </x-ui.dropdown-menu.item>
    </x-ui.dropdown-menu.content>
</x-ui.dropdown-menu>