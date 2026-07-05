<?php

namespace App\Models;

use Database\Factories\CampaignFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A fundraising campaign inside a tenant's database. Uses the default
 * connection, which the tenancy bootstrapper points at the current tenant — so
 * this is automatically tenant-scoped (do NOT add the CentralConnection trait).
 *
 * Monetary amounts (goal_amount and donation amounts) are stored in minor
 * units (cents).
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $summary
 * @property string|null $story
 * @property int $goal_amount
 * @property string $currency
 * @property string $status
 * @property Carbon|null $scheduled_for
 * @property array<int, array{question: string, answer: string}>|null $faq
 * @property Carbon|null $deadline
 * @property int|null $created_by
 */
class Campaign extends Model
{
    /** @use HasFactory<CampaignFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_COMPLETED = 'completed';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'goal_amount' => 'integer',
            'deadline' => 'date',
            'scheduled_for' => 'datetime',
            'faq' => 'array',
        ];
    }

    /**
     * @return HasMany<Donation, $this>
     */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    /**
     * @return HasMany<CampaignUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(CampaignUpdate::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Total raised so far (completed donations only), in minor units.
     */
    public function raisedAmount(): int
    {
        return (int) $this->donations()
            ->where('status', Donation::STATUS_COMPLETED)
            ->sum('amount');
    }
}
