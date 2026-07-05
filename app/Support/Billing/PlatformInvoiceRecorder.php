<?php

namespace App\Support\Billing;

use App\Listeners\RecordPlatformInvoiceFromWebhook;
use App\Models\Plan;
use App\Models\PlatformInvoice;
use App\Models\TaxRate;
use App\Support\PlatformSettings;

/**
 * Maps a Stripe invoice (from a webhook payload or the API) into the platform
 * invoice ledger. Shared by {@see RecordPlatformInvoiceFromWebhook}
 * and {@see StripeSync} so a workspace's charges appear whether or not a Stripe
 * webhook is configured.
 */
class PlatformInvoiceRecorder
{
    /**
     * @param  array<string, mixed>  $invoice  A Stripe invoice object as an array.
     */
    public function record(array $invoice, bool $paid, ?string $tenantId = null): void
    {
        $stripeId = $invoice['id'] ?? null;

        if (! is_string($stripeId)) {
            return;
        }

        $priceId = $invoice['lines']['data'][0]['price']['id'] ?? null;
        $plan = is_string($priceId)
            ? Plan::query()->where('stripe_price_id', $priceId)->first()
            : null;

        $subtotal = (int) ($invoice['subtotal'] ?? 0);
        $discount = (int) ($invoice['total_discount_amounts'][0]['amount'] ?? 0);
        $tax = (int) ($invoice['tax'] ?? 0);
        $total = (int) ($invoice['total'] ?? $invoice['amount_paid'] ?? 0);

        // When Stripe Tax is off and Stripe reported no tax, apply the platform's
        // own configured rate (integer-exact) to the taxable amount.
        if ($tax === 0 && ! PlatformSettings::bool('stripe_tax_enabled')) {
            $country = is_string($invoice['customer_address']['country'] ?? null)
                ? $invoice['customer_address']['country']
                : null;
            $rate = TaxRate::forCountry($country);

            if ($rate !== null) {
                $tax = $rate->taxOn($subtotal - $discount);
                $total = $subtotal - $discount + $tax;
            }
        }

        $tenantId ??= is_string($invoice['metadata']['tenant_id'] ?? null)
            ? $invoice['metadata']['tenant_id']
            : null;

        // Keep the original number on updates; only mint a new one on create.
        $number = PlatformInvoice::query()->where('stripe_invoice_id', $stripeId)->value('number')
            ?? PlatformInvoice::nextNumber(PlatformSettings::get('invoice_prefix', 'INV') ?? 'INV');

        PlatformInvoice::query()->updateOrCreate(
            ['stripe_invoice_id' => $stripeId],
            [
                'number' => $number,
                'tenant_id' => $tenantId,
                'plan_id' => $plan?->id,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'total' => $total,
                'currency' => strtolower((string) ($invoice['currency'] ?? 'usd')),
                'status' => $paid ? PlatformInvoice::STATUS_PAID : PlatformInvoice::STATUS_FAILED,
                'paid_at' => $paid ? now() : null,
            ],
        );
    }
}
