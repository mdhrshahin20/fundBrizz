<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only, filterable viewer over the platform audit log.
 */
class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $module = $request->string('module')->toString();

        $logs = AuditLog::query()
            ->when($module !== '', fn ($query) => $query->where('module', $module))
            ->latest()
            ->paginate(30)
            ->withQueryString()
            ->through(fn (AuditLog $log): array => [
                'id' => $log->id,
                'actor' => $log->actor_name,
                'action' => $log->action,
                'module' => $log->module,
                'subject' => $log->subject,
                'changes' => $log->changes,
                'ip' => $log->ip_address,
                'at' => $log->created_at->diffForHumans(),
                'at_exact' => $log->created_at->toDateTimeString(),
            ]);

        return Inertia::render('admin/audit', [
            'logs' => $logs,
            'modules' => AuditLog::query()->distinct()->orderBy('module')->pluck('module'),
            'activeModule' => $module,
        ]);
    }
}
