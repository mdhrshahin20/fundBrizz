<?php

namespace App\Support\Billing;

use App\Models\Coupon;
use App\Models\Plan;
use Illuminate\Validation\ValidationException;
use Laravel\Cashier\Cashier;

/**
 * Validates a discount code against a plan + price and previews the resulting
 * discount. The single place coupon eligibility is decided (active, unexpired,
 * under redemption cap, plan-restricted, minimum purchase) so checkout, the
 * preview endpoint, and any automation agree.
 */
class CouponService
{
    /**
     * Resolve a redeemable coupon for the given plan/period, or throw a validation
     * error explaining why it can't be applied.
     */
    public function resolve(string $code, Plan $plan, string $period = 'month'): Coupon
    {
        $coupon = Coupon::query()->whereRaw('UPPER(code) = ?', [strtoupper(trim($code))])->first();

        if ($coupon === null || ! $coupon->isRedeemable()) {
            throw ValidationException::withMessages(['coupon' => 'That code is not valid or has expired.']);
        }

        if (! $coupon->appliesToPlan($plan->id)) {
            throw ValidationException::withMessages(['coupon' => "This code can't be used on the {$plan->name} plan."]);
        }

        $amount = $plan->priceFor($period) ?? $plan->price;

        if (! $coupon->meetsMinimum($amount)) {
            $min = number_format(($coupon->min_amount ?? 0) / 100, 2);
            throw ValidationException::withMessages(['coupon' => "This code requires a minimum purchase of \${$min}."]);
        }

        return $coupon;
    }

    /**
     * A discount preview for the UI: the coupon's label and the resulting totals.
     *
     * @return array{code: string, label: string, type: string, discount: int, subtotal: int, total: int, forever: bool, trial_days: int}
     */
    public function preview(Coupon $coupon, Plan $plan, string $period = 'month'): array
    {
        $subtotal = $plan->priceFor($period) ?? $plan->price;
        $discount = $coupon->discountFor($subtotal);

        return [
            'code' => $coupon->code,
            'label' => $coupon->label(),
            'type' => $coupon->type,
            'discount' => $discount,
            'subtotal' => $subtotal,
            'total' => max(0, $subtotal - $discount),
            'forever' => $coupon->isForever(),
            'trial_days' => $coupon->type === Coupon::TYPE_TRIAL_EXTENSION ? $coupon->value : 0,
        ];
    }

    /**
     * Record a redemption of the coupon by a tenant (increments the counter and
     * logs a redemption row so usage caps hold).
     */
    public function redeem(Coupon $coupon, ?string $tenantId): void
    {
        $coupon->newQuery()->whereKey($coupon->getKey())->increment('redeemed_count');

        $coupon->redemptions()->create(['tenant_id' => $tenantId]);
    }

    /**
     * The Stripe coupon id for a money discount, creating it on first use and
     * caching it on the model. Only percentage/fixed/lifetime coupons map to a
     * gateway coupon; trial extensions are applied to the trial, not the price.
     */
    public function stripeCouponId(Coupon $coupon): ?string
    {
        if ($coupon->type === Coupon::TYPE_TRIAL_EXTENSION) {
            return null;
        }

        if (filled($coupon->stripe_coupon_id)) {
            return $coupon->stripe_coupon_id;
        }

        $payload = ['duration' => $coupon->isForever() ? 'forever' : 'once', 'name' => $coupon->code];

        if ($coupon->type === Coupon::TYPE_FIXED) {
            $payload['amount_off'] = $coupon->value;
            $payload['currency'] = $coupon->currency;
        } else {
            $payload['percent_off'] = min(100, $coupon->value);
        }

        $created = Cashier::stripe()->coupons->create($payload);

        $coupon->forceFill(['stripe_coupon_id' => $created->id])->save();

        return $created->id;
    }
}
