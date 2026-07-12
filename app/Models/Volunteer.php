<?php

namespace App\Models;

use Database\Factories\VolunteerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A volunteer (tenant DB). Skills + availability are free-form JSON arrays;
 * contributions are logged as {@see VolunteerHour} records (minutes).
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property array<int, string>|null $skills
 * @property array<int, string>|null $availability
 * @property string $status
 * @property string|null $notes
 * @property Carbon|null $created_at
 */
class Volunteer extends Model
{
    /** @use HasFactory<VolunteerFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    /** Availability options offered on the signup form. */
    public const AVAILABILITY = [
        'Weekday mornings',
        'Weekday afternoons',
        'Weekday evenings',
        'Weekends',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'availability' => 'array',
        ];
    }

    /**
     * @return HasMany<VolunteerHour, $this>
     */
    public function hours(): HasMany
    {
        return $this->hasMany(VolunteerHour::class);
    }

    public function totalMinutes(): int
    {
        return (int) $this->hours()->sum('minutes');
    }

    public function totalHours(): float
    {
        return round($this->totalMinutes() / 60, 1);
    }

    /**
     * @param  Builder<Volunteer>  $query
     */
    public function scopeStatus(Builder $query, string $status): void
    {
        $query->where('status', $status);
    }
}
