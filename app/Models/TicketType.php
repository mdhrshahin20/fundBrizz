<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A purchasable ticket tier for an {@see Event} (tenant DB). Price in minor units
 * (cents); a null quantity means unlimited.
 *
 * @property int $id
 * @property int $event_id
 * @property string $name
 * @property int $price minor units (cents)
 * @property int|null $quantity
 * @property int $sold
 * @property int $sort_order
 * @property-read Event $event
 */
class TicketType extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'quantity' => 'integer',
            'sold' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function isFree(): bool
    {
        return $this->price === 0;
    }

    /**
     * Tickets still available (null = unlimited).
     */
    public function remaining(): ?int
    {
        return $this->quantity === null ? null : max(0, $this->quantity - $this->sold);
    }

    public function isSoldOut(): bool
    {
        return $this->remaining() === 0;
    }
}
