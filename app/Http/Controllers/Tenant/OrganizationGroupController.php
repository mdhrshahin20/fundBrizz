<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Support\Analytics\EnterpriseOverview;
use App\Support\PlanFeatures;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Org-of-orgs console: a combined overview of every workspace in the current
 * tenant's enterprise account. Plan-gated ({@see PlanFeatures::MULTI_WORKSPACE});
 * the page renders for everyone so standalone/lower-plan workspaces see the
 * appropriate empty or upsell state.
 */
class OrganizationGroupController extends Controller
{
    public function index(EnterpriseOverview $overview): Response
    {
        $tenant = tenant();
        $planAllows = $tenant->planAllows(PlanFeatures::MULTI_WORKSPACE);
        $workspaces = $tenant->groupWorkspaces();

        $inGroup = $workspaces->count() > 1;
        $account = $tenant->enterpriseAccount;

        return Inertia::render('tenant/organizations', [
            'planAllows' => $planAllows,
            'inGroup' => $inGroup,
            'accountName' => $account?->name,
            'currentTenantId' => (string) $tenant->getTenantKey(),
            'overview' => $planAllows && $inGroup
                ? $overview->build($workspaces)
                : ['workspaces' => [], 'totals' => [
                    'workspaces' => 0, 'donors' => 0, 'raised' => 0, 'campaigns' => 0,
                ]],
        ]);
    }
}
