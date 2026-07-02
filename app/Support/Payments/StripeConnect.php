<?php

namespace App\Support\Payments;

use App\Models\Tenant;
use Laravel\Cashier\Cashier;

/**
 * Manages a tenant's Stripe Connect (Express) account — the account that
 * receives its donation payouts. Kept behind {@see self::enabled()} so the app
 * runs offline; all Stripe calls are isolated here so they can be mocked.
 */
class StripeConnect
{
    /**
     * Whether Stripe (and therefore Connect) is configured.
     */
    public function enabled(): bool
    {
        return filled(config('cashier.secret'));
    }

    /**
     * Ensure the tenant has an Express account and return a hosted onboarding URL
     * to send them to. Creates the account on first use.
     */
    public function createOnboardingLink(Tenant $tenant, string $returnUrl, string $refreshUrl): string
    {
        if (blank($tenant->stripe_connect_id)) {
            $account = Cashier::stripe()->accounts->create([
                'type' => 'express',
                'email' => $tenant->owner_email,
                'business_profile' => ['name' => $tenant->name],
                'capabilities' => [
                    'card_payments' => ['requested' => true],
                    'transfers' => ['requested' => true],
                ],
                'metadata' => ['tenant_id' => (string) $tenant->getTenantKey()],
            ]);

            $tenant->update(['stripe_connect_id' => $account->id]);
        }

        $link = Cashier::stripe()->accountLinks->create([
            'account' => $tenant->stripe_connect_id,
            'return_url' => $returnUrl,
            'refresh_url' => $refreshUrl,
            'type' => 'account_onboarding',
        ]);

        return (string) $link->url;
    }

    /**
     * Pull the latest capability status from Stripe onto the tenant record.
     */
    public function refreshStatus(Tenant $tenant): void
    {
        if (blank($tenant->stripe_connect_id)) {
            return;
        }

        $account = Cashier::stripe()->accounts->retrieve($tenant->stripe_connect_id);

        $tenant->update([
            'stripe_connect_charges_enabled' => (bool) $account->charges_enabled,
            'stripe_connect_details_submitted' => (bool) $account->details_submitted,
        ]);
    }
}
