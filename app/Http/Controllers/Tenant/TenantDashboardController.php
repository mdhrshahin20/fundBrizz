<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\PaymentGateway;
use App\Models\User;
use App\Support\ActivationChecklist;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class TenantDashboardController extends Controller
{
    /**
     * The tenant's main fundraising dashboard. Runs entirely against the tenant
     * database. All monetary amounts are returned in minor units (cents). KPI
     * cards compare the last 30 days against the prior 30 days.
     */
    public function index(Request $request): Response
    {
        $tenant = tenant();

        $now = Carbon::now();
        $currentFrom = $now->copy()->subDays(29)->startOfDay();
        $previousFrom = $now->copy()->subDays(59)->startOfDay();
        $previousTo = $now->copy()->subDays(30)->endOfDay();

        $current = $this->metrics($currentFrom, $now);
        $previous = $this->metrics($previousFrom, $previousTo);

        return Inertia::render('tenant/dashboard', [
            'workspace' => [
                'id' => $tenant->getTenantKey(),
                'name' => $tenant->name,
                'hostname' => $tenant->hostname(),
                'trial_ends_at' => $tenant->trial_ends_at,
            ],
            'totals' => [
                'members' => User::query()->count(),
                'campaigns' => Campaign::query()->count(),
                'active_campaigns' => Campaign::query()->where('status', Campaign::STATUS_ACTIVE)->count(),
                'donors' => Donor::query()->count(),
                'lifetime_raised' => (int) Donation::query()->where('status', Donation::STATUS_COMPLETED)->sum('amount'),
            ],
            'kpis' => [
                'raised' => $this->stat($current['raised'], $previous['raised']),
                'donations' => $this->stat($current['count'], $previous['count']),
                'donors' => $this->stat($current['donors'], $previous['donors']),
                'avg_gift' => $this->stat($current['avg'], $previous['avg']),
            ],
            'series' => $this->dailySeries($currentFrom, $now),
            'recentDonations' => $this->recentDonations(),
            'topCampaigns' => $this->topCampaigns(),
            'paymentReadiness' => PaymentGateway::current()->readiness($tenant->connectReady()),
            'setup' => ActivationChecklist::for($tenant),
            'currency' => $tenant->currency ?? 'USD',
        ]);
    }

    /**
     * Headline totals for a window.
     *
     * @return array{raised: int, count: int, donors: int, avg: int}
     */
    private function metrics(CarbonInterface $from, CarbonInterface $to): array
    {
        $base = Donation::query()
            ->where('status', Donation::STATUS_COMPLETED)
            ->whereBetween('donated_at', [$from, $to]);

        $raised = (int) (clone $base)->sum('amount');
        $count = (clone $base)->count();
        $donors = (int) (clone $base)->distinct('donor_id')->count('donor_id');

        return [
            'raised' => $raised,
            'count' => $count,
            'donors' => $donors,
            'avg' => $count > 0 ? intdiv($raised, $count) : 0,
        ];
    }

    /**
     * A KPI payload: the value plus its percentage change vs the prior period.
     *
     * @return array{value: int, change: float|null}
     */
    private function stat(int $current, int $previous): array
    {
        return [
            'value' => $current,
            'change' => $this->percentChange($current, $previous),
        ];
    }

    private function percentChange(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return $current === 0 ? 0.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    /**
     * Daily raised/count buckets across the window for the trend chart.
     *
     * @return list<array{date: string, label: string, raised: int, count: int}>
     */
    private function dailySeries(CarbonInterface $from, CarbonInterface $to): array
    {
        /** @var array<string, array{date: string, label: string, raised: int, count: int}> $buckets */
        $buckets = [];
        $cursor = $from->copy()->startOfDay();

        while ($cursor->lessThanOrEqualTo($to)) {
            $buckets[$cursor->toDateString()] = [
                'date' => $cursor->toDateString(),
                'label' => $cursor->format('M j'),
                'raised' => 0,
                'count' => 0,
            ];
            $cursor->addDay();
        }

        Donation::query()
            ->where('status', Donation::STATUS_COMPLETED)
            ->whereBetween('donated_at', [$from, $to])
            ->get(['amount', 'donated_at'])
            ->each(function (Donation $donation) use (&$buckets): void {
                $key = $donation->donated_at?->toDateString();

                if ($key !== null && isset($buckets[$key])) {
                    $buckets[$key]['raised'] += $donation->amount;
                    $buckets[$key]['count']++;
                }
            });

        return array_values($buckets);
    }

    /**
     * The most recent completed gifts across all campaigns.
     *
     * @return array<int, array{id: int, donor: string|null, campaign: string|null, amount: int, currency: string, frequency: string, donated_at: string|null}>
     */
    private function recentDonations(): array
    {
        return Donation::query()
            ->where('status', Donation::STATUS_COMPLETED)
            ->with(['campaign:id,title', 'donor:id,name'])
            ->latest('donated_at')
            ->latest('id')
            ->take(6)
            ->get()
            ->map(fn (Donation $donation): array => [
                'id' => $donation->id,
                'donor' => $donation->is_anonymous ? null : $donation->donor?->name,
                'campaign' => $donation->campaign?->title,
                'amount' => $donation->amount,
                'currency' => $donation->currency,
                'frequency' => $donation->frequency,
                'donated_at' => $donation->donated_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * The five campaigns that have raised the most (all-time), with progress.
     *
     * @return array<int, array{id: int, title: string, status: string, goal_amount: int, currency: string, raised: int, donations_count: int}>
     */
    private function topCampaigns(): array
    {
        return Campaign::query()
            ->withSum(['donations as raised' => function ($query): void {
                $query->where('status', Donation::STATUS_COMPLETED);
            }], 'amount')
            ->withCount(['donations as donations_count' => function ($query): void {
                $query->where('status', Donation::STATUS_COMPLETED);
            }])
            ->orderByDesc('raised')
            ->take(5)
            ->get()
            ->map(fn (Campaign $campaign): array => [
                'id' => $campaign->id,
                'title' => $campaign->title,
                'status' => $campaign->status,
                'goal_amount' => $campaign->goal_amount,
                'currency' => $campaign->currency,
                'raised' => (int) ($campaign->getAttribute('raised') ?? 0),
                'donations_count' => (int) $campaign->getAttribute('donations_count'),
            ])
            ->all();
    }
}
