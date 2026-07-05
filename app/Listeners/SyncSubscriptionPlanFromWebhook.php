<?php

namespace App\Listeners;

use App\Models\Tenant;
use App\Support\Billing\StripeSync;
use Laravel\Cashier\Events\WebhookReceived;

/**
 * Keeps tenant.plan_id in sync with the tenant's Stripe subscription. Cashier's
 * own webhook controller has already upserted the local subscription by the time
 * this fires; here we map its price back to our Plan (or clear it on deletion).
 *
 * Runs in the central context (Cashier's webhook route).
 */
class SyncSubscriptionPlanFromWebhook
{
    public function __construct(private StripeSync $stripeSync) {}

    public function handle(WebhookReceived $event): void
    {
        $type = $event->payload['type'] ?? null;

        if (! in_array($type, [
            'customer.subscription.created',
            'customer.subscription.updated',
            'customer.subscription.deleted',
        ], true)) {
            return;
        }

        $customerId = $event->payload['data']['object']['customer'] ?? null;

        if (! is_string($customerId)) {
            return;
        }

        $tenant = Tenant::query()->where('stripe_id', $customerId)->first();

        if ($tenant === null) {
            return;
        }

        if ($type === 'customer.subscription.deleted') {
            $tenant->forceFill(['plan_id' => null])->save();

            return;
        }

        $this->stripeSync->refreshPlanId($tenant);
    }
}
