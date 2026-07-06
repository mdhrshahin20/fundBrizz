<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Donor;
use App\Models\FeatureFlag;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Audit;
use App\Support\FeatureFlags;
use App\Support\PlanFeatures;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Feature Flag Engine: super-admins create runtime flags and roll each out by
 * status (on/off/partial), a percentage bucket, or explicit per-workspace
 * targeting, with a kill switch. Distinct from plan entitlements (gated by tier),
 * which are shown here as a read-only reference alongside live usage metering.
 */
class FeatureFlagController extends Controller
{
    public function index(): Response
    {
        $plans = Plan::query()->orderBy('sort_order')->get();

        // Plan × entitlement-flag reference matrix (rows = flags, cols = plans).
        $matrix = [];
        foreach (PlanFeatures::flags() as $key => $label) {
            $row = ['key' => $key, 'label' => $label, 'plans' => []];
            foreach ($plans as $plan) {
                $row['plans'][$plan->id] = $plan->allowsFeature($key);
            }
            $matrix[] = $row;
        }

        return Inertia::render('admin/features', [
            // Runtime feature-flag engine.
            'features' => FeatureFlag::query()->orderBy('name')->get()->map(fn (FeatureFlag $f): array => [
                'id' => $f->id,
                'key' => $f->key,
                'name' => $f->name,
                'description' => $f->description,
                'status' => $f->status,
                'rollout_percentage' => $f->rollout_percentage,
                'enabled_tenants' => $f->enabled_tenants ?? [],
                'disabled_tenants' => $f->disabled_tenants ?? [],
                'is_active' => $f->is_active,
            ])->all(),
            // @phpstan-ignore-next-line argument.type (TenantCollection isn't generically typed)
            'tenants' => Tenant::query()->orderBy('name')->get()->map(fn (Tenant $t): array => [
                'id' => (string) $t->getTenantKey(),
                'name' => $t->name,
            ])->all(),
            // Plan-entitlement reference + usage metering.
            'flags' => $matrix,
            'plans' => $plans->map(fn (Plan $p): array => ['id' => $p->id, 'name' => $p->name])->all(),
            'usage' => $this->usage($plans->keyBy('id')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in([FeatureFlag::STATUS_ON, FeatureFlag::STATUS_OFF, FeatureFlag::STATUS_PARTIAL])],
            'rollout_percentage' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $key = Str::of($data['name'])->slug('_')->toString();

        if ($key === '' || FeatureFlag::query()->where('key', $key)->exists()) {
            return back()->withErrors(['name' => 'A flag with a similar name already exists.']);
        }

        FeatureFlag::query()->create([
            'key' => $key,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'status' => $data['status'],
            'rollout_percentage' => $data['rollout_percentage'] ?? 0,
            'is_active' => true,
        ]);

        FeatureFlags::flushCache();
        Audit::record('feature_flag.created', 'features', $key, $data);

        return back()->with('status', "Feature “{$data['name']}” created.");
    }

    public function update(Request $request, FeatureFlag $featureFlag): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in([FeatureFlag::STATUS_ON, FeatureFlag::STATUS_OFF, FeatureFlag::STATUS_PARTIAL])],
            'rollout_percentage' => ['nullable', 'integer', 'min:0', 'max:100'],
            'enabled_tenants' => ['array'],
            'enabled_tenants.*' => ['string'],
            'disabled_tenants' => ['array'],
            'disabled_tenants.*' => ['string'],
            'is_active' => ['required', 'boolean'],
        ]);

        $featureFlag->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'status' => $data['status'],
            'rollout_percentage' => $data['rollout_percentage'] ?? 0,
            'enabled_tenants' => array_values($data['enabled_tenants'] ?? []),
            'disabled_tenants' => array_values($data['disabled_tenants'] ?? []),
            'is_active' => $data['is_active'],
        ]);

        FeatureFlags::flushCache();
        Audit::record('feature_flag.updated', 'features', $featureFlag->key, ['status' => $featureFlag->status]);

        return back()->with('status', "“{$featureFlag->name}” updated.");
    }

    public function destroy(FeatureFlag $featureFlag): RedirectResponse
    {
        $key = $featureFlag->key;
        $featureFlag->delete();

        FeatureFlags::flushCache();
        Audit::record('feature_flag.deleted', 'features', $key);

        return back()->with('status', 'Feature flag deleted.');
    }

    /**
     * Per-workspace usage vs plan limits. Runs a lightweight count inside each
     * tenant database.
     *
     * @param  Collection<string, Plan>  $plans
     * @return list<array{tenant: string, plan: string|null, rows: list<array{label: string, used: int, limit: int|null}>}>
     */
    private function usage($plans): array
    {
        // @phpstan-ignore-next-line argument.type (TenantCollection isn't generically typed)
        return Tenant::query()->take(50)->get()->map(function (Tenant $tenant) use ($plans): array {
            $plan = $tenant->plan_id !== null ? $plans->get($tenant->plan_id) : null;

            $counts = $tenant->run(fn (): array => [
                'members' => User::query()->count(),
                'campaigns' => Campaign::query()->count(),
                'donors' => Donor::query()->count(),
            ]);

            $rows = [
                ['label' => 'Members', 'used' => $counts['members'], 'limit' => $plan?->limit(PlanFeatures::LIMIT_MEMBERS)],
                ['label' => 'Campaigns', 'used' => $counts['campaigns'], 'limit' => $plan?->limit(PlanFeatures::LIMIT_CAMPAIGNS)],
                ['label' => 'Donors', 'used' => $counts['donors'], 'limit' => $plan?->limit(PlanFeatures::LIMIT_DONORS)],
            ];

            return [
                'tenant' => $tenant->name,
                'plan' => $plan?->name,
                'rows' => $rows,
            ];
        })->all();
    }
}
