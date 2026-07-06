<?php

namespace App\Support\Billing;

use App\Models\Plan;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Laravel\Cashier\Cashier;
use RuntimeException;

/**
 * Keeps the payment gateway in sync with our app-managed plans. The plan is the
 * source of truth (name, per-period price, currency); this service lazily creates
 * the matching Stripe/Paddle Product + Price via their APIs the first time a plan
 * is purchased for a given period (month|year), and caches the ids per-period on
 * the plan (`gateway_prices`). When a plan's pricing changes the ids are reset
 * (see {@see reset()}) so fresh prices are provisioned next time — gateway prices
 * are immutable, so we never mutate, only create.
 *
 * No admin ever enters a price id.
 */
class PlanProvisioner
{
    private const PADDLE_LIVE = 'https://api.paddle.com';

    private const PADDLE_SANDBOX = 'https://sandbox-api.paddle.com';

    /**
     * The Stripe recurring price id for a plan + period, creating it (and the
     * product) on first use.
     */
    public function stripePriceId(Plan $plan, string $period = 'month'): string
    {
        $this->assertRecurring($plan, $period);

        if ($cached = $plan->gatewayPriceId('stripe', $period)) {
            return $cached;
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
            'unit_amount' => (int) $plan->priceFor($period),
            'recurring' => ['interval' => $period],
            'metadata' => ['plan_id' => $plan->id, 'period' => $period],
        ]);

        $plan->stripe_product_id = $productId;
        $this->cachePriceId($plan, 'stripe', $period, $price->id);

        return $price->id;
    }

    /**
     * The Paddle price id for a plan + period, creating the product + price on
     * first use.
     */
    public function paddlePriceId(Plan $plan, string $period = 'month'): string
    {
        $this->assertRecurring($plan, $period);

        if ($cached = $plan->gatewayPriceId('paddle', $period)) {
            return $cached;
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
            'description' => $plan->name.' ('.$period.'ly)',
            'unit_price' => [
                'amount' => (string) $plan->priceFor($period),
                'currency_code' => strtoupper($plan->currency),
            ],
            'billing_cycle' => ['interval' => $period, 'frequency' => 1],
            'custom_data' => ['plan_id' => $plan->id, 'period' => $period],
        ]);
        $priceId = $price['data']['id'] ?? null;

        if (! is_string($priceId)) {
            throw new RuntimeException('Paddle did not return a price id.');
        }

        $plan->paddle_product_id = $productId;
        $this->cachePriceId($plan, 'paddle', $period, $priceId);

        return $priceId;
    }

    /**
     * Clear the cached gateway price ids so fresh prices are provisioned next time.
     * Called when a plan's pricing changes.
     */
    public function reset(Plan $plan): void
    {
        $plan->forceFill([
            'stripe_price_id' => null,
            'paddle_price_id' => null,
            'gateway_prices' => null,
        ])->save();
    }

    /**
     * Store a provisioned price id in the per-period cache, and mirror it to the
     * legacy primary column when it matches the plan's primary interval (so
     * price->plan reconciliation and older code keep working).
     */
    private function cachePriceId(Plan $plan, string $provider, string $period, string $priceId): void
    {
        $map = $plan->gateway_prices ?? [];
        $map[$provider][$period] = $priceId;
        $plan->gateway_prices = $map;

        if ($period === $plan->interval) {
            $plan->{$provider.'_price_id'} = $priceId;
        }

        $plan->save();
    }

    private function assertRecurring(Plan $plan, string $period): void
    {
        if (! $plan->offersRecurringPeriod($period)) {
            throw new InvalidArgumentException("Plan [{$plan->id}] does not offer a {$period} price.");
        }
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
