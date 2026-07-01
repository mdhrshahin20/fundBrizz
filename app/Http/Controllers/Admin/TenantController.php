<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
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
        $tenants = Tenant::latest()->get()->map(fn (Tenant $tenant): array => [
            'id' => $tenant->getTenantKey(),
            'name' => $tenant->name,
            'hostname' => $tenant->hostname(),
            'owner_email' => $tenant->owner_email,
            'subscribed' => $tenant->subscribed(),
            'on_trial' => $tenant->onGenericTrial(),
            'suspended' => $tenant->isSuspended(),
            'created_at' => $tenant->created_at->toDateString(),
        ])->all();

        return Inertia::render('admin/tenants', [
            'tenants' => $tenants,
        ]);
    }

    public function suspend(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['suspended_at' => now()]);

        return back()->with('status', "{$tenant->name} suspended.");
    }

    public function unsuspend(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['suspended_at' => null]);

        return back()->with('status', "{$tenant->name} reactivated.");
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
        $tenant->delete();

        return back()->with('status', 'Workspace permanently deleted.');
    }
}
