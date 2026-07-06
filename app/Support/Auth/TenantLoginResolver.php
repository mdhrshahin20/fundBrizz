<?php

namespace App\Support\Auth;

use App\Models\Tenant;
use App\Models\TenantUserDirectory;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Stancl\Tenancy\Database\Models\ImpersonationToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves a tenant member signing in from the CENTRAL login: looks their email
 * up in the {@see TenantUserDirectory}, verifies the password inside each
 * candidate workspace, and returns a response that drops them into their
 * workspace (via a one-time impersonation token) — or a picker when the email
 * belongs to more than one workspace. Returns null when no workspace matches,
 * so the caller can fall through to the normal "invalid credentials" error.
 */
class TenantLoginResolver
{
    /**
     * The response that logs a tenant member in (or a workspace picker), or null
     * when no workspace matches the email + password.
     */
    public function attempt(string $email, string $password): ?Response
    {
        $email = Str::lower(trim($email));

        $entries = TenantUserDirectory::query()->where('email', $email)->get();

        if ($entries->isEmpty()) {
            return null;
        }

        /** @var list<array{tenant: Tenant, user_id: string}> $matches */
        $matches = [];

        foreach ($entries as $entry) {
            $tenant = Tenant::find($entry->tenant_id);

            if ($tenant === null || $tenant->isSuspended()) {
                continue;
            }

            $userId = $tenant->run(function () use ($email, $password): ?string {
                $user = User::query()->where('email', $email)->first();

                return ($user !== null && Hash::check($password, $user->password))
                    ? (string) $user->getKey()
                    : null;
            });

            if ($userId !== null) {
                $matches[] = ['tenant' => $tenant, 'user_id' => $userId];
            }
        }

        if ($matches === []) {
            return null;
        }

        if (count($matches) === 1) {
            return $this->enterWorkspace($matches[0]['tenant'], $matches[0]['user_id']);
        }

        // Multiple workspaces: present a picker of one-time entry links.
        $workspaces = array_map(fn (array $m): array => [
            'name' => $m['tenant']->name,
            'hostname' => $m['tenant']->hostname(),
            'url' => $this->workspaceEntryUrl($m['tenant'], $m['user_id']),
        ], $matches);

        return Inertia::render('auth/choose-workspace', ['workspaces' => $workspaces])
            ->toResponse(request());
    }

    /**
     * Redirect the browser straight into a single workspace.
     */
    private function enterWorkspace(Tenant $tenant, string $userId): Response
    {
        return Inertia::location($this->workspaceEntryUrl($tenant, $userId));
    }

    /**
     * A one-time impersonation URL on the workspace subdomain that establishes an
     * authenticated session and lands on the dashboard.
     */
    private function workspaceEntryUrl(Tenant $tenant, string $userId): string
    {
        $token = ImpersonationToken::create([
            'tenant_id' => $tenant->getTenantKey(),
            'user_id' => $userId,
            'redirect_url' => '/dashboard',
            'auth_guard' => 'web',
        ]);

        return $tenant->url('/welcome/'.$token->token);
    }
}
