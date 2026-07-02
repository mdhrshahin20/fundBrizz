<?php

namespace App\Support\Payments;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\PaymentGateway;
use Laravel\Cashier\Cashier;
use Stripe\StripeClient;

/**
 * Bridges a public donation to Stripe Checkout. Kept behind {@see self::enabled()}
 * so the app works fully offline (no gateway configured) by falling back to demo
 * mode in the controller.
 *
 * Each tenant configures ONE of two modes (see {@see PaymentGateway}):
 *  - "keys":    the tenant's OWN Stripe secret key charges their account directly.
 *  - "connect": the platform account charges and routes funds to the tenant's
 *               connected account (destination charge) with an optional fee.
 */
class DonationCheckout
{
    /**
     * Whether the current tenant has an active, usable donation gateway.
     */
    public function enabled(): bool
    {
        $gateway = PaymentGateway::current();

        if ($gateway->usesOwnKeys()) {
            return true;
        }

        return $gateway->usesConnect() && tenant()->connectReady();
    }

    /**
     * Create a Stripe Checkout session for a pending donation and return the URL
     * the donor should be redirected to. The session id is stored on the donation
     * so the return + webhook flows can reconcile it.
     */
    public function start(Donation $donation, Campaign $campaign): string
    {
        $session = $this->stripe()->checkout->sessions->create(
            $this->sessionParams($donation, $campaign),
        );

        $donation->update(['transaction_reference' => $session->id]);

        return (string) $session->url;
    }

    /**
     * Build the Stripe Checkout session payload. In "connect" mode the charge is
     * routed to the tenant's connected account (destination charge, optional fee);
     * in "keys" mode it lands directly on the tenant's own account. Kept pure (no
     * Stripe call) so it is easy to test.
     *
     * @return array<string, mixed>
     */
    public function sessionParams(Donation $donation, Campaign $campaign): array
    {
        $tenant = tenant();
        $return = $tenant->url('/c/'.$campaign->slug);
        $recurring = $donation->isRecurring();

        $priceData = [
            'currency' => strtolower($donation->currency),
            'unit_amount' => $donation->amount,
            'product_data' => ['name' => 'Donation — '.$campaign->title],
        ];

        if ($recurring) {
            $priceData['recurring'] = ['interval' => $this->interval($donation->frequency)];
        }

        $params = [
            'mode' => $recurring ? 'subscription' : 'payment',
            'customer_email' => $donation->donor?->email,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => $priceData,
            ]],
            'success_url' => $return.'?checkout={CHECKOUT_SESSION_ID}',
            'cancel_url' => $return.'?checkout=cancelled',
            'metadata' => [
                'donation_id' => (string) $donation->id,
                'tenant_id' => (string) $tenant->getTenantKey(),
            ],
        ];

        // Destination charges only apply in Connect mode; with the tenant's own
        // keys the funds are already on their account.
        if (PaymentGateway::current()->usesConnect() && $tenant->connectReady()) {
            $this->applyConnectDestination($params, $donation, $tenant->stripe_connect_id, $recurring);
        }

        return $params;
    }

    /**
     * Whether the given Checkout session has been paid. Used by the browser-return
     * flow to finalize a donation without waiting for the webhook.
     */
    public function sessionIsPaid(string $sessionId): bool
    {
        $session = $this->stripe()->checkout->sessions->retrieve($sessionId);

        return $session->payment_status === 'paid';
    }

    /**
     * The Stripe client to use for the current tenant: their own keyed client in
     * "keys" mode, otherwise the platform client (Connect).
     */
    private function stripe(): StripeClient
    {
        $gateway = PaymentGateway::current();

        if ($gateway->usesOwnKeys()) {
            return new StripeClient((string) $gateway->secret_key);
        }

        return Cashier::stripe();
    }

    /**
     * Route the charge to the tenant's connected account, taking the configured
     * platform fee. Subscription and one-time charges use different Stripe keys.
     *
     * @param  array<string, mixed>  $params
     */
    private function applyConnectDestination(array &$params, Donation $donation, string $destination, bool $recurring): void
    {
        $feePercent = (float) config('donations.platform_fee_percent', 0);

        if ($recurring) {
            $params['subscription_data']['transfer_data'] = ['destination' => $destination];

            if ($feePercent > 0) {
                $params['subscription_data']['application_fee_percent'] = $feePercent;
            }

            return;
        }

        $params['payment_intent_data']['transfer_data'] = ['destination' => $destination];

        if ($feePercent > 0) {
            $params['payment_intent_data']['application_fee_amount'] = (int) round($donation->amount * $feePercent / 100);
        }
    }

    /**
     * Map a donation frequency to a Stripe recurring interval.
     */
    private function interval(string $frequency): string
    {
        return match ($frequency) {
            Donation::FREQUENCY_WEEKLY => 'week',
            Donation::FREQUENCY_YEARLY => 'year',
            default => 'month',
        };
    }
}
