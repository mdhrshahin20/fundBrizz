<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Billing\BillingCredentials;
use App\Support\PlatformSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The super-admin's billing gateway setup: choose the provider that charges
 * workspaces (Stripe or Paddle) and store each gateway's API credentials in-app.
 * Secrets are encrypted and pushed into Cashier at runtime by
 * {@see BillingCredentials}. Non-secret fields (publishable key, seller id) are
 * shown; secret fields are write-only.
 */
class BillingGatewayController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('admin/billing-gateway', [
            'provider' => BillingCredentials::provider(),
            'stripe' => [
                'key' => PlatformSettings::get('stripe_key', ''),
                'secret_set' => filled(PlatformSettings::get('stripe_secret')),
                'webhook_secret_set' => filled(PlatformSettings::get('stripe_webhook_secret')),
            ],
            'paddle' => [
                'seller_id' => PlatformSettings::get('paddle_seller_id', ''),
                'client_side_token' => PlatformSettings::get('paddle_client_side_token', ''),
                'api_key_set' => filled(PlatformSettings::get('paddle_api_key')),
                'webhook_secret_set' => filled(PlatformSettings::get('paddle_webhook_secret')),
                'sandbox' => PlatformSettings::bool('paddle_sandbox'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'provider' => ['required', Rule::in(['stripe', 'paddle'])],
            'stripe_key' => ['nullable', 'string', 'max:255'],
            'stripe_secret' => ['nullable', 'string', 'max:255'],
            'stripe_webhook_secret' => ['nullable', 'string', 'max:255'],
            'paddle_seller_id' => ['nullable', 'string', 'max:64'],
            'paddle_client_side_token' => ['nullable', 'string', 'max:255'],
            'paddle_api_key' => ['nullable', 'string', 'max:255'],
            'paddle_webhook_secret' => ['nullable', 'string', 'max:255'],
            'paddle_sandbox' => ['required', Rule::in(['0', '1'])],
        ]);

        $put = [
            'billing_provider' => $data['provider'],
            'stripe_key' => $data['stripe_key'],
            'paddle_seller_id' => $data['paddle_seller_id'],
            'paddle_client_side_token' => $data['paddle_client_side_token'],
            'paddle_sandbox' => $data['paddle_sandbox'],
        ];

        // Secrets are only overwritten when a new value is supplied.
        foreach (['stripe_secret', 'stripe_webhook_secret', 'paddle_api_key', 'paddle_webhook_secret'] as $secret) {
            if (filled($data[$secret])) {
                $put[$secret] = Crypt::encryptString($data[$secret]);
            }
        }

        PlatformSettings::put($put);

        Audit::record('billing_gateway.updated', 'settings', $data['provider']);

        return redirect()->route('admin.billing-gateway.show')
            ->with('status', 'Billing gateway saved.');
    }
}
