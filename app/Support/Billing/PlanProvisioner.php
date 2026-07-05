<?php

namespace App\Support\Billing;

use App\Models\Plan;
use Illuminate\Support\Facades\Http;
use Laravel\Cashier\Cashier;
use RuntimeException;

/**
 * Keeps the payment gateway in sync with our app-managed plans. The plan is the
 * source of truth (name, price, currency, interval); this service lazily creates
 * the matching Stripe/Paddle Product + Price via their APIs the first time a plan
 * is purchased, and caches the ids on the plan. When a plan's pricing changes the
 * ids are reset (see {@see reset()}) so a fresh price is provisioned next time —
 * gateway prices are immutable, so we never mutate, only create.
 *
 * No admin ever enters a price id.
 */
class PlanProvisioner
{
    private const PADDLE_LIVE = 'https://api.paddle.com';

    private const PADDLE_SANDBOX = 'https://sandbox-api.paddle.com';

    /**
     * The Stripe recurring price id for a plan, creating it (and its product) on
     * first use.
     */
    public function stripePriceId(Plan $plan): string
    {
        if (filled($plan->stripe_price_id)) {
            return $plan->stripe_price_id;
        }

        $stripe = Cashier::stripe();

        $productId = $plan->stripe_product_id;

        if (blank($productId)) {
            $product = $stripe->products->create([
                'name' => $plan->name,
                'metadata' => ['plan_id' => $plan->id],
            ]);
            $productId = $product->id;
        }

        $price = $stripe->prices->create([
            'product' => $productId,
            'currency' => $plan->currency,
            'unit_amount' => $plan->price,
            'recurring' => ['interval' => $plan->interval],
            'metadata' => ['plan_id' => $plan->id],
        ]);

        $plan->forceFill([
            'stripe_product_id' => $productId,
            'stripe_price_id' => $price->id,
        ])->save();

        return $price->id;
    }

    /**
     * The Paddle price id for a plan, creating the product + price on first use.
     */
    public function paddlePriceId(Plan $plan): string
    {
        if (filled($plan->paddle_price_id)) {
            return $plan->paddle_price_id;
        }

        $productId = $plan->paddle_product_id;

        if (blank($productId)) {
            $product = $this->paddle('post', '/products', [
                'name' => $plan->name,
                'tax_category' => 'saas',
                'custom_data' => ['plan_id' => $plan->id],
            ]);
            $productId = $product['data']['id'] ?? null;

            if (! is_string($productId)) {
                throw new RuntimeException('Paddle did not return a product id.');
            }
        }

        $price = $this->paddle('post', '/prices', [
            'product_id' => $productId,
            'description' => $plan->name.' ('.$plan->interval.'ly)',
            'unit_price' => [
                'amount' => (string) $plan->price,
                'currency_code' => strtoupper($plan->currency),
            ],
            'billing_cycle' => ['interval' => $plan->interval, 'frequency' => 1],
            'custom_data' => ['plan_id' => $plan->id],
        ]);
        $priceId = $price['data']['id'] ?? null;

        if (! is_string($priceId)) {
            throw new RuntimeException('Paddle did not return a price id.');
        }

        $plan->forceFill([
            'paddle_product_id' => $productId,
            'paddle_price_id' => $priceId,
        ])->save();

        return $priceId;
    }

    /**
     * Clear the cached gateway price ids so a fresh price is provisioned next time.
     * Called when a plan's price/currency/interval changes.
     */
    public function reset(Plan $plan): void
    {
        $plan->forceFill([
            'stripe_price_id' => null,
            'paddle_price_id' => null,
        ])->save();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function paddle(string $method, string $path, array $payload): array
    {
        $host = config('cashier.sandbox', true) ? self::PADDLE_SANDBOX : self::PADDLE_LIVE;

        $response = Http::withToken((string) config('cashier.api_key'))
            ->acceptJson()
            ->asJson()
            ->{$method}($host.$path, $payload)
            ->throw();

        /** @var array<string, mixed> $json */
        $json = $response->json() ?? [];

        return $json;
    }
}
