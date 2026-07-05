<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A single delivery attempt of a platform webhook (central DB).
 *
 * @property int $id
 * @property int $webhook_endpoint_id
 * @property string $event
 * @property string $status
 * @property int|null $response_code
 * @property array<string, mixed>|null $payload
 */
class WebhookDelivery extends Model
{
    use CentralConnection;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }
}
