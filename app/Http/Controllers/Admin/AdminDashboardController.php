<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\Tenant;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    /**
     * Platform-wide metrics for the super-admin dashboard (central data).
     */
    public function index(): Response
    {
        // @phpstan-ignore-next-line argument.type (stancl's TenantCollection isn't generically typed as <Tenant>)
        $recentTenants = Tenant::latest()->take(5)->get()->map(fn (Tenant $tenant): array => [
            'id' => $tenant->getTenantKey(),
            'name' => $tenant->name,
            'hostname' => $tenant->hostname(),
            'created_at' => $tenant->created_at->toDateString(),
        ])->all();

        return Inertia::render('admin/dashboard', [
            'metrics' => [
                'tenants' => Tenant::count(),
                'active_subscriptions' => Subscription::query()->active()->distinct('tenant_id')->count('tenant_id'),
                'on_trial' => Tenant::whereNull('suspended_at')
                    ->where('trial_ends_at', '>', now())
                    ->count(),
                'suspended' => Tenant::whereNotNull('suspended_at')->count(),
            ],
            'recentTenants' => $recentTenants,
        ]);
    }
}
