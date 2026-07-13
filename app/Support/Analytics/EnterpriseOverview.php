<?php

namespace App\Support\Analytics;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Tenant;
use Illuminate\Support\Collection as SupportCollection;
use Stancl\Tenancy\Database\TenantCollection;

/**
 * Aggregates headline fundraising metrics across every workspace in an
 * enterprise account (org-of-orgs). Each workspace's numbers are read inside its
 * own tenant database via {@see Tenant::run()}; the caller stays in whatever
 * context it started in.
 */
class EnterpriseOverview
{
    /**
     * @param  SupportCollection<int, Tenant>|TenantCollection  $tenants
     * @return array{
     *     workspaces: list<array{id: string, name: string, url: string|null, donors: int, raised: int, campaigns: int}>,
     *     totals: array{workspaces: int, donors: int, raised: int, campaigns: int}
     * }
     */
    public function build(SupportCollection|TenantCollection $tenants): array
    {
        $workspaces = [];

        foreach ($tenants as $tenant) {
            /** @var Tenant $tenant */
            /** @var array{donors: int, raised: int, campaigns: int} $stats */
            $stats = $tenant->run(fn (): array => [
                'donors' => Donor::query()->count(),
                'raised' => (int) Donation::query()
                    ->where('status', Donation::STATUS_COMPLETED)
                    ->sum('amount'),
                'campaigns' => Campaign::query()
                    ->where('status', Campaign::STATUS_ACTIVE)
                    ->count(),
            ]);

            $workspaces[] = [
                'id' => (string) $tenant->getTenantKey(),
                'name' => (string) $tenant->name,
                'url' => $tenant->url('/dashboard'),
                'donors' => $stats['donors'],
                'raised' => $stats['raised'],
                'campaigns' => $stats['campaigns'],
            ];
        }

        return [
            'workspaces' => $workspaces,
            'totals' => [
                'workspaces' => count($workspaces),
                'donors' => (int) array_sum(array_column($workspaces, 'donors')),
                'raised' => (int) array_sum(array_column($workspaces, 'raised')),
                'campaigns' => (int) array_sum(array_column($workspaces, 'campaigns')),
            ],
        ];
    }
}
