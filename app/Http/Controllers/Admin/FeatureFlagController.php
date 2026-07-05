<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Donor;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlanFeatures;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A read-only overview of which plan unlocks which feature flag, plus live usage
 * metering (campaigns / donors / members) for each workspace against its plan
 * limits. Editing a plan's flags happens in the Plans editor.
 */
class FeatureFlagController extends Controller
{
    public function index(): Response
    {
        $plans = Plan::query()->orderBy('sort_order')->get();

        $flags = PlanFeatures::flags();
        $limits = PlanFeatures::limits();

        // Feature matrix: rows = flags, columns = plans.
        $matrix = [];
        foreach ($flags as $key => $label) {
            $row = ['key' => $key, 'label' => $label, 'plans' => []];
            foreach ($plans as $plan) {
                $row['plans'][$plan->id] = $plan->allowsFeature($key);
            }
            $matrix[] = $row;
        }

        return Inertia::render('admin/features', [
            'flags' => $matrix,
            'limitKeys' => array_values($limits),
            'plans' => $plans->map(fn (Plan $p): array => [
                'id' => $p->id,
                'name' => $p->name,
            ])->all(),
            'usage' => $this->usage($plans->keyBy('id')),
        ]);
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
                ['label' => 'Donors', 'used' => $counts['donors'], 'limit' => null],
            ];

            return [
                'tenant' => $tenant->name,
                'plan' => $plan?->name,
                'rows' => $rows,
            ];
        })->all();
    }
}
