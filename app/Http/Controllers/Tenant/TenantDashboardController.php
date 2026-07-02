<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TenantDashboardController extends Controller
{
    /**
     * The tenant's main fundraising dashboard. Runs entirely against the tenant
     * database. All monetary amounts are returned in minor units (cents).
     */
    public function index(Request $request): Response
    {
        $tenant = tenant();

        $completed = Donation::query()->where('status', Donation::STATUS_COMPLETED);

        return Inertia::render('tenant/dashboard', [
            'workspace' => [
                'id' => $tenant->getTenantKey(),
                'name' => $tenant->name,
                'hostname' => $tenant->hostname(),
                'trial_ends_at' => $tenant->trial_ends_at,
            ],
            'stats' => [
                'members' => User::query()->count(),
                'campaigns' => Campaign::query()->count(),
                'active_campaigns' => Campaign::query()->where('status', Campaign::STATUS_ACTIVE)->count(),
                'donors' => Donor::query()->count(),
                'total_raised' => (int) $completed->clone()->sum('amount'),
                'donations' => (int) $completed->clone()->count(),
            ],
            'recentCampaigns' => Campaign::query()
                ->withSum(['donations as raised' => function ($query): void {
                    $query->where('status', Donation::STATUS_COMPLETED);
                }], 'amount')
                ->latest()
                ->take(5)
                ->get()
                ->map(fn (Campaign $campaign): array => [
                    'id' => $campaign->id,
                    'title' => $campaign->title,
                    'status' => $campaign->status,
                    'goal_amount' => $campaign->goal_amount,
                    'raised' => (int) ($campaign->getAttribute('raised') ?? 0),
                ]),
        ]);
    }
}
