@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb :pageTitle="'Settings'" />
    <x-admin.flash />

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
        @csrf @method('PUT')

        {{-- SITE DETAILS --}}
        <x-common.component-card title="Site Details" class="mb-6">
            <div class="grid gap-5 md:grid-cols-2">
                <x-admin.input name="site_name" label="Site Name" :value="$setting->site_name" required />
                <x-admin.input name="tagline" label="Tagline (optional)" :value="$setting->tagline" placeholder="e.g. Best Electronics in Kerala" />
                <div>
                    <x-admin.input name="logo" label="Logo" type="file" accept="image/*" class="h-auto py-2" />
                    <p class="mt-1 text-xs text-gray-500">PNG with transparent background, about 400 × 120 px.</p>
                    @if($setting->logo)
                        <img src="{{ asset('storage/'.$setting->logo) }}" class="mt-3 h-14 w-auto rounded border bg-white p-1" alt="Logo">
                    @endif
                </div>
            </div>
        </x-common.component-card>

        {{-- CONTACT --}}
        <x-common.component-card title="Contact Details" class="mb-6">
            <div class="grid gap-5 md:grid-cols-2">
                <x-admin.input name="phone" label="Phone Number" :value="$setting->phone" placeholder="+91 98765 43210" />
                <x-admin.input name="whatsapp" label="WA Number" :value="$setting->whatsapp" placeholder="919876543210" />
                <x-admin.input name="email" label="Contact Email" :value="$setting->email" placeholder="info@example.com" />
                <x-admin.input name="address" label="Shop Address" :value="$setting->address" placeholder="Full shop address" />
               <x-admin.input name="location" label="Location" :value="$setting->location" placeholder="Shop address line, City, Kerala, India" />
<x-admin.input name="shop_hours" label="Shop Hours" :value="$setting->shop_hours" placeholder="Mon - Sat · 10:00 AM - 8:00 PM" />
                <div class="md:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium">Google Map Embed Link (optional)</label>
                    <textarea name="map_embed" rows="2" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm dark:border-gray-700 dark:bg-gray-800">{{ old('map_embed', $setting->map_embed) }}</textarea>
                </div>
            </div>
        </x-common.component-card>

        {{-- SOCIAL --}}
        <x-common.component-card title="Social Links" class="mb-6">
            <div class="grid gap-5 md:grid-cols-2">
                <x-admin.input name="instagram" label="Instagram URL" :value="$setting->instagram" placeholder="https://instagram.com/yourstore" />
                <x-admin.input name="facebook" label="Facebook URL" :value="$setting->facebook" placeholder="https://facebook.com/yourstore" />
                <x-admin.input name="youtube" label="YouTube URL" :value="$setting->youtube" placeholder="https://youtube.com/@yourstore" />
                <x-admin.input name="x_link" label="X (Twitter) URL" :value="$setting->x_link" placeholder="https://x.com/yourstore" />
            </div>
        </x-common.component-card>

        {{-- MARQUEE / SCROLLING TEXT — NEW, ONLY THIS CARD ADDED --}}
        <x-common.component-card title="Marquee / Scrolling Text" class="mb-6">
            <p class="mb-4 text-sm text-gray-500">Same text shows in 3 places on Home — Top (black), Middle (white), Bottom (gradient). Each line = one item.</p>
            <div class="grid gap-5">
                <div>
                    <label class="mb-1.5 block text-sm font-medium">Marquee Items (one per line)</label>
                    <textarea name="marquee_text" rows="5" placeholder="FREE SHIPPING ABOVE ₹999&#10;CASH ON DELIVERY&#10;DISPATCH WITHIN 48 HOURS" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm dark:border-gray-700 dark:bg-gray-800">{{ old('marquee_text', $setting->marquee_text) }}</textarea>
                    <p class="mt-2 text-xs text-gray-500">Example: type 3 lines → Home shows same 3 items in all 3 marquee places, only style is different.</p>
                </div>
                @php
                    $marqueePreview = collect(preg_split("/\r\n|\n|\r/", (string) old('marquee_text', $setting->marquee_text ?? '')))->map(fn($l) => trim($l))->filter()->values()->all();
                @endphp
                <div>
                    <label class="mb-1.5 block text-sm font-medium">Saved Preview</label>
                    @if(!empty($marqueePreview))
                        <div class="flex flex-wrap gap-2">
                            @foreach($marqueePreview as $item)
                                <span class="rounded-full bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-800 dark:bg-gray-800 dark:text-white/90">{{ $item }}</span>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-gray-500">— No marquee yet — type above and Save —</p>
                    @endif
                </div>
            </div>
        </x-common.component-card>

        {{-- FOOTER --}}
        <x-common.component-card title="Footer" class="mb-6">
            <div class="grid gap-5">
                <div>
                    <label class="mb-1.5 block text-sm font-medium">Footer About Text</label>
                    <p class="mb-2 text-xs text-gray-500">Shows in storefront footer, under logo.</p>
                    <textarea name="footer_about" rows="3" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm dark:border-gray-700 dark:bg-gray-800">{{ old('footer_about', $setting->footer_about) }}</textarea>
                </div>
                <x-admin.input name="footer_copyright" label="Copyright Text" :value="$setting->footer_copyright" />
                <p class="-mt-3 text-xs text-gray-500">Shows in storefront footer, very bottom bar.</p>
            </div>
        </x-common.component-card>

        {{-- FOOTER PAGES - ADMIN MUST SEE ALL DATA HERE --}}
        <x-common.component-card title="Footer Pages" class="mb-6">
            <p class="mb-4 text-sm text-gray-500">Admin can see all saved data below. Click <b>Detail</b> to see full content in popup.</p>

            <div class="overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-3 font-medium">Page</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium">Saved Content — Full Preview</th>
                            <th class="px-4 py-3 text-right font-medium">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $pages = [
                                'about_page' => 'About Us',
                                'privacy_page' => 'Privacy Policy',
                                'terms_page' => 'Terms & Conditions',
                                'shipping_page' => 'Shipping Policy',
                                'returns_page' => 'Returns & Refund Policy',
                                'contact_page' => 'Contact Page',
                            ];
                        @endphp
                        @foreach($pages as $field => $label)
                            @php $content = trim((string) old($field, $setting->$field)); @endphp
                            <tr class="border-t border-gray-100 align-top dark:border-gray-800">
                                <td class="px-4 py-3 font-medium text-gray-800 dark:text-white/90">{{ $label }}</td>
                                <td class="px-4 py-3">
                                    @if($content !== '')
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-700">Filled</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-700">Empty</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                    {{-- SHOW FULL DATA, not cut to 60 chars --}}
                                    <div class="max-h-28 overflow-y-auto whitespace-pre-wrap pr-2 text- leading-5">{{ $content !== '' ? $content : '— No content yet — click Detail to add —' }}</div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" onclick="document.getElementById('popup-{{ $field }}').style.display='flex'" class="rounded-lg border border-gray-300 px-4 py-1.5 text-sm font-medium hover:bg-gray-50">Detail</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- POPUPS - NO BORDER, ONLY SHADOW --}}
            @foreach($pages as $field => $label)
                <div id="popup-{{ $field }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" style="display:none;" onclick="if(event.target===this){this.style.display='none'}">
                    {{-- NO border here, ONLY shadow-2xl, soft rounded --}}
                    <div class="flex h-full max-h- w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                        <div class="flex shrink-0 items-center justify-between bg-blue-50 px-6 py-4">
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">{{ $label }}</h3>
                                <p class="text-xs text-gray-600">Saved content below. Edit if needed, then click Save.</p>
                            </div>
                            <button type="button" onclick="document.getElementById('popup-{{ $field }}').style.display='none'" class="rounded-lg bg-white px-3 py-1.5 text-sm font-bold text-blue-700 shadow">✕ Close</button>
                        </div>

                        <div class="min-h-0 flex-1 overflow-y-auto bg-white">
                            {{-- DATA SHOWS HERE - if empty, placeholder shows --}}
                            <textarea name="{{ $field }}" class="h-full min-h- w-full resize-none whitespace-pre-wrap border-0 p-6 text- leading-7 text-gray-900 outline-none" placeholder="No content yet — type / paste your {{ $label }} content here...">{{ old($field, $setting->$field) }}</textarea>
                        </div>

                        <div class="flex shrink-0 items-center justify-between bg-blue-50 px-6 py-4">
                            <p class="text-xs text-gray-600">Scroll inside to see full content.</p>
                            <div class="flex gap-3">
                                <button type="button" onclick="document.getElementById('popup-{{ $field }}').style.display='none'" class="rounded-lg bg-white px-6 py-2.5 text-sm font-bold text-gray-800 shadow">Cancel</button>
                                {{-- Save with INLINE style so it can never become invisible white-on-white --}}
                                <button type="submit" style="background:#1d4ed8 !important; color:#ffffff !important; border:2px solid #1e40af; padding:10px 26px; border-radius:8px; font-weight:700; font-size:14px; cursor:pointer;">Save</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </x-common.component-card>

        <div class="flex gap-3">
            <button type="submit" class="rounded-lg bg-brand-500 px-6 py-2.5 text-sm font-medium text-white hover:bg-brand-600">Save All Settings</button>
        </div>
    </form>
@endsection