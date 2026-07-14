<?php

namespace App\Http\Middleware;

use App\Support\FeatureFlags;
use App\Support\PlanFeatures;
use App\Support\PlatformSettings;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                // The current user's tenant role & permissions (empty in the
                // central context). Drives conditional UI in the tenant app.
                'role' => tenancy()->initialized && $request->user()
                    ? $request->user()->getRoleNames()->first()
                    : null,
                'permissions' => tenancy()->initialized && $request->user()
                    ? $request->user()->getAllPermissions()->pluck('name')->values()
                    : [],
                // Platform-operator context (central only): which admin sections
                // this staff member may access. Drives the admin sidebar.
                'platform' => ! tenancy()->initialized && $request->user()?->isPlatformStaff()
                    ? [
                        'role' => $request->user()->platformRole(),
                        'groups' => $request->user()->platformGroups(),
                    ]
                    : null,
            ],
            // Present on tenant subdomains; null in the central context. Lets any
            // tenant page / layout show the current workspace and gate features
            // by the plan's entitlements (flags & limits).
            'tenant' => tenancy()->initialized ? [
                'id' => tenant()->getTenantKey(),
                'name' => tenant()->name,
                'hostname' => tenant()->hostname(),
                'branding' => tenant()->branding(),
                'white_label' => tenant()->whiteLabel(),
                'entitlements' => [
                    'flags' => collect(array_keys(PlanFeatures::flags()))
                        ->mapWithKeys(fn (string $flag) => [$flag => tenant()->planAllows($flag)])
                        ->all(),
                    'limits' => collect(array_keys(PlanFeatures::limits()))
                        ->mapWithKeys(fn (string $key) => [$key => tenant()->planLimit($key)])
                        ->all(),
                ],
                // Runtime feature flags resolved for this workspace (rollout engine).
                'features' => FeatureFlags::map((string) tenant()->getTenantKey()),
                // Whether the current member has finished/skipped the guided tour.
                'tour_completed' => (bool) $request->user()?->tour_completed_at,
                // Web-push public (VAPID) key for opt-in subscriptions; null when unset.
                'push_public_key' => ($k = (string) PlatformSettings::get('vapid_public_key')) !== '' ? $k : null,
            ] : null,
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
                'error' => fn () => $request->session()->get('error'),
                // One-time secrets surfaced right after creation (never persisted).
                'new_api_key' => fn () => $request->session()->get('new_api_key'),
                'new_staff_password' => fn () => $request->session()->get('new_staff_password'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
