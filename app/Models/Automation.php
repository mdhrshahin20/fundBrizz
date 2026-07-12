<?php

namespace App\Models;

use App\Support\Automations\AutomationEngine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A marketing automation: a trigger enrolls a donor, then ordered email steps
 * drip out over time. Lives in the tenant DB; driven by {@see AutomationEngine}.
 *
 * @property int $id
 * @property string $name
 * @property string $trigger
 * @property array<string, mixed>|null $conditions
 * @property list<array{delay_hours: int, channel: string, subject: string, body: string}> $steps
 * @property bool $enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Automation extends Model
{
    public const TRIGGER_DONATION_COMPLETED = 'donation.completed';

    public const TRIGGER_DONATION_ABANDONED = 'donation.abandoned';

    protected $fillable = ['name', 'trigger', 'conditions', 'steps', 'enabled'];

    protected function casts(): array
    {
        return [
            'conditions' => 'array',
            'steps' => 'array',
            'enabled' => 'boolean',
        ];
    }

    /**
     * @return HasMany<AutomationRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(AutomationRun::class);
    }

    /**
     * @param  Builder<Automation>  $query
     */
    public function scopeEnabled(Builder $query): void
    {
        $query->where('enabled', true);
    }

    /**
     * The step at an index, or null when the sequence is exhausted.
     *
     * @return array{delay_hours: int, channel: string, subject: string, body: string}|null
     */
    public function stepAt(int $index): ?array
    {
        return $this->steps[$index] ?? null;
    }
}
