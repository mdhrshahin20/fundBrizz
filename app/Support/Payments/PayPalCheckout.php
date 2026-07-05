<?php

namespace App\Support\Payments;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\PaymentGateway;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Bridges a public donation to PayPal Checkout (Orders v2 REST API) using the
 * tenant's own PayPal REST app credentials. No SDK dependency — just the HTTP
 * client. Funds land directly on the tenant's PayPal account.
 *
 * Flow: create an order (status CREATED) → redirect the donor to the "approve"
 * link → PayPal returns to the campaign page with the order id → capture it.
 */
class PayPalCheckout
{
    private const LIVE_HOST = 'https://api-m.paypal.com';

    private const SANDBOX_HOST = 'https://api-m.sandbox.paypal.com';

    /**
     * Whether the current tenant has active, configured PayPal credentials.
     */
    public function enabled(): bool
    {
        return PaymentGateway::current()->usesPayPal();
    }

    /**
     * Create a PayPal order for a pending donation and return the approval URL the
     * donor should be redirected to. The order id is stored on the donation so the
     * return flow can capture it.
     */
    public function start(Donation $donation, Campaign $campaign): string
    {
        $tenant = tenant();
        $return = (string) $tenant->url('/c/'.$campaign->slug);

        $order = $this->request('post', '/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'amount' => [
                    'currency_code' => $donation->currency,
                    'value' => number_format($donation->amount / 100, 2, '.', ''),
                ],
                'description' => 'Donation — '.$campaign->title,
                'custom_id' => (string) $donation->id,
            ]],
            'application_context' => [
                'brand_name' => $tenant->name,
                'user_action' => 'PAY_NOW',
                'shipping_preference' => 'NO_SHIPPING',
                'return_url' => $return,
                'cancel_url' => $return.'?paypal=cancelled',
            ],
        ]);

        $donation->update(['transaction_reference' => $order['id'] ?? null]);

        foreach ($order['links'] ?? [] as $link) {
            if (($link['rel'] ?? null) === 'approve') {
                return (string) $link['href'];
            }
        }

        throw new RuntimeException('PayPal did not return an approval link.');
    }

    /**
     * Capture an approved order. Returns true when the payment completed.
     */
    public function capture(string $orderId): bool
    {
        $result = $this->request('post', "/v2/checkout/orders/{$orderId}/capture", []);

        return ($result['status'] ?? null) === 'COMPLETED';
    }

    /**
     * Exchange the tenant's client credentials for a short-lived access token.
     */
    private function accessToken(): string
    {
        $gateway = PaymentGateway::current();

        $response = Http::asForm()
            ->withBasicAuth(
                (string) $gateway->paypal_client_id,
                (string) $gateway->paypal_secret,
            )
            ->post($this->host().'/v1/oauth2/token', [
                'grant_type' => 'client_credentials',
            ])
            ->throw();

        return (string) $response->json('access_token');
    }

    /**
     * Perform an authenticated JSON request against the PayPal API.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, array $payload): array
    {
        $response = Http::withToken($this->accessToken())
            ->acceptJson()
            ->asJson()
            ->{$method}($this->host().$path, $payload)
            ->throw();

        /** @var array<string, mixed> $json */
        $json = $response->json() ?? [];

        return $json;
    }

    /**
     * The PayPal API host for the tenant's configured environment.
     */
    private function host(): string
    {
        return PaymentGateway::current()->paypal_environment === 'live'
            ? self::LIVE_HOST
            : self::SANDBOX_HOST;
    }
}
