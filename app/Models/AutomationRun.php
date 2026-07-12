<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One donor's progress through an automation: the step they're on and when the
 * next step is due. Tenant DB.
 *
 * @property int $id
 * @property int $automation_id
 * @property int $donor_id
 * @property int|null $donation_id
 * @property int $step_index
 * @property string $status
 * @property Carbon|null $next_run_at
 * @property-read Automation $automation
 * @property-read Donor $donor
 * @property-read Donation|null $donation
 */
class AutomationRun extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'automation_id',
        'donor_id',
        'donation_id',
        'step_index',
        'status',
        'next_run_at',
    ];

    protected function casts(): array
    {
        return [
            'step_index' => 'integer',
            'next_run_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Automation, $this>
     */
    public function automation(): BelongsTo
    {
        return $this->belongsTo(Automation::class);
    }

    /**
     * @return BelongsTo<Donor, $this>
     */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    /**
     * @return BelongsTo<Donation, $this>
     */
    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    /**
     * Active runs whose next step is due.
     *
     * @param  Builder<AutomationRun>  $query
     */
    public function scopeDue(Builder $query): void
    {
        $query->where('status', self::STATUS_ACTIVE)
            ->where('next_run_at', '<=', now());
    }
}
