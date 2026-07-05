<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\PlatformSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform-wide global settings for the super-admin: branding, billing defaults,
 * and the maintenance-mode switch. Stored via {@see PlatformSettings}.
 */
class SettingsController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('admin/settings', [
            'settings' => PlatformSettings::all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'platform_name' => ['required', 'string', 'max:120'],
            'support_email' => ['required', 'email', 'max:190'],
            'default_currency' => ['required', 'string', 'size:3'],
            'default_trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'invoice_prefix' => ['required', 'string', 'max:12'],
            'maintenance_mode' => ['required', Rule::in(['0', '1'])],
        ]);

        $data['default_currency'] = strtolower($data['default_currency']);

        PlatformSettings::put($data);

        Audit::record('settings.updated', 'settings', null, $data);

        return redirect()->route('admin.settings.edit')
            ->with('status', 'Settings saved.');
    }
}
