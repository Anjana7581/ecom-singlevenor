<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BannerController extends Controller
{
    public const POSITIONS = [
        'hero'    => 'Home slider (top)',
        'banner'  => 'Big banner (middle)',
        'split'   => 'Split panels (2 images side by side)',
        'feature' => 'Feature (image + text)',
    ];

    public function index(Request $request)
    {
        $banners = Banner::when($request->q, fn ($q, $s) => $q->where('title', 'like', "%{$s}%"))
            ->orderBy('position')->orderBy('sort_order')->paginate(10)->withQueryString();

        return view('pages.admin.banners.index', ['title' => 'Banners', 'banners' => $banners]);
    }

    public function create()
    {
        return view('pages.admin.banners.form', [
            'title' => 'Add Banner',
            'banner' => new Banner(['is_active' => true, 'sort_order' => 0]),
            'positions' => self::POSITIONS,
        ]);
    }

    public function store(Request $request)
    {
        Banner::create($this->validated($request));

        return redirect()->route('admin.banners.index')->with('success', 'Banner created.');
    }

    public function edit(Banner $banner)
    {
        return view('pages.admin.banners.form', [
            'title' => 'Edit Banner',
            'banner' => $banner,
            'positions' => self::POSITIONS,
        ]);
    }

    public function update(Request $request, Banner $banner)
    {
        $banner->update($this->validated($request, $banner));

        return redirect()->route('admin.banners.index')->with('success', 'Banner updated.');
    }

    public function destroy(Banner $banner)
    {
        if ($banner->image) {
            Storage::disk('public')->delete($banner->image);
        }
        $banner->delete();

        return back()->with('success', 'Banner deleted.');
    }

    private function validated(Request $request, ?Banner $banner = null): array
    {
        $data = $request->validate([
            'position'   => ['required', Rule::in(array_keys(self::POSITIONS))],
            'title'      => ['required', 'string', 'max:255'],
            'subtitle'   => ['nullable', 'string', 'max:500'],
            'cta_label'  => ['nullable', 'string', 'max:40'],
            'cta_url'    => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'starts_at'  => ['nullable', 'date'],
            'ends_at'    => ['nullable', 'date', 'after_or_equal:starts_at'],
            'image'      => [$banner ? 'nullable' : 'required', 'image', 'max:4096'],
        ]);

        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        unset($data['image']);
        if ($request->hasFile('image')) {
            if ($banner?->image) {
                Storage::disk('public')->delete($banner->image);
            }
            $data['image'] = $request->file('image')->store('banners', 'public');
        }

        return $data;
    }
}