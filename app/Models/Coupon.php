<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A platform discount code (central DB). Applied at checkout; redemptions are
 * tracked so usage limits can be enforced.
 *
 * @property int $id
 * @property string $code
 * @property string $type
 * @property string $duration
 * @property int $value
 * @property string $currency
 * @property string|null $stripe_coupon_id
 * @property int|null $min_amount
 * @property string|null $plan_id
 * @property int|null $max_redemptions
 * @property int $redeemed_count
 * @property CarbonInterface|null $expires_at
 * @property bool $is_active
 */
class Coupon extends Model
{
    use CentralConnection;

    public const TYPE_PERCENTAGE = 'percentage';

    public const TYPE_FIXED = 'fixed';

    public const TYPE_TRIAL_EXTENSION = 'trial_extension';

    public const TYPE_LIFETIME_DISCOUNT = 'lifetime_discount';

    public const DURATION_ONCE = 'once';

    public const DURATION_FOREVER = 'forever';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'min_amount' => 'integer',
            'max_redemptions' => 'integer',
            'redeemed_count' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<CouponRedemption, $this>
     */
    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    /**
     * Whether the coupon can currently be redeemed (active, unexpired, and under
     * its redemption cap).
     */
    public function isRedeemable(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return $this->max_redemptions === null || $this->redeemed_count < $this->max_redemptions;
    }

    /**
     * Whether the coupon may be applied to the given plan (null plan_id = any).
     */
    public function appliesToPlan(?string $planId): bool
    {
        return $this->plan_id === null || $this->plan_id === $planId;
    }

    /**
     * Whether the purchase amount (cents) meets this coupon's minimum, if any.
     */
    public function meetsMinimum(int $amountCents): bool
    {
        return $this->min_amount === null || $amountCents >= $this->min_amount;
    }

    /**
     * The discount (in cents) this coupon takes off a given price. Trial-extension
     * coupons don't discount money, so they return 0 here.
     */
    public function discountFor(int $amountCents): int
    {
        return match ($this->type) {
            self::TYPE_PERCENTAGE, self::TYPE_LIFETIME_DISCOUNT => (int) round($amountCents * min(100, $this->value) / 100),
            self::TYPE_FIXED => min($amountCents, $this->value),
            default => 0,
        };
    }

    /**
     * Whether the discount recurs on every invoice (lifetime) or applies once.
     */
    public function isForever(): bool
    {
        return $this->type === self::TYPE_LIFETIME_DISCOUNT || $this->duration === self::DURATION_FOREVER;
    }

    /**
     * A short human label of the discount, e.g. "20% off" or "$10 off".
     */
    public function label(): string
    {
        return match ($this->type) {
            self::TYPE_PERCENTAGE => $this->value.'% off',
            self::TYPE_LIFETIME_DISCOUNT => $this->value.'% off forever',
            self::TYPE_FIXED => '$'.number_format($this->value / 100, 2).' off',
            default => '+'.$this->value.' trial days',
        };
    }
}
