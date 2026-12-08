<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function edit()
    {
        return view('pages.admin.settings.edit', ['setting' => Setting::current()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'site_name'        => 'nullable|string|max:255',
            'tagline'          => 'nullable|string|max:255',
            'logo'             => 'nullable|image|max:2048',
            'phone'            => 'nullable|string|max:50',
            'email'            => 'nullable|email|max:255',
            'address'          => 'nullable|string|max:500',
            'location'         => 'nullable|string|max:500',
            'shop_hours'       => 'nullable|string|max:255',
            'map_embed'        => 'nullable|string',
            'facebook'         => 'nullable|string|max:500',
            'instagram'        => 'nullable|string|max:500',
            'youtube'          => 'nullable|string|max:500',
            'x_link'           => 'nullable|string|max:500',
            'whatsapp'         => 'nullable|string|max:50',
            'footer_about'     => 'nullable|string',
            'footer_copyright' => 'nullable|string|max:500',
            'marquee_text'     => 'nullable|string',
            'about_page'       => 'nullable|string',
            'privacy_page'     => 'nullable|string',
            'terms_page'       => 'nullable|string',
            'shipping_page'    => 'nullable|string',
            'returns_page'     => 'nullable|string',
            'contact_page'     => 'nullable|string',
        ]);

        // SAME row as edit() — never create row 2
        $setting = Setting::current();

        if ($request->hasFile('logo')) {
            if ($setting->logo) Storage::disk('public')->delete($setting->logo);
            $data['logo'] = $request->file('logo')->store('settings', 'public');
        } else {
            unset($data['logo']);
        }

        // Clean WA number: only digits
        if (!empty($data['whatsapp'])) {
            $data['whatsapp'] = preg_replace('/[^0-9]/', '', $data['whatsapp']);
        }

        $setting->fill($data);
        $setting->save();

        return redirect()->route('admin.settings.edit')->with('success', 'Settings saved.');
    }
}