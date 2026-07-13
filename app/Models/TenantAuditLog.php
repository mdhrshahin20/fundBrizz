<?php

namespace App\Models;

use App\Support\TenantAudit;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * An immutable record of a member action inside a tenant workspace (tenant DB).
 * Written via {@see TenantAudit}. Uses the default connection so it
 * lands in the active tenant database (unlike the central {@see AuditLog}).
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $actor_name
 * @property string $action
 * @property string $module
 * @property string|null $subject
 * @property array{old?: mixed, new?: mixed}|null $changes
 * @property string|null $ip_address
 * @property CarbonInterface $created_at
 */
class TenantAuditLog extends Model
{
    protected $table = 'audit_logs';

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
