<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Records sensitive platform actions to the audit log. Call from super-admin
 * controllers after a state change: who did what, in which module, with the
 * before/after values.
 */
class Audit
{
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

        AuditLog::query()->create([
            'user_id' => $user?->getAuthIdentifier(),
            'actor_name' => $user?->getAttribute('name'),
            'action' => $action,
            'module' => $module,
            'subject' => $subject,
            'changes' => ($old !== null || $new !== null) ? ['old' => $old, 'new' => $new] : null,
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 255),
        ]);
    }
}
