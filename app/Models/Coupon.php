<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A platform discount code (central DB). Applied at checkout; redemptions are
 * tracked so usage limits can be enforced.
 *
 * @property int $id
 * @property string $code
 * @property string $type
 * @property int $value
 * @property string $currency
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

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'max_redemptions' => 'integer',
            'redeemed_count' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Whether the coupon can currently be redeemed.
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
     * A short human label of the discount, e.g. "20% off" or "$10 off".
     */
    public function label(): string
    {
        return match ($this->type) {
            self::TYPE_PERCENTAGE => $this->value.'% off',
            self::TYPE_FIXED => '$'.number_format($this->value / 100, 2).' off',
            default => '+'.$this->value.' trial days',
        };
    }
}
