<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Audit;
use App\Support\PlanFeatures;
use App\Support\PlatformSettings;
use App\Support\RolesAndPermissions;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Stancl\Tenancy\Database\Models\ImpersonationToken;

class TenantController extends Controller
{
    /**
     * List every tenant on the platform (central data).
     */
    public function index(): Response
    {
        // @phpstan-ignore-next-line argument.type (stancl's TenantCollection isn't generically typed as <Tenant>)
        $tenants = Tenant::with('plan')->latest()->get()->map(fn (Tenant $tenant): array => [
            'id' => $tenant->getTenantKey(),
            'name' => $tenant->name,
            'hostname' => $tenant->hostname(),
            'url' => $tenant->url(),
            'owner_email' => $tenant->owner_email,
            'plan' => $tenant->plan?->name,
            'subscribed' => $tenant->subscribed(),
            'on_trial' => $tenant->onGenericTrial(),
            'suspended' => $tenant->isSuspended(),
            'created_at' => $tenant->created_at->toDateString(),
        ])->all();

        return Inertia::render('admin/tenants', [
            'tenants' => $tenants,
        ]);
    }

    /**
     * A single tenant's detail: owner, plan, subscription, and resource usage
     * measured against the plan's limits (read-only insight for support).
     */
    public function show(Tenant $tenant): Response
    {
        $subscription = $tenant->subscription();

        [$memberCount, $campaignCount] = $tenant->run(function (): array {
            return [
                User::count(),
                Campaign::count(),
            ];
        });

        return Inertia::render('admin/tenant-detail', [
            'tenant' => [
                'id' => $tenant->getTenantKey(),
                'name' => $tenant->name,
                'hostname' => $tenant->hostname(),
                'url' => $tenant->url(),
                'owner_name' => $tenant->owner_name,
                'owner_email' => $tenant->owner_email,
                'suspended' => $tenant->isSuspended(),
                'created_at' => $tenant->created_at->toDateString(),
                'trial_ends_at' => $tenant->trial_ends_at?->toDateString(),
            ],
            'plan' => $tenant->plan ? [
                'id' => $tenant->plan->id,
                'name' => $tenant->plan->name,
            ] : null,
            'subscription' => [
                'active' => $tenant->subscribed(),
                'on_trial' => $tenant->onGenericTrial(),
                'on_grace_period' => (bool) $subscription?->onGracePeriod(),
                'canceled' => (bool) $subscription?->canceled(),
                'status' => $subscription?->stripe_status,
                'ends_at' => $subscription?->ends_at?->toDateString(),
            ],
            'usage' => [
                'members' => ['used' => $memberCount, 'limit' => $tenant->planLimit(PlanFeatures::LIMIT_MEMBERS)],
                'campaigns' => ['used' => $campaignCount, 'limit' => $tenant->planLimit(PlanFeatures::LIMIT_CAMPAIGNS)],
            ],
            'flags' => collect(PlanFeatures::flags())
                ->map(fn (string $label, string $key) => [
                    'key' => $key,
                    'label' => $label,
                    'enabled' => $tenant->planAllows($key),
                ])
                ->values(),
        ]);
    }

    public function suspend(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['suspended_at' => now()]);

        Audit::record('tenant.suspended', 'tenants', $tenant->name);

        return back()->with('status', "{$tenant->name} suspended.");
    }

    public function unsuspend(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['suspended_at' => null]);

        Audit::record('tenant.reactivated', 'tenants', $tenant->name);

        return back()->with('status', "{$tenant->name} reactivated.");
    }

    /**
     * Support action: restart a workspace's trial and reactivate it.
     */
    public function resetTrial(Tenant $tenant): RedirectResponse
    {
        $days = PlatformSettings::int('default_trial_days') ?: 14;

        $tenant->update([
            'trial_ends_at' => now()->addDays($days),
            'suspended_at' => null,
        ]);

        Audit::record('tenant.trial_reset', 'tenants', $tenant->name, ['trial_days' => $days]);

        return back()->with('status', "Trial reset to {$days} days for {$tenant->name}.");
    }

    /**
     * Log in as a tenant's owner via a one-time impersonation token.
     */
    public function loginAs(Tenant $tenant): RedirectResponse
    {
        $ownerId = $tenant->run(function () {
            return User::role(RolesAndPermissions::OWNER)->value('id')
                ?? User::query()->min('id');
        });

        if (! $ownerId) {
            return back()->with('status', 'This workspace has no users to impersonate.');
        }

        $token = ImpersonationToken::create([
            'tenant_id' => $tenant->getTenantKey(),
            'user_id' => (string) $ownerId,
            'redirect_url' => '/dashboard',
            'auth_guard' => 'web',
        ]);

        return redirect()->away($tenant->url('/welcome/'.$token->token));
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $name = $tenant->name;
        $tenant->delete();

        Audit::record('tenant.deleted', 'tenants', $name);

        return back()->with('status', 'Workspace permanently deleted.');
    }
}
