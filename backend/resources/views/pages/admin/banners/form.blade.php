@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb :pageTitle="$banner->exists ? 'Edit Banner' : 'Add Banner'" />
    <x-admin.flash />

    <x-common.component-card :title="$banner->exists ? 'Edit Banner' : 'Add Banner'">
        <form method="POST" enctype="multipart/form-data"
            action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}">
            @csrf
            @if ($banner->exists) @method('PUT') @endif

            <div class="grid gap-5 md:grid-cols-2">
                <x-admin.select name="position" label="Where to show" placeholder="" :options="$positions" :value="$banner->position ?? 'hero'" required />
                <x-admin.input name="title" label="Title" :value="$banner->title" required />
                <x-admin.input name="subtitle" label="Subtitle (optional)" :value="$banner->subtitle" />
                <x-admin.input name="cta_label" label="Button text (e.g. Shop Now)" :value="$banner->cta_label" />
                <x-admin.input name="cta_url" label="Button link (e.g. /shop?on_sale=1)" :value="$banner->cta_url" />
                <x-admin.input name="sort_order" label="Order (0 shows first)" type="number" min="0" :value="$banner->sort_order" />
                <x-admin.input name="starts_at" label="Show from (optional)" type="datetime-local" :value="$banner->starts_at?->format('Y-m-d\TH:i')" />
                <x-admin.input name="ends_at" label="Show until (optional)" type="datetime-local" :value="$banner->ends_at?->format('Y-m-d\TH:i')" />
                <x-admin.status :value="$banner->is_active" />

                <div>
                    <x-admin.input name="image" label="Image" type="file" accept="image/*" class="h-auto py-2" :required="! $banner->exists" />
                    <p id="ratioHint" class="mt-1 text-xs font-medium text-brand-600"></p>
                    <p class="mt-1 text-xs text-gray-500">Use the size shown above, under 4 MB.</p>
                    @if ($banner->image_url)
                        <img src="{{ $banner->image_url }}" alt="" class="mt-3 h-24 w-auto rounded-lg border border-gray-200 object-cover dark:border-gray-700">
                    @endif
                </div>
            </div>

            <div class="mt-6 flex gap-3">
                <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Save</button>
                <a href="{{ route('admin.banners.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">Cancel</a>
            </div>
        </form>
    </x-common.component-card>

    <script>
        (function () {
            var select = document.querySelector('select[name="position"]');
            var hint = document.getElementById('ratioHint');
            if (!select || !hint) return;

            var ratios = {
                'hero': 'Recommended: 21:9 — 2100 × 900 px',
                'banner': 'Recommended: 5:2 — 2000 × 800 px',
                'split': 'Recommended: 4:3 — 1600 × 1200 px',
                'feature': 'Recommended: 4:3 — 1600 × 1200 px',
            };

            function updateHint() {
                hint.textContent = ratios[select.value] || 'Recommended: 21:9 — 2100 × 900 px';
            }

            select.addEventListener('change', updateHint);
            updateHint();
        })();
    </script>
@endsection