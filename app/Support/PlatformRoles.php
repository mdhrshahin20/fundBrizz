<?php

namespace App\Support;

use App\Models\PlatformRole;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The platform RBAC. The permission GROUPS are fixed (they map to admin sections
 * that exist in the app); which groups a role can access is DYNAMIC — stored in
 * the `platform_roles` table and editable by super-admins. Enforced by the
 * `platform.can` middleware via {@see User::canAccessPlatformGroup()}.
 */
class PlatformRoles
{
    public const GROUPS = ['Billing', 'Customers', 'Plans', 'Coupons', 'Invoices', 'Settings', 'Analytics', 'Logs', 'Content'];

    private const CACHE_KEY = 'platform.roles.matrix';

    /**
     * Built-in fallbacks used if the roles table is unavailable (e.g. mid-migration).
     *
     * @var array<string, list<string>>
     */
    private const FALLBACK = [
        'owner' => self::GROUPS,
        'super_admin' => self::GROUPS,
        'finance' => ['Billing', 'Invoices', 'Analytics'],
        'support' => ['Customers', 'Logs'],
        'developer' => ['Settings', 'Logs'],
        'viewer' => ['Analytics'],
    ];

    /**
     * Role name → permission groups, from the DB (cached). Busted on any change.
     *
     * @return array<string, list<string>>
     */
    public static function matrix(): array
    {
        try {
            /** @var array<string, list<string>> $matrix */
            $matrix = Cache::rememberForever(self::CACHE_KEY, fn (): array => PlatformRole::query()
                ->get()
                ->mapWithKeys(fn (PlatformRole $role): array => [$role->name => array_values($role->permissions)])
                ->all());

            return $matrix !== [] ? $matrix : self::FALLBACK;
        } catch (Throwable) {
            return self::FALLBACK;
        }
    }

    /**
     * @return list<string>
     */
    public static function groupsFor(string $role): array
    {
        return self::matrix()[$role] ?? [];
    }

    public static function roleCan(string $role, string $group): bool
    {
        return in_array($group, self::groupsFor($role), true);
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
