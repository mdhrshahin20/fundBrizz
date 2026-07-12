<?php

namespace App\Models;

use Database\Factories\DonationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A donation (tenant database): a gift made to a campaign, optionally attributed
 * to a donor (anonymous gifts have no donor). Amounts are in minor units (cents).
 *
 * @property int $id
 * @property int $campaign_id
 * @property int|null $donor_id
 * @property int $amount
 * @property string $currency
 * @property string $frequency
 * @property string $status
 * @property bool $is_anonymous
 * @property string|null $payment_method
 * @property string|null $transaction_reference
 * @property string|null $message
 * @property Carbon|null $donated_at
 * @property int|null $p2p_page_id peer-to-peer page the gift came through
 */
class Donation extends Model
{
    /** @use HasFactory<DonationFactory> */
    use HasFactory;

    public const FREQUENCY_ONE_TIME = 'one_time';

    public const FREQUENCY_WEEKLY = 'weekly';

    public const FREQUENCY_MONTHLY = 'monthly';

    public const FREQUENCY_YEARLY = 'yearly';

    public const STATUS_PENDING = 'pending';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REFUNDED = 'refunded';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_COMPLETED,
        self::STATUS_FAILED,
        self::STATUS_REFUNDED,
    ];

    /**
     * @var list<string>
     */
    public const FREQUENCIES = [
        self::FREQUENCY_ONE_TIME,
        self::FREQUENCY_WEEKLY,
        self::FREQUENCY_MONTHLY,
        self::FREQUENCY_YEARLY,
    ];

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'is_anonymous' => 'boolean',
            'donated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Campaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /**
     * The peer-to-peer page this gift was made through, if any.
     *
     * @return BelongsTo<P2PPage, $this>
     */
    public function p2pPage(): BelongsTo
    {
        return $this->belongsTo(P2PPage::class, 'p2p_page_id');
    }

    /**
     * @return BelongsTo<Donor, $this>
     */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    /**
     * Whether this donation is part of a recurring plan (not a one-time gift).
     */
    public function isRecurring(): bool
    {
        return $this->frequency !== self::FREQUENCY_ONE_TIME;
    }
}
