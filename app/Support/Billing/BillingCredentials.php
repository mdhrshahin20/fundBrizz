<?php

namespace App\Support\Billing;

use App\Support\PlatformSettings;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Bridges the super-admin's in-app billing gateway settings into Laravel Cashier's
 * runtime config. Secrets are stored encrypted in `system_settings`; on boot we
 * decrypt them and override `config('cashier.*')` so both Stripe and Paddle use
 * the operator-entered keys instead of environment variables.
 */
class BillingCredentials
{
    /**
     * Which gateway the platform bills workspaces through.
     */
    public static function provider(): string
    {
        return PlatformSettings::get('billing_provider', 'stripe') ?? 'stripe';
    }

    /**
     * Push the stored gateway credentials into Cashier's config. Values that are
     * not set are left untouched so environment defaults still apply. Safe to call
     * before the settings table exists (e.g. during migrations).
     */
    public static function apply(): void
    {
        try {
            $set = [];

            self::plain('stripe_key', 'cashier.key', $set);
            self::secret('stripe_secret', 'cashier.secret', $set);
            self::secret('stripe_webhook_secret', 'cashier.webhook.secret', $set);

            self::plain('paddle_seller_id', 'cashier.seller_id', $set);
            self::plain('paddle_client_side_token', 'cashier.client_side_token', $set);
            self::secret('paddle_api_key', 'cashier.api_key', $set);
            self::secret('paddle_webhook_secret', 'cashier.webhook_secret', $set);

            if (PlatformSettings::get('paddle_sandbox') !== null) {
                $set['cashier.sandbox'] = PlatformSettings::bool('paddle_sandbox');
            }

            if ($set !== []) {
                config($set);
            }
        } catch (Throwable) {
            // No settings table yet, or decryption failed — fall back to env.
        }
    }

    /**
     * Configuration status for the settings UI.
     *
     * @return array{provider: string, stripe_configured: bool, paddle_configured: bool, paddle_sandbox: bool}
     */
    public static function status(): array
    {
        return [
            'provider' => self::provider(),
            'stripe_configured' => filled(PlatformSettings::get('stripe_secret')),
            'paddle_configured' => filled(PlatformSettings::get('paddle_api_key'))
                && filled(PlatformSettings::get('paddle_seller_id')),
            'paddle_sandbox' => PlatformSettings::bool('paddle_sandbox'),
        ];
    }

    /**
     * @param  array<string, mixed>  $set
     */
    private static function plain(string $key, string $config, array &$set): void
    {
        $value = PlatformSettings::get($key);

        if (filled($value)) {
            $set[$config] = $value;
        }
    }

    /**
     * @param  array<string, mixed>  $set
     */
    private static function secret(string $key, string $config, array &$set): void
    {
        $value = PlatformSettings::get($key);

        if (filled($value)) {
            $set[$config] = Crypt::decryptString($value);
        }
    }
}
