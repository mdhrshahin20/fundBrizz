<?php

namespace App\Models;

use App\Support\Push\PushSender;
use Illuminate\Database\Eloquent\Model;

/**
 * A browser web-push subscription (tenant DB). Uniquely identified by a hash of
 * its push-service endpoint; {@see PushSender} delivers to it.
 *
 * @property int $id
 * @property string $endpoint
 * @property string $endpoint_hash
 * @property string $public_key
 * @property string $auth_token
 * @property int|null $user_id
 */
class PushSubscription extends Model
{
    protected $guarded = [];
}
