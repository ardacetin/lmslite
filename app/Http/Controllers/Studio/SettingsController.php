<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Services\PointsService;
use App\Support\Brand;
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
            'accessibility_widget' => ['boolean'],
            'certificate_signatory' => ['nullable', 'string', 'max:100'],
            'certificate_signatory_title' => ['nullable', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'logo_dark' => ['nullable', 'image', 'max:2048'],
            'remove_logo_dark' => ['nullable', 'boolean'],
            'logo_show_name' => ['boolean'],
            'favicon' => ['nullable', 'file', 'mimes:png,ico,jpg,jpeg,webp', 'max:512'],
            'remove_favicon' => ['nullable', 'boolean'],
            'brand_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'points_enabled' => ['boolean'],
            ...collect(PointsService::SETTINGS)->mapWithKeys(fn ($key) => [$key => ['sometimes', 'required', 'integer', 'min:0', 'max:10000']])->all(),
        ]);

        // Uploaded images replace the old file; "remove" deletes it.
        foreach (['logo' => 'remove_logo', 'logo_dark' => 'remove_logo_dark', 'favicon' => 'remove_favicon'] as $field => $remove) {
            $current = $settings->get($field);
            if ($request->boolean($remove) && $current) {
                Storage::disk('public')->delete($current);
                $data[$field] = null;
            } elseif ($request->hasFile($field)) {
                if ($current) {
                    Storage::disk('public')->delete($current);
                }
                $data[$field] = $request->file($field)->store('branding', 'public');
            } else {
                unset($data[$field]);
            }
            unset($data[$remove]);
        }

        if (array_key_exists('brand_color', $data)) {
            $color = strtolower((string) $data['brand_color']);
            $data['brand_color'] = Brand::isHex($color) && $color !== Brand::DEFAULT ? $color : null;
        }

        $settings->set($data);

        return back()->with('success', __('Settings saved.'));
    }
}
