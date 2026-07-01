<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TenantDashboardController extends Controller
{
    /**
     * The tenant's main dashboard. Runs entirely against the tenant database.
     */
    public function index(Request $request): Response
    {
        $tenant = tenant();

        return Inertia::render('tenant/dashboard', [
            'workspace' => [
                'id' => $tenant->getTenantKey(),
                'name' => $tenant->name,
                'hostname' => $tenant->hostname(),
                'trial_ends_at' => $tenant->trial_ends_at,
            ],
            'stats' => [
                'members' => User::count(),
            ],
        ]);
    }
}
