<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\PlatformSettings;
use App\Support\Regions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform-wide global settings for the super-admin: branding + logo, regional
 * defaults, trial defaults, analytics keys, and the maintenance-mode switch.
 * Email transport + templates live on the Email settings sub-page. Stored via
 * {@see PlatformSettings}.
 */
class SettingsController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('admin/settings', [
            'settings' => PlatformSettings::all(),
            'logoUrl' => $this->logoUrl(),
            'currencies' => Regions::currencies(),
            'timezones' => Regions::timezones(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'platform_name' => ['required', 'string', 'max:120'],
            'support_email' => ['required', 'email', 'max:190'],
            'default_currency' => ['required', 'string', 'size:3'],
            'default_timezone' => ['required', 'string', 'timezone'],
            'default_trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'trial_reminder_days' => ['nullable', 'string', 'max:40', 'regex:/^\s*\d+(\s*,\s*\d+)*\s*$/'],
            'invoice_prefix' => ['required', 'string', 'max:12'],
            'google_analytics_id' => ['nullable', 'string', 'max:40'],
            'facebook_pixel_id' => ['nullable', 'string', 'max:40'],
            'maintenance_mode' => ['required', Rule::in(['0', '1'])],
        ]);

        $data['trial_reminder_days'] = trim((string) ($data['trial_reminder_days'] ?? '3,1'));
        $data['default_currency'] = strtolower($data['default_currency']);

        PlatformSettings::put($data);

        Audit::record('settings.updated', 'settings', null, $data);

        return redirect()->route('admin.settings.edit')
            ->with('status', 'Settings saved.');
    }

    /**
     * Upload the platform logo (stored on the public disk; the path is saved in
     * settings). Replaces any existing logo.
     */
    public function uploadLogo(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => ['required', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048'],
        ]);

        $path = $request->file('logo')?->store('platform', 'public');

        if (! is_string($path)) {
            return back()->withErrors(['logo' => 'The logo could not be stored.']);
        }

        if (filled($old = PlatformSettings::get('platform_logo'))) {
            Storage::disk('public')->delete($old);
        }

        PlatformSettings::put(['platform_logo' => $path]);
        Audit::record('settings.logo_updated', 'settings');

        return back()->with('status', 'Logo updated.');
    }

    private function logoUrl(): ?string
    {
        $path = PlatformSettings::get('platform_logo');

        return filled($path) ? Storage::disk('public')->url($path) : null;
    }
}
