<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Tenant\TenantDashboardController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The "/dashboard" entry point, shared by both contexts (see HomeController for
 * why routes aren't domain-constrained):
 *  - Tenant subdomain: the tenant app dashboard, gated by suspension + an active
 *    subscription/trial.
 *  - Central domain: the platform operator's dashboard.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        if (! tenancy()->initialized) {
            // Platform operators belong in the super-admin panel, not the
            // generic central dashboard.
            if ($request->user()?->isSuperAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            return Inertia::render('dashboard');
        }

        $tenant = tenant();

        abort_if($tenant->isSuspended(), 403, 'This workspace has been suspended.');

        if (! $tenant->subscribed() && ! $tenant->onGenericTrial()) {
            return redirect()->route('tenant.billing.show');
        }

        return app(TenantDashboardController::class)->index($request);
    }
}
