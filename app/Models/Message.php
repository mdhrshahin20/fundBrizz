<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A single outbound message delivery record (analytics + audit). Currently email
 * only; the `channel` column reserves space for SMS/WhatsApp/push. Tenant DB.
 *
 * @property int $id
 * @property int|null $email_campaign_id
 * @property int|null $automation_id
 * @property int|null $donor_id
 * @property string $channel
 * @property string $to_address
 * @property string $status
 * @property Carbon|null $sent_at
 * @property-read Donor|null $donor
 */
class Message extends Model
{
    public const CHANNEL_EMAIL = 'email';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'email_campaign_id',
        'automation_id',
        'donor_id',
        'channel',
        'to_address',
        'status',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Donor, $this>
     */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }
}
