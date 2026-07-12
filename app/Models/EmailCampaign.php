<?php

namespace App\Models;

use App\Actions\SendEmailCampaign;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A one-off marketing email broadcast to a donor segment (or all donors). Lives
 * in the tenant DB. Sending is handled by {@see SendEmailCampaign}.
 *
 * @property int $id
 * @property string $name
 * @property string $subject
 * @property string $body
 * @property int|null $segment_id
 * @property string $status
 * @property Carbon|null $scheduled_at
 * @property Carbon|null $sent_at
 * @property int $recipients_count
 * @property int $sent_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read DonorSegment|null $segment
 */
class EmailCampaign extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_SENDING = 'sending';

    public const STATUS_SENT = 'sent';

    protected $fillable = [
        'name',
        'subject',
        'body',
        'segment_id',
        'status',
        'scheduled_at',
        'sent_at',
        'recipients_count',
        'sent_count',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
            'recipients_count' => 'integer',
            'sent_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<DonorSegment, $this>
     */
    public function segment(): BelongsTo
    {
        return $this->belongsTo(DonorSegment::class, 'segment_id');
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * The donors this broadcast will reach: contactable (email present, not opted
     * out), narrowed by the segment's tag + lifetime-value floor when one is set.
     *
     * @return Builder<Donor>
     */
    public function recipientDonors(): Builder
    {
        $query = Donor::query()
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->where('email_opt_out', false);

        $segment = $this->segment;

        if ($segment === null) {
            return $query;
        }

        if ($segment->tag !== null) {
            $query->whereJsonContains('tags', $segment->tag);
        }

        if ($segment->min_value !== null && $segment->min_value > 0) {
            // Lifetime floor as a subquery (SQLite can't HAVING on a withSum alias).
            $query->whereIn('id', Donation::query()
                ->select('donor_id')
                ->where('status', Donation::STATUS_COMPLETED)
                ->groupBy('donor_id')
                ->havingRaw('SUM(amount) >= ?', [(int) $segment->min_value]));
        }

        return $query;
    }

    /**
     * Whether the broadcast can still be sent (not already sending/sent).
     */
    public function isSendable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_SCHEDULED], true);
    }
}
