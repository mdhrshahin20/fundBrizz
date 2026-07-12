<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A single issued ticket for an {@see Event} (tenant DB). `code` is the value
 * encoded in the QR and scanned at check-in. Amount is the price paid in cents.
 *
 * @property int $id
 * @property int $event_id
 * @property int $ticket_type_id
 * @property int|null $donor_id
 * @property string $order_reference
 * @property string $code
 * @property string $holder_name
 * @property string|null $holder_email
 * @property int $amount
 * @property string $status
 * @property Carbon|null $checked_in_at
 * @property-read Event $event
 * @property-read TicketType $ticketType
 */
class Ticket extends Model
{
    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_RESERVED = 'reserved';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'checked_in_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<TicketType, $this>
     */
    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class);
    }

    public function isCheckedIn(): bool
    {
        return $this->checked_in_at !== null;
    }

    public static function newCode(): string
    {
        return 'TKT-'.strtoupper(Str::random(10));
    }

    public static function newOrderReference(): string
    {
        return strtoupper(Str::random(12));
    }
}
