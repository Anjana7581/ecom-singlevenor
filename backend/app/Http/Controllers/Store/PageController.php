<?php
namespace App\Http\Controllers\Store;
use App\Http\Controllers\Controller;
use App\Models\Setting;
class PageController extends Controller
{
    public function contact()
    {
        $setting = Setting::orderByDesc('id')->first();
        return view('store.contact', compact('setting'));
    }
    public function show($slug)
    {
        $setting = Setting::orderByDesc('id')->first();
        $map = [
            'about' => ['About Us', $setting?->about_page],
            'privacy' => ['Privacy Policy', $setting?->privacy_page],
            'terms' => ['Terms & Conditions', $setting?->terms_page],
            'shipping' => ['Shipping Policy', $setting?->shipping_page],
            'returns' => ['Returns & Refund Policy', $setting?->returns_page],
        ];
        abort_if(!isset($map[$slug]), 404);
        return view('store.page', [
            'title' => $map[$slug][0],
            'content' => $map[$slug][1] ?: 'Content coming soon.',
            'setting' => $setting,
        ]);
    }
}