<?php

namespace App\Listeners;

use App\Support\Billing\PlatformInvoiceRecorder;
use Laravel\Cashier\Events\WebhookReceived;

/**
 * Records a platform invoice into the local ledger whenever Stripe reports a
 * subscription invoice as paid or failed. This turns Stripe's billing events
 * into the recognized-revenue figures shown on the Invoices screen.
 *
 * Runs in the central context (Cashier's webhook route) and never touches tenant
 * donation data.
 */
class RecordPlatformInvoiceFromWebhook
{
    public function __construct(private PlatformInvoiceRecorder $recorder) {}

    public function handle(WebhookReceived $event): void
    {
        $type = $event->payload['type'] ?? null;

        if (! in_array($type, ['invoice.paid', 'invoice.payment_failed'], true)) {
            return;
        }

        /** @var array<string, mixed> $invoice */
        $invoice = $event->payload['data']['object'] ?? [];

        $this->recorder->record($invoice, $type === 'invoice.paid');
    }
}
