<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function edit(Settings $settings)
    {
        return view('studio.settings.edit', ['values' => $settings->all()]);
    }

    public function update(Request $request, Settings $settings)
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:100'],
            'site_tagline' => ['nullable', 'string', 'max:255'],
            'site_url' => ['nullable', 'url', 'max:255'],
            'contact_email' => ['nullable', 'email'],
            'default_locale' => ['required', Rule::in(SetLocale::SUPPORTED)],
            'allow_signup' => ['boolean'],
            'allow_guest_access' => ['boolean'],
            'require_email_verification' => ['boolean'],
            'show_batches' => ['boolean'],
            'show_programs' => ['boolean'],
            'show_certificates' => ['boolean'],
            'show_blog' => ['boolean'],
            'certificate_signatory' => ['nullable', 'string', 'max:100'],
            'certificate_signatory_title' => ['nullable', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'max:1024'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $current = $settings->get('logo');
        if ($request->boolean('remove_logo') && $current) {
            Storage::disk('public')->delete($current);
            $data['logo'] = null;
        } elseif ($request->hasFile('logo')) {
            if ($current) {
                Storage::disk('public')->delete($current);
            }
            $data['logo'] = $request->file('logo')->store('branding', 'public');
        } else {
            unset($data['logo']);
        }
        unset($data['remove_logo']);

        $settings->set($data);

        return back()->with('success', __('Settings saved.'));
    }
}
