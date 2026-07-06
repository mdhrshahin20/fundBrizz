<?php

namespace App\Support\Billing;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Support\Carbon;
use Laravel\Cashier\Cashier;
use Throwable;

/**
 * Reconciles a tenant's Stripe subscriptions into the local Cashier tables and
 * maps the active subscription's price back to our Plan (setting tenant.plan_id).
 *
 * The Stripe Checkout success redirect can beat the webhook, and the platform
 * may not have a webhook configured at all, so this pulls straight from the
 * Stripe API on return — the billing page then shows the new plan immediately.
 */
class StripeSync
{
    public function __construct(private PlatformInvoiceRecorder $invoices) {}

    /**
     * Pull the tenant's subscriptions AND invoices from Stripe, upsert them
     * locally, sync the current plan, and record invoices into the platform
     * ledger. Never throws — billing pages must still render on error.
     */
    public function reconcile(Tenant $tenant): void
    {
        if (blank($tenant->stripe_id)) {
            return;
        }

        try {
            $subscriptions = Cashier::stripe()->subscriptions->all([
                'customer' => $tenant->stripe_id,
                'status' => 'all',
                'limit' => 5,
            ])->toArray();

            foreach (($subscriptions['data'] ?? []) as $subscription) {
                if (is_array($subscription)) {
                    $this->syncSubscription($tenant, $subscription);
                }
            }

            $this->refreshPlanId($tenant);

            // Record the workspace's Stripe invoices into the platform ledger so
            // they appear even without a configured webhook.
            $invoices = Cashier::stripe()->invoices->all([
                'customer' => $tenant->stripe_id,
                'limit' => 24,
            ])->toArray();

            foreach (($invoices['data'] ?? []) as $invoice) {
                if (is_array($invoice)) {
                    $this->invoices->record($invoice, ($invoice['status'] ?? null) === 'paid', $tenant->getKey());
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Point tenant.plan_id at the plan whose Stripe price matches the tenant's
     * current subscription (called from the webhook once Cashier has synced).
     */
    public function refreshPlanId(Tenant $tenant): void
    {
        $subscription = $tenant->subscription('default');

        if ($subscription === null) {
            return;
        }

        // Match on the legacy primary id or any per-period gateway price id.
        $plan = Plan::all()->first(
            fn (Plan $plan): bool => $plan->matchesGatewayPrice($subscription->stripe_price)
        );

        if ($plan !== null) {
            $tenant->forceFill(['plan_id' => $plan->id])->save();
        }
    }

    /**
     * @param  array<string, mixed>  $stripe
     */
    private function syncSubscription(Tenant $tenant, array $stripe): void
    {
        $stripeId = $stripe['id'] ?? null;

        if (! is_string($stripeId)) {
            return;
        }

        $items = is_array($stripe['items']['data'] ?? null) ? $stripe['items']['data'] : [];
        $first = is_array($items[0] ?? null) ? $items[0] : [];
        $priceId = $first['price']['id'] ?? null;
        $status = is_string($stripe['status'] ?? null) ? $stripe['status'] : 'active';

        $subscription = Subscription::query()->updateOrCreate(
            ['stripe_id' => $stripeId],
            [
                'tenant_id' => $tenant->getKey(),
                'type' => 'default',
                'stripe_status' => $status,
                'stripe_price' => is_string($priceId) ? $priceId : null,
                'quantity' => (int) ($first['quantity'] ?? 1),
                'trial_ends_at' => ! empty($stripe['trial_end'])
                    ? Carbon::createFromTimestamp((int) $stripe['trial_end'])
                    : null,
                'ends_at' => $this->endsAt($stripe, $status),
            ],
        );

        foreach ($items as $item) {
            if (! is_array($item) || ! is_string($item['id'] ?? null)) {
                continue;
            }

            $subscription->items()->updateOrCreate(
                ['stripe_id' => $item['id']],
                [
                    'stripe_product' => (string) ($item['price']['product'] ?? ''),
                    'stripe_price' => (string) ($item['price']['id'] ?? ''),
                    'quantity' => (int) ($item['quantity'] ?? 1),
                ],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $stripe
     */
    private function endsAt(array $stripe, string $status): ?Carbon
    {
        if (! empty($stripe['cancel_at_period_end']) && ! empty($stripe['current_period_end'])) {
            return Carbon::createFromTimestamp((int) $stripe['current_period_end']);
        }

        return $status === 'canceled' ? Carbon::now() : null;
    }
}
