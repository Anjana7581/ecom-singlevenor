@extends('layouts.app')

@section('content')
    @php
        $field = 'h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30';
        $label = 'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400';
        $heading = 'md:col-span-2 border-b border-gray-100 pb-2 pt-2 text-sm font-semibold text-gray-800 dark:border-white/5 dark:text-white/90';
        $help = 'mt-1 text-xs text-gray-400';
        $variantData = $product->variants ? $product->variants->map(function ($v) {
            return ['id' => $v->id, 'name' => $v->name, 'stock' => $v->stock, 'image_url' => $v->image_url, 'showMore' => true];
        })->values()->all() : [];
    @endphp

    <x-common.page-breadcrumb :pageTitle="$product->exists ? 'Edit Product' : 'Add Product'" />
    <x-admin.flash />

    <x-common.component-card :title="$product->exists ? 'Edit Product' : 'Add Product'">
        <form method="POST" enctype="multipart/form-data"
            action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
            x-data="{
                categoryId: '{{ old('category_id', $product->category_id) }}',
                subCategoryId: '{{ old('sub_category_id', $product->sub_category_id) }}',
                subs: @js($subCategories),
                get filtered() { return this.subs.filter(s => String(s.category_id) === String(this.categoryId)); },
                colors: @js(array_values(old('colors', $product->colors ?? []))),
                colorInput: '',
                addColor() {
                    const v = this.colorInput.trim().replace(/,$/, '');
                    if (v && !this.colors.includes(v)) { this.colors.push(v); }
                    this.colorInput = '';
                },
                specs: @js(array_values(old('specs', $product->specifications ?? [])))
            }">
            @csrf
            @if ($product->exists)
                @method('PUT')
            @endif

            <div class="grid gap-5 md:grid-cols-2">

                {{-- BASIC INFORMATION --}}
                <div class="{{ $heading }}">Basic information</div>

                <x-admin.input name="name" label="Product Name" :value="$product->name" required />
                <x-admin.input name="sku" label="SKU" :value="$product->sku" required />

                <x-admin.select name="category_id" label="Category" :options="$categories" :value="$product->category_id" required
                    x-model="categoryId" x-on:change="subCategoryId = ''" />

                <x-admin.select name="sub_category_id" label="Sub Category" placeholder="None" x-model="subCategoryId">
                    <template x-for="s in filtered" :key="s.id">
                        <option :value="s.id" x-text="s.name" :selected="String(s.id) === String(subCategoryId)"></option>
                    </template>
                </x-admin.select>

                <x-admin.select name="brand_id" label="Brand" placeholder="None" :options="$brands" :value="$product->brand_id" />
                <x-admin.status :value="$product->is_active" />

                {{-- PRICE & STOCK --}}
                <div class="{{ $heading }}">Price &amp; stock</div>

                <x-admin.input name="price" label="Price (₹)" type="number" step="0.01" min="0" :value="$product->price" required />
                <x-admin.input name="sale_price" label="Offer / Sale Price (₹)" type="number" step="0.01" min="0" :value="$product->sale_price" />

                <x-admin.input name="stock" label="Stock (total units available)" type="number" min="0" :value="$product->stock" required />
                <x-admin.select name="unit" label="Unit" placeholder="" :options="\App\Models\Product::UNITS" :value="$product->unit ?: 'pcs'" required />

                {{-- DETAILS --}}
                <div class="{{ $heading }}">Product details</div>

                <x-admin.input name="warranty" label="Warranty" :value="$product->warranty" placeholder="e.g. 6 months" />

                <div>
                    <x-admin.input name="badge" label="Badge text (shown on the product card)" :value="$product->badge" placeholder="e.g. Restocked, Hot, Offer" maxlength="30" />
                </div>

                {{-- COLOUR VARIANTS --}}
                <div class="md:col-span-2">
                    <label class="{{ $label }}">Colour variants (optional)</label>
                    <p class="{{ $help }}">Add every colour the customer can choose. Each colour needs its own stock number. Photo is optional (empty = Main Image). Total stock above is calculated automatically from the colours. Customers must pick a colour, and the admin sees the exact colour on every order.</p>

                    <div x-data="{ variants: @js($variantData) }">
                        <template x-for="(v, i) in variants" :key="i">
                            <div class="mb-3 rounded-lg border border-gray-100 p-3 dark:border-white/5">
                                <div class="flex items-center gap-3">
                                    <input type="hidden" :name="`variants[${i}][id]`" x-model="v.id">
                                    <input type="text" :name="`variants[${i}][name]`" x-model="v.name" placeholder="Colour e.g. Black" class="h-11 flex-1 rounded-lg border border-gray-300 px-3 text-sm dark:border-gray-700 dark:bg-gray-900" />

                                    <button type="button" x-on:click="variants.splice(i, 1)" class="text-red-500 text-xl leading-none">&times;</button>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-3">
                                    <input type="number" :name="`variants[${i}][stock]`" x-model="v.stock" min="0" required placeholder="Stock for this colour" class="h-11 w-64 rounded-lg border border-gray-300 px-3 text-sm dark:border-gray-700 dark:bg-gray-900" />
                                    <input type="file" :name="`variant_images[${i}]`" accept="image/*" class="h-11 rounded-lg border border-gray-300 px-3 text-sm dark:border-gray-700" />

                                    <template x-if="v.image_url">
                                        <div class="flex h-20 w-20 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-white p-1 dark:border-gray-700">
                                            <img :src="v.image_url" class="max-h-full max-w-full object-contain">
                                        </div>
                                    </template>

                                    <span class="text-xs text-gray-400">Photo empty = use Main Image</span>
                                </div>
                            </div>
                        </template>

                        <button type="button" x-on:click="variants.push({id:'', name:'', stock:'', image_url:'', showMore:true})"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">+ Add colour</button>
                    </div>
                </div>

                {{-- SPECIFICATIONS --}}
                <div class="md:col-span-2">
                    <label class="{{ $label }}">Specifications</label>

                    <div class="space-y-3">
                        <template x-for="(row, i) in specs" :key="i">
                            <div class="flex gap-3">
                                <input type="text" :name="`specs[${i}][label]`" x-model="row.label" placeholder="e.g. Display" class="{{ $field }}" />
                                <input type="text" :name="`specs[${i}][value]`" x-model="row.value" placeholder="e.g. 1.77 inch" class="{{ $field }}" />

                                <button type="button" x-on:click="specs.splice(i, 1)"
                                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-400 hover:border-red-300 hover:text-red-500 dark:border-gray-700"
                                    aria-label="Remove row">&times;</button>
                            </div>
                        </template>
                    </div>

                    <button type="button" x-on:click="specs.push({ label: '', value: '' })"
                        class="mt-3 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">
                        + Add specification
                    </button>
                </div>

                {{-- IMAGES --}}
                <div class="{{ $heading }}">Images</div>

                <div>
                    <x-admin.input name="image" label="Main Image" type="file" accept="image/*" class="h-auto py-2" />

                    @if ($product->image_url)
                        <div class="mt-2 flex h-20 w-20 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-white p-1 dark:border-gray-700">
                            <img src="{{ $product->image_url }}" alt="" class="max-h-full max-w-full object-contain">
                        </div>
                    @endif
                </div>

                <div>
                    <label class="{{ $label }}">More images (gallery)</label>

                    <input type="file" name="gallery[]" multiple accept="image/*"
                        class="{{ $field }} h-auto py-2" />

                    <p class="{{ $help }}">Select up to 8 images at once.</p>

                    @if ($product->exists && $product->gallery)
                        <div class="mt-3 flex flex-wrap gap-4" id="product-gallery">

                            @foreach ($product->gallery as $path)
                                <div class="relative w-24 rounded-lg border border-gray-200 bg-white p-1 dark:border-gray-700 dark:bg-gray-900"
                                    data-gallery-item>

                                  <button
    type="button"
    data-gallery-delete
    data-delete-url="{{ route('admin.products.gallery.destroy', $product) }}"
    data-image-path="{{ $path }}"
    title="Delete image"
    class="absolute top-1 right-1 z-10 flex h-8 w-8 items-center justify-center rounded-full bg-white shadow hover:bg-red-50">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
</button>

                                    <div class="flex h-20 w-full items-center justify-center overflow-hidden rounded-lg">
                                        <img
                                            src="{{ asset('storage/' . $path) }}"
                                            alt="Gallery image"
                                            class="max-h-full max-w-full object-contain">
                                    </div>

                                </div>
                            @endforeach

                        </div>
                    @endif
                </div>

                {{-- DESCRIPTION --}}
                <div class="{{ $heading }}">Description</div>

                <div class="md:col-span-2">
                    <textarea id="description" name="description" rows="5"
                        class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">{{ old('description', $product->description) }}</textarea>

                    @error('description')
                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6 flex gap-3">
                <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Save</button>

                <a href="{{ route('admin.products.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5">Cancel</a>
            </div>
        </form>
    </x-common.component-card>

    {{-- GALLERY IMAGE DELETE --}}
    <script>
        document.addEventListener('click', async function (event) {
            const button = event.target.closest('[data-gallery-delete]');

            if (!button) {
                return;
            }

            if (!confirm('Are you sure you want to delete this gallery image?')) {
                return;
            }

            const deleteUrl = button.dataset.deleteUrl;
            const imagePath = button.dataset.imagePath;

            button.disabled = true;

            try {
                const response = await fetch(deleteUrl, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        path: imagePath
                    })
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Unable to delete image.');
                }

                button.closest('[data-gallery-item]').remove();

            } catch (error) {
                alert(error.message || 'Something went wrong.');
                button.disabled = false;
            }
        });
    </script>
@endsection