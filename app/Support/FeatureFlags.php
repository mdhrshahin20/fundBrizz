<?php

namespace App\Support;

use App\Models\FeatureFlag;
use Illuminate\Support\Collection;

/**
 * The runtime feature-flag engine's read API. Resolve a flag for the current (or
 * a given) workspace anywhere in the app:
 *
 *   if (FeatureFlags::enabled('new_donation_form')) { ... }
 *
 * Flags are memoised per request. They are NOT persisted in the cache because the
 * cache store is per-tenant on tenant subdomains — a central flush wouldn't clear
 * a tenant's copy. The set of flags is small, so a single query per request is
 * cheap and always correct.
 */
class FeatureFlags
{
    /** @var Collection<int, FeatureFlag>|null */
    private static ?Collection $memo = null;

    /**
     * All feature flags (memoised for the request).
     *
     * @return Collection<int, FeatureFlag>
     */
    public static function all(): Collection
    {
        return self::$memo ??= FeatureFlag::query()->orderBy('name')->get();
    }

    /**
     * Whether a flag is enabled for a workspace. Defaults to the active tenant
     * when a tenancy context is initialised, otherwise the central (null) context.
     */
    public static function enabled(string $key, ?string $tenantId = null): bool
    {
        $tenantId ??= tenancy()->initialized ? (string) tenant()->getTenantKey() : null;

        $flag = self::all()->firstWhere('key', $key);

        return $flag !== null && $flag->isEnabledFor($tenantId);
    }

    /**
     * The resolved key => bool map for a workspace, for sharing to the frontend.
     *
     * @return array<string, bool>
     */
    public static function map(?string $tenantId): array
    {
        return self::all()
            ->mapWithKeys(fn (FeatureFlag $flag): array => [$flag->key => $flag->isEnabledFor($tenantId)])
            ->all();
    }

    /**
     * Drop the per-request memo (call after mutating flags in the same request).
     */
    public static function flushCache(): void
    {
        self::$memo = null;
    }
}
