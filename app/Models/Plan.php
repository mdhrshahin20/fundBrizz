<?php

namespace App\Models;

use App\Support\PlanFeatures;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A subscription plan offered by the platform (lives in the central DB).
 * Pinned to the central connection so it's readable from tenant subdomains.
 *
 * @property string $id
 * @property string $name
 * @property string|null $description
 * @property int $price
 * @property int|null $monthly_price
 * @property int|null $yearly_price
 * @property int|null $lifetime_price
 * @property string $currency
 * @property string $interval
 * @property string|null $stripe_price_id
 * @property string|null $stripe_product_id
 * @property string|null $paddle_price_id
 * @property string|null $paddle_product_id
 * @property array{stripe?: array<string, string>, paddle?: array<string, string>}|null $gateway_prices
 * @property int $trial_days
 * @property array<int, string>|null $features
 * @property array{flags?: array<string, bool>, limits?: array<string, int|null>, permissions?: array<int, string>}|null $entitlements
 * @property bool $is_active
 * @property bool $is_popular
 * @property bool $is_recommended
 * @property int $sort_order
 */
class Plan extends Model
{
    use CentralConnection;

    /** @var non-empty-string */
    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'features' => 'array',
            'entitlements' => 'array',
            'gateway_prices' => 'array',
            'is_active' => 'boolean',
            'is_popular' => 'boolean',
            'is_recommended' => 'boolean',
            'price' => 'integer',
            'monthly_price' => 'integer',
            'yearly_price' => 'integer',
            'lifetime_price' => 'integer',
            'trial_days' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * The billing periods this plan offers a price for, in display order.
     *
     * @return list<string>
     */
    public function offeredPeriods(): array
    {
        return array_values(array_filter(
            ['month', 'year', 'lifetime'],
            fn (string $period): bool => $this->priceFor($period) !== null,
        ));
    }

    /**
     * The price (in cents) for a billing period, or null if not offered. Legacy
     * plans (created before per-period pricing) fall back to the primary price
     * for their primary interval.
     */
    public function priceFor(string $period): ?int
    {
        $explicit = match ($period) {
            'month' => $this->monthly_price,
            'year' => $this->yearly_price,
            'lifetime' => $this->lifetime_price,
            default => null,
        };

        if ($explicit !== null) {
            return $explicit;
        }

        return ($period === $this->interval && $this->price > 0) ? $this->price : null;
    }

    /**
     * Whether this period is a real, purchasable recurring period on this plan.
     */
    public function offersRecurringPeriod(string $period): bool
    {
        return in_array($period, ['month', 'year'], true) && $this->priceFor($period) !== null;
    }

    /**
     * The cached gateway price id for a provider+period, or null if not provisioned.
     * Falls back to the legacy primary id ({stripe,paddle}_price_id) for the plan's
     * primary interval so pre-existing plans keep working.
     */
    public function gatewayPriceId(string $provider, string $period): ?string
    {
        $id = $this->gateway_prices[$provider][$period] ?? null;

        if (is_string($id)) {
            return $id;
        }

        if ($period === $this->interval) {
            $legacy = $this->getAttribute($provider.'_price_id');

            return is_string($legacy) ? $legacy : null;
        }

        return null;
    }

    /**
     * Whether a gateway price id belongs to this plan (checks the legacy primary
     * ids and the per-period cache) — used for price -> plan reconciliation.
     */
    public function matchesGatewayPrice(?string $priceId): bool
    {
        if ($priceId === null) {
            return false;
        }

        if ($priceId === $this->stripe_price_id || $priceId === $this->paddle_price_id) {
            return true;
        }

        foreach ($this->gateway_prices ?? [] as $periods) {
            if (in_array($priceId, array_values((array) $periods), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The billing period a gateway price id was provisioned for (month|year|
     * lifetime), or null if it isn't one of this plan's prices.
     */
    public function periodForGatewayPrice(?string $priceId): ?string
    {
        if ($priceId === null) {
            return null;
        }

        foreach ($this->gateway_prices ?? [] as $periods) {
            foreach ((array) $periods as $period => $id) {
                if ($id === $priceId) {
                    return (string) $period;
                }
            }
        }

        // Legacy primary ids map to the plan's primary interval.
        if ($priceId === $this->stripe_price_id || $priceId === $this->paddle_price_id) {
            return $this->interval;
        }

        return null;
    }

    /**
     * The subscription's value expressed as a per-month figure (for MRR), based on
     * the period the matched gateway price belongs to. Lifetime prices contribute 0.
     */
    public function normalizedMonthlyCents(?string $priceId): int
    {
        $period = $this->periodForGatewayPrice($priceId) ?? $this->interval;

        return match ($period) {
            'year' => (int) round((($this->yearly_price ?? $this->price)) / 12),
            'lifetime' => 0,
            default => $this->monthly_price ?? $this->price,
        };
    }

    /**
     * Whether this plan unlocks the given feature flag.
     */
    public function allowsFeature(string $flag): bool
    {
        return (bool) ($this->entitlements['flags'][$flag] ?? false);
    }

    /**
     * The numeric cap for the given limit key, or null for unlimited.
     */
    public function limit(string $key): ?int
    {
        $value = $this->entitlements['limits'][$key] ?? null;

        return $value === null ? null : (int) $value;
    }

    /**
     * The tenant permissions this plan unlocks (intersected with the gateable
     * set — anything outside that set is always available regardless of plan).
     *
     * @return array<int, string>
     */
    public function gatedPermissions(): array
    {
        $permissions = $this->entitlements['permissions'] ?? PlanFeatures::gatedPermissions();

        return array_values(array_intersect($permissions, PlanFeatures::gatedPermissions()));
    }

    /**
     * @return HasMany<Tenant, $this>
     */
    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }
}
