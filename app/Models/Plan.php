<?php

namespace App\Models;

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
 * @property string $interval
 * @property string|null $stripe_price_id
 * @property array<string, mixed>|null $features
 * @property bool $is_active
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
            'is_active' => 'boolean',
            'price' => 'integer',
        ];
    }

    /**
     * @return HasMany<Tenant, $this>
     */
    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }
}
