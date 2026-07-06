<?php

namespace App\Observers;

use App\Models\TenantUserDirectory;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Keeps the central {@see TenantUserDirectory} in sync with tenant users. Only
 * acts when a User is created/updated/deleted INSIDE a tenant database (i.e. a
 * tenancy context is initialised) — central users (super-admins) are never
 * indexed, since they already sign in on the central domain.
 */
class UserDirectoryObserver
{
    public function created(User $user): void
    {
        if (! tenancy()->initialized) {
            return;
        }

        TenantUserDirectory::query()->updateOrCreate(
            ['tenant_id' => (string) tenant()->getTenantKey(), 'email' => Str::lower($user->email)],
            ['tenant_user_id' => (string) $user->getKey()],
        );
    }

    public function updated(User $user): void
    {
        if (! tenancy()->initialized || ! $user->wasChanged('email')) {
            return;
        }

        $tenantId = (string) tenant()->getTenantKey();
        $original = $user->getOriginal('email');

        if (is_string($original)) {
            TenantUserDirectory::query()
                ->where('tenant_id', $tenantId)
                ->where('email', Str::lower($original))
                ->delete();
        }

        TenantUserDirectory::query()->updateOrCreate(
            ['tenant_id' => $tenantId, 'email' => Str::lower($user->email)],
            ['tenant_user_id' => (string) $user->getKey()],
        );
    }

    public function deleted(User $user): void
    {
        if (! tenancy()->initialized) {
            return;
        }

        TenantUserDirectory::query()
            ->where('tenant_id', (string) tenant()->getTenantKey())
            ->where('email', Str::lower($user->email))
            ->delete();
    }
}
