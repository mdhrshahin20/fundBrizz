<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A registered outgoing-webhook endpoint (central DB). The platform POSTs signed
 * event payloads (customer/subscription/invoice events) to the configured URL.
 *
 * @property int $id
 * @property string $url
 * @property string $secret
 * @property array<int, string> $events
 * @property bool $is_active
 * @property CarbonInterface|null $last_delivery_at
 */
class WebhookEndpoint extends Model
{
    use CentralConnection;

    /**
     * Events the platform can emit.
     */
    public const EVENTS = [
        'customer.created',
        'subscription.created',
        'subscription.renewed',
        'subscription.canceled',
        'workspace.created',
        'workspace.suspended',
        'invoice.paid',
        'payment.failed',
    ];

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'events' => 'array',
            'is_active' => 'boolean',
            'last_delivery_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<WebhookDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }
}
