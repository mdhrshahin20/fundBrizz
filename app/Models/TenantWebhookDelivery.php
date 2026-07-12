<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One delivery attempt of a webhook event to an endpoint (tenant DB). Serves as
 * the delivery log and the source for replays.
 *
 * @property int $id
 * @property int $webhook_endpoint_id
 * @property string $event
 * @property array<string, mixed> $payload
 * @property string $status
 * @property int $attempts
 * @property int|null $response_code
 * @property string|null $response_body
 * @property Carbon|null $delivered_at
 * @property Carbon|null $created_at
 * @property-read TenantWebhookEndpoint $endpoint
 */
class TenantWebhookDelivery extends Model
{
    protected $table = 'webhook_deliveries';

    public const STATUS_PENDING = 'pending';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_FAILED = 'failed';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'attempts' => 'integer',
            'response_code' => 'integer',
            'delivered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<TenantWebhookEndpoint, $this>
     */
    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(TenantWebhookEndpoint::class, 'webhook_endpoint_id');
    }
}
