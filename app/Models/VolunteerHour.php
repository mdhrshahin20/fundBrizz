<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A logged block of volunteer time (tenant DB). Stored in minutes.
 *
 * @property int $id
 * @property int $volunteer_id
 * @property int $minutes
 * @property Carbon $date
 * @property string|null $note
 * @property-read Volunteer $volunteer
 */
class VolunteerHour extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'minutes' => 'integer',
            'date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Volunteer, $this>
     */
    public function volunteer(): BelongsTo
    {
        return $this->belongsTo(Volunteer::class);
    }
}
