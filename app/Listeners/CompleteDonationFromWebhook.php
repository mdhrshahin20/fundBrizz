<?php

namespace App\Listeners;

use App\Models\Donation;
use App\Models\Tenant;
use Laravel\Cashier\Events\WebhookReceived;

/**
 * Completes a pending donation when Stripe reports its Checkout session as paid.
 * This is the authoritative confirmation (the browser-return flow is a best-effort
 * shortcut). Cashier dispatches {@see WebhookReceived} for every Stripe event on
 * its webhook route; we act only on `checkout.session.completed`.
 *
 * Donations live in per-tenant databases, so we re-enter the originating tenant's
 * context (carried in the session metadata) before touching the record.
 */
class CompleteDonationFromWebhook
{
    public function handle(WebhookReceived $event): void
    {
        $payload = $event->payload;

        if (($payload['type'] ?? null) !== 'checkout.session.completed') {
            return;
        }

        $session = $payload['data']['object'] ?? [];

        if (($session['payment_status'] ?? null) !== 'paid') {
            return;
        }

        $metadata = $session['metadata'] ?? [];
        $donationId = $metadata['donation_id'] ?? null;
        $tenantId = $metadata['tenant_id'] ?? null;

        if (blank($donationId) || blank($tenantId)) {
            return;
        }

        $tenant = Tenant::query()->whereKey($tenantId)->first();

        if ($tenant === null) {
            return;
        }

        // Run inside the tenant DB, then restore the previous (central) context.
        $tenant->run(function () use ($donationId): void {
            $donation = Donation::query()->whereKey($donationId)->first();

            if ($donation !== null && $donation->status === Donation::STATUS_PENDING) {
                $donation->update(['status' => Donation::STATUS_COMPLETED]);
            }
        });
    }
}
