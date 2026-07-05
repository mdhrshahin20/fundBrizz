<?php

namespace App\Models;

use App\Support\Audit;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * An immutable record of a sensitive platform action (central DB). Written via
 * {@see Audit}.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $actor_name
 * @property string $action
 * @property string $module
 * @property string|null $subject
 * @property array{old?: mixed, new?: mixed}|null $changes
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property CarbonInterface $created_at
 */
class AuditLog extends Model
{
    use CentralConnection;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'changes' => 'array',
        ];
    }
}
