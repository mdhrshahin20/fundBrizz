<?php

namespace App\Support;

use App\Models\TenantAuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Records member actions to the current tenant's activity log. Call from tenant
 * controllers after a state change: who did what, in which module, with the
 * optional before/after values. Recording is always on; VIEWING the log is the
 * plan-gated feature ({@see PlanFeatures::AUDIT_LOG}).
 */
class TenantAudit
{
    /**
     * Modules surfaced in the audit-log filter.
     */
    public const MODULE_MEMBERS = 'members';

    public const MODULE_ROLES = 'roles';

    public const MODULE_SETTINGS = 'settings';

    /**
     * @param  array<string, mixed>|null  $new
     * @param  array<string, mixed>|null  $old
     */
    public static function record(
        string $action,
        string $module,
        ?string $subject = null,
        ?array $new = null,
        ?array $old = null,
    ): void {
        $user = Auth::user();

        TenantAuditLog::query()->create([
            'user_id' => $user?->getAuthIdentifier(),
            'actor_name' => $user?->getAttribute('name'),
            'action' => $action,
            'module' => $module,
            'subject' => $subject,
            'changes' => ($old !== null || $new !== null) ? ['old' => $old, 'new' => $new] : null,
            'ip_address' => Request::ip(),
        ]);
    }
}
