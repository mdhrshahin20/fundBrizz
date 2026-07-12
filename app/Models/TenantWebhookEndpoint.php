<?php

namespace App\Models;

use App\Jobs\DeliverWebhook;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A tenant's outbound webhook endpoint (tenant DB). Signed event payloads are
 * POSTed to the URL by {@see DeliverWebhook}.
 *
 * @property int $id
 * @property string $url
 * @property string $secret
 * @property array<int, string> $events
 * @property string $format
 * @property bool $is_active
 * @property Carbon|null $last_delivery_at
 * @property Carbon|null $created_at
 */
class TenantWebhookEndpoint extends Model
{
    protected $table = 'webhook_endpoints';

    /** Events a tenant can subscribe an endpoint to. */
    public const EVENTS = [
        'donation.created',
        'donation.completed',
        'donor.created',
    ];

    public const FORMAT_JSON = 'json';

    public const FORMAT_SLACK = 'slack';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'events' => 'array',
            'is_active' => 'boolean',
            'last_delivery_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<TenantWebhookDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(TenantWebhookDelivery::class, 'webhook_endpoint_id');
    }

    /**
     * @param  Builder<TenantWebhookEndpoint>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function subscribesTo(string $event): bool
    {
        return in_array($event, $this->events ?? [], true);
    }

    public static function newSecret(): string
    {
        return 'whsec_'.Str::random(40);
    }
}
