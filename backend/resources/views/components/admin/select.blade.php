@props(['name', 'label', 'options' => [], 'value' => null, 'placeholder' => 'Select', 'required' => false])

<div>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
        {{ $label }} @if ($required)<span class="text-red-500">*</span>@endif
    </label>
    <select id="{{ $name }}" name="{{ $name }}"
        {{ $attributes->merge(['class' => 'h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:focus:border-brand-800']) }}>
        @if ($placeholder !== '')
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $id => $text)
            <option value="{{ $id }}" @selected((string) old($name, $value) === (string) $id)>{{ $text }}</option>
        @endforeach
        {{ $slot }}
    </select>
    @error($name)
        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
    @enderror
</div>