<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterWorkspaceRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlatformSettings;
use App\Support\RolesAndPermissions;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;
use Stancl\Tenancy\Database\Models\ImpersonationToken;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class WorkspaceRegistrationController extends Controller
{
    /**
     * Number of days a brand-new workspace can be used before a paid plan is
     * required. Billing enforcement is added in the billing phase.
     */
    private const TRIAL_DAYS = 14;

    /**
     * Show the "create your workspace" form (central domain).
     */
    public function create(): Response
    {
        return Inertia::render('auth/register-workspace', [
            'centralDomain' => Tenant::centralDomain(),
        ]);
    }

    /**
     * Provision a new tenant: central record, subdomain, isolated database, and
     * the owner user inside that database — then drop the owner straight into
     * their new workspace via a one-time impersonation token.
     */
    public function store(RegisterWorkspaceRequest $request): HttpResponse
    {
        $data = $request->validated();

        $tenant = Tenant::create([
            'name' => $data['name'],
            'owner_name' => $data['owner_name'],
            'owner_email' => $data['owner_email'],
            'trial_ends_at' => now()->addDays(PlatformSettings::int('default_trial_days') ?: self::TRIAL_DAYS),
        ]);

        // Creating the domain record wires the subdomain to the tenant. The
        // tenant's database has already been created & migrated synchronously by
        // the TenantCreated pipeline (see TenancyServiceProvider).
        $tenant->domains()->create(['domain' => $data['subdomain']]);

        // Seed the owner user *inside* the tenant database and grant the Owner
        // role (roles were seeded by the TenantCreated pipeline above).
        $ownerId = $tenant->run(function () use ($data): int {
            $owner = User::create([
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'password' => Hash::make($data['password']),
                'email_verified_at' => now(),
            ]);

            $owner->assignRole(RolesAndPermissions::OWNER);

            return $owner->getKey();
        });

        // Issue a short-lived impersonation token and bounce the browser to the
        // tenant subdomain, where it is exchanged for an authenticated session.
        // Inertia::location() forces a full-page visit (409 + X-Inertia-Location)
        // so the client hard-navigates cross-domain instead of following the
        // redirect over XHR, which the browser would block by CORS.
        $token = ImpersonationToken::create([
            'tenant_id' => $tenant->getTenantKey(),
            'user_id' => (string) $ownerId,
            'redirect_url' => '/dashboard',
            'auth_guard' => 'web',
        ]);

        return Inertia::location($tenant->url('/welcome/'.$token->token));
    }
}
