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
 * @property string $currency
 * @property string $interval
 * @property string|null $stripe_price_id
 * @property string|null $stripe_product_id
 * @property string|null $paddle_price_id
 * @property string|null $paddle_product_id
 * @property int $trial_days
 * @property array<int, string>|null $features
 * @property array{flags?: array<string, bool>, limits?: array<string, int|null>, permissions?: array<int, string>}|null $entitlements
 * @property bool $is_active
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
            'is_active' => 'boolean',
            'price' => 'integer',
            'trial_days' => 'integer',
            'sort_order' => 'integer',
        ];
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
