<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\TenantAuditLog;
use App\Support\PlanFeatures;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only, filterable viewer over the workspace activity log. The log is
 * always recorded, but viewing it is plan-gated ({@see PlanFeatures::AUDIT_LOG}):
 * lower plans see an upsell instead of the entries.
 */
class AuditController extends Controller
{
    public function index(Request $request): Response
    {
        $planAllows = tenant()->planAllows(PlanFeatures::AUDIT_LOG);
        $module = $request->string('module')->toString();

        if (! $planAllows) {
            return Inertia::render('tenant/audit', [
                'planAllows' => false,
                'logs' => [
                    'data' => [],
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 30,
                    'from' => null,
                    'to' => null,
                    'total' => 0,
                    'prev_page_url' => null,
                    'next_page_url' => null,
                ],
                'modules' => [],
                'activeModule' => '',
            ]);
        }

        $logs = TenantAuditLog::query()
            ->when($module !== '', fn ($query) => $query->where('module', $module))
            ->latest()
            ->paginate(30)
            ->withQueryString()
            ->through(fn (TenantAuditLog $log): array => [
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

        return Inertia::render('tenant/audit', [
            'planAllows' => true,
            'logs' => $logs,
            'modules' => TenantAuditLog::query()->distinct()->orderBy('module')->pluck('module'),
            'activeModule' => $module,
        ]);
    }
}
