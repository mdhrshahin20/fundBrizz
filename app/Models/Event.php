<?php

namespace App\Models;

use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A fundraising/ticketed event (tenant DB). Sells one or more {@see TicketType}s;
 * bought tickets are {@see Ticket}s. Monetary amounts are in minor units (cents).
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $description
 * @property string|null $venue
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 * @property int|null $capacity
 * @property string|null $image_path
 * @property string $status
 * @property Carbon|null $created_at
 * @property-read Collection<int, TicketType> $ticketTypes
 */
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'capacity' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return HasMany<TicketType, $this>
     */
    public function ticketTypes(): HasMany
    {
        return $this->hasMany(TicketType::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function imageUrl(): ?string
    {
        return $this->image_path !== null ? '/storage/campaigns/'.$this->image_path : null;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isPast(): bool
    {
        return ($this->ends_at ?? $this->starts_at)->isPast();
    }

    /**
     * Total tickets sold across all ticket types.
     */
    public function ticketsSold(): int
    {
        return (int) $this->ticketTypes()->sum('sold');
    }

    /**
     * Remaining capacity (null = unlimited).
     */
    public function capacityRemaining(): ?int
    {
        return $this->capacity === null ? null : max(0, $this->capacity - $this->ticketsSold());
    }

    public function isSoldOut(): bool
    {
        return $this->capacityRemaining() === 0;
    }
}
