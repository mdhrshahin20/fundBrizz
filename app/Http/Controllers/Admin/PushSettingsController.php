<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PlatformSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Inertia\Response;
use Minishlink\WebPush\VAPID;

/**
 * Platform-wide web-push (VAPID) configuration. Keys are generated once and
 * shared by every tenant; the private key is stored encrypted and never echoed.
 */
class PushSettingsController extends Controller
{
    public function edit(): Response
    {
        $privateKey = PlatformSettings::get('vapid_private_key');

        return Inertia::render('admin/push-settings', [
            'settings' => [
                'public_key' => (string) PlatformSettings::get('vapid_public_key'),
                'subject' => (string) PlatformSettings::get('vapid_subject'),
                'has_private_key' => is_string($privateKey) && $privateKey !== '',
            ],
        ]);
    }

    /**
     * Generate a fresh VAPID key pair (replacing any existing one).
     */
    public function generate(): RedirectResponse
    {
        $keys = VAPID::createVapidKeys();

        PlatformSettings::put([
            'vapid_public_key' => $keys['publicKey'],
            'vapid_private_key' => Crypt::encryptString($keys['privateKey']),
        ]);

        return back()->with('status', 'New VAPID keys generated. Existing subscriptions remain valid.');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
        ]);

        PlatformSettings::put(['vapid_subject' => $data['subject']]);

        return back()->with('status', 'Push settings saved.');
    }
}
