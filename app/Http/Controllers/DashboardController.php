<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Tenant\TenantDashboardController;
use App\Support\RolesAndPermissions;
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
            // Platform operators belong in the admin panel, not the generic
            // central dashboard.
            if ($request->user()?->isPlatformStaff()) {
                return redirect()->route('admin.dashboard');
            }

            return Inertia::render('dashboard');
        }

        $tenant = tenant();

        abort_if($tenant->isSuspended(), 403, 'This workspace has been suspended.');

        // First-run: walk a new org through the onboarding wizard before the app.
        // Only the person who can configure the org is sent there.
        if (! $tenant->isOnboarded() && $request->user()->can(RolesAndPermissions::SETTINGS_MANAGE)) {
            return redirect()->route('tenant.onboarding.show');
        }

        if (! $tenant->hasActiveSubscription() && ! $tenant->onGenericTrial()) {
            return redirect()->route('tenant.billing.show');
        }

        return app(TenantDashboardController::class)->index($request);
    }
}
