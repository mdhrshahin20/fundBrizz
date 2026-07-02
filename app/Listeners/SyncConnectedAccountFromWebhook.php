<?php

namespace App\Listeners;

use App\Models\Tenant;
use Laravel\Cashier\Events\WebhookReceived;

/**
 * Keeps a tenant's cached Stripe Connect status in sync with Stripe. Stripe sends
 * `account.updated` whenever a connected account's capabilities change (e.g. the
 * tenant finishes onboarding and charges become enabled).
 */
class SyncConnectedAccountFromWebhook
{
    public function handle(WebhookReceived $event): void
    {
        $payload = $event->payload;

        if (($payload['type'] ?? null) !== 'account.updated') {
            return;
        }

        $account = $payload['data']['object'] ?? [];
        $accountId = $account['id'] ?? null;

        if (blank($accountId)) {
            return;
        }

        $tenant = Tenant::query()->where('stripe_connect_id', $accountId)->first();

        if ($tenant === null) {
            return;
        }

        $tenant->update([
            'stripe_connect_charges_enabled' => (bool) ($account['charges_enabled'] ?? false),
            'stripe_connect_details_submitted' => (bool) ($account['details_submitted'] ?? false),
        ]);
    }
}
