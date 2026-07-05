<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A recurring donation subscription (tenant database). Amounts are in minor units
 * (cents). The scheduled processor advances {@see $next_charge_at} and applies
 * dunning to {@see $failed_attempts}.
 *
 * @property int $id
 * @property int|null $donor_id
 * @property int $campaign_id
 * @property int $amount
 * @property string $currency
 * @property string $frequency
 * @property string $status
 * @property CarbonInterface|null $next_charge_at
 * @property CarbonInterface|null $last_charged_at
 * @property int $failed_attempts
 * @property string $manage_token
 */
class RecurringDonation extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_CANCELLED = 'cancelled';

    /** Give up (cancel) after this many consecutive failed charges. */
    public const MAX_FAILED_ATTEMPTS = 3;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'failed_attempts' => 'integer',
            'next_charge_at' => 'datetime',
            'last_charged_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Donor, $this>
     */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    /**
     * @return BelongsTo<Campaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /**
     * @param  Builder<RecurringDonation>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * The gift amount normalized to a monthly figure (for MRR), in cents.
     */
    public function monthlyAmount(): int
    {
        return match ($this->frequency) {
            'weekly' => (int) round($this->amount * 52 / 12),
            'yearly' => (int) round($this->amount / 12),
            default => $this->amount,
        };
    }

    /**
     * The next charge date after a successful charge, based on frequency.
     */
    public function nextChargeDate(CarbonInterface $from): CarbonInterface
    {
        return match ($this->frequency) {
            'weekly' => $from->copy()->addWeek(),
            'yearly' => $from->copy()->addYear(),
            default => $from->copy()->addMonth(),
        };
    }

    /**
     * Record a successful charge: advance the schedule and clear any dunning.
     */
    public function markCharged(CarbonInterface $now): void
    {
        $this->update([
            'last_charged_at' => $now,
            'next_charge_at' => $this->nextChargeDate($now),
            'failed_attempts' => 0,
        ]);
    }

    /**
     * Record a failed charge (dunning): retry with a growing backoff, or cancel
     * the plan once the maximum attempts are exhausted.
     */
    public function markFailed(CarbonInterface $now): void
    {
        $attempts = $this->failed_attempts + 1;

        if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
            $this->update([
                'status' => self::STATUS_CANCELLED,
                'failed_attempts' => $attempts,
                'next_charge_at' => null,
            ]);

            return;
        }

        // Back off further with each failure (1 day, then 2, …).
        $this->update([
            'failed_attempts' => $attempts,
            'next_charge_at' => $now->copy()->addDays($attempts),
        ]);
    }

    /**
     * Apply a management action (used by both the admin and donor portal).
     */
    public function applyAction(string $action, ?float $amountDollars = null): void
    {
        match ($action) {
            'pause' => $this->update([
                'status' => self::STATUS_PAUSED,
                'next_charge_at' => null,
            ]),
            'resume' => $this->update([
                'status' => self::STATUS_ACTIVE,
                'next_charge_at' => $this->nextChargeDate(now()),
                'failed_attempts' => 0,
            ]),
            'cancel' => $this->update([
                'status' => self::STATUS_CANCELLED,
                'next_charge_at' => null,
            ]),
            'set_amount' => $this->update([
                'amount' => (int) round(($amountDollars ?? 0) * 100),
            ]),
            default => null,
        };
    }

    /**
     * Generate a unique, unguessable self-service token.
     */
    public static function generateToken(): string
    {
        return Str::random(48);
    }
}
