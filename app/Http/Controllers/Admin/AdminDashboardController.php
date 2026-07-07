<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\BusinessProfile;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The platform (super-admin) business dashboard: recurring-revenue metrics,
 * subscription trends, and workspace lifecycle counts. Every figure is derived
 * from the local plans / subscriptions / tenants tables — no Stripe API calls.
 * This layer operates the SaaS itself and never touches tenant donation data.
 */
class AdminDashboardController extends Controller
{
    public function index(): Response
    {
        /** @var Collection<string, Plan> $plans */
        $plans = Plan::all()->keyBy('id');

        $activeSubscriptions = Subscription::query()->active()->get();
        $allSubscriptions = Subscription::query()->get(['id', 'tenant_id', 'stripe_price', 'stripe_status', 'ends_at', 'created_at']);

        $mrr = (int) $activeSubscriptions->sum(fn (Subscription $s): int => $this->monthlyValue($plans, $s->stripe_price));
        $activeCount = $activeSubscriptions->count();

        $totalTenants = Tenant::count();
        $convertedTenants = (int) Subscription::query()->distinct('tenant_id')->count('tenant_id');
        $canceledCount = Subscription::query()->canceled()->count();
        $suspended = Tenant::whereNotNull('suspended_at')->count();

        $trend = $this->mrrTrend($plans, $allSubscriptions);
        $newSubs = $this->newSubscriptionsByMonth($allSubscriptions);

        // Month-over-month deltas.
        $prevMrr = count($trend) >= 2 ? $trend[count($trend) - 2]['mrr'] : 0;
        $newCustomersThisMonth = Tenant::where('created_at', '>=', now()->startOfMonth())->count();
        $newCustomersPrevMonth = Tenant::whereBetween('created_at', [
            now()->subMonthNoOverflow()->startOfMonth(),
            now()->subMonthNoOverflow()->endOfMonth(),
        ])->count();

        $arpu = $activeCount > 0 ? intdiv($mrr, $activeCount) : 0;
        $churnFraction = ($activeCount + $canceledCount) > 0
            ? $canceledCount / ($activeCount + $canceledCount)
            : 0.0;
        // Classic SaaS LTV = ARPU / churn; fall back to a 24-month horizon when churn is 0.
        $ltv = $churnFraction > 0 ? (int) round($arpu / $churnFraction) : $arpu * 24;

        return Inertia::render('admin/dashboard', [
            'metrics' => [
                'mrr' => ['value' => $mrr, 'change' => $this->percentChange($mrr, $prevMrr)],
                'arr' => $mrr * 12,
                'active_subscriptions' => $activeCount,
                'trials' => Tenant::whereNull('suspended_at')->where('trial_ends_at', '>', now())->count(),
                'trial_conversion' => $totalTenants > 0
                    ? round($convertedTenants / $totalTenants * 100, 1)
                    : 0.0,
                'churn_rate' => round($churnFraction * 100, 1),
                'arpu' => $arpu,
                'ltv' => $ltv,
                'new_customers' => [
                    'value' => $newCustomersThisMonth,
                    'change' => $this->percentChange($newCustomersThisMonth, $newCustomersPrevMonth),
                ],
                'failed_payments' => Subscription::query()
                    ->whereIn('stripe_status', ['past_due', 'unpaid', 'incomplete'])
                    ->count(),
                'active_workspaces' => $totalTenants - $suspended,
                'suspended_workspaces' => $suspended,
                'canceled_accounts' => $canceledCount,
            ],
            'mrrTrend' => $trend,
            'newSubscriptions' => $newSubs,
            'revenueByPlan' => $this->revenueByPlan($plans, $activeSubscriptions),
            'currency' => Plan::query()->value('currency') ?? 'usd',
            'recentTenants' => $this->recentTenants(),
            'acquisition' => $this->acquisition(),
        ]);
    }

    /**
     * Where signups come from + what kind of orgs they are, from the onboarding
     * business-discovery answers (stored in the tenant `data` column).
     *
     * @return array{sources: list<array{label: string, count: int}>, types: list<array{label: string, count: int}>}
     */
    private function acquisition(): array
    {
        /** @var array<string, int> $sources */
        $sources = [];
        /** @var array<string, int> $types */
        $types = [];

        foreach (Tenant::all() as $tenant) {
            $rs = $tenant->getAttribute('referral_source');
            $ot = $tenant->getAttribute('org_type');
            $source = is_string($rs) && $rs !== '' ? $rs : 'unknown';
            $type = is_string($ot) && $ot !== '' ? $ot : 'unknown';

            $sources[$source] = ($sources[$source] ?? 0) + 1;
            $types[$type] = ($types[$type] ?? 0) + 1;
        }

        return [
            'sources' => $this->topGroups($sources),
            'types' => $this->topGroups($types),
        ];
    }

    /**
     * Sort a label=>count map descending and shape the top rows for display.
     *
     * @param  array<string, int>  $counts
     * @return list<array{label: string, count: int}>
     */
    private function topGroups(array $counts): array
    {
        arsort($counts);

        $rows = [];
        foreach (array_slice($counts, 0, 8, true) as $key => $count) {
            $rows[] = [
                'label' => $key === 'unknown' ? 'Unknown' : BusinessProfile::label($key),
                'count' => $count,
            ];
        }

        return $rows;
    }

    /**
     * A subscription's plan value normalized to a monthly figure, in cents.
     *
     * @param  Collection<string, Plan>  $plans
     */
    private function monthlyValue(Collection $plans, ?string $priceId): int
    {
        $plan = $this->planForPrice($plans, $priceId);

        return $plan?->normalizedMonthlyCents($priceId) ?? 0;
    }

    /**
     * @param  Collection<string, Plan>  $plans
     */
    private function planForPrice(Collection $plans, ?string $priceId): ?Plan
    {
        if ($priceId === null) {
            return null;
        }

        return $plans->first(fn (Plan $plan): bool => $plan->matchesGatewayPrice($priceId));
    }

    /**
     * Normalized MRR at the end of each of the last 12 months.
     *
     * @param  Collection<string, Plan>  $plans
     * @param  Collection<int, Subscription>  $subscriptions
     * @return list<array{label: string, date: string, mrr: int}>
     */
    private function mrrTrend(Collection $plans, Collection $subscriptions): array
    {
        $months = [];
        $cursor = now()->subMonthsNoOverflow(11)->startOfMonth();

        for ($i = 0; $i < 12; $i++) {
            $end = $cursor->endOfMonth();

            $mrr = $subscriptions
                ->filter(fn (Subscription $s): bool => $s->created_at !== null
                    && $s->created_at->lessThanOrEqualTo($end)
                    && ($s->ends_at === null || $s->ends_at->greaterThan($end)))
                ->sum(fn (Subscription $s): int => $this->monthlyValue($plans, $s->stripe_price));

            $months[] = [
                'label' => $cursor->format('M'),
                'date' => $cursor->toDateString(),
                'mrr' => (int) $mrr,
            ];

            $cursor = $cursor->addMonthNoOverflow()->startOfMonth();
        }

        return $months;
    }

    /**
     * New subscriptions created in each of the last 12 months.
     *
     * @param  Collection<int, Subscription>  $subscriptions
     * @return list<array{label: string, count: int}>
     */
    private function newSubscriptionsByMonth(Collection $subscriptions): array
    {
        $months = [];
        $cursor = now()->subMonthsNoOverflow(11)->startOfMonth();

        for ($i = 0; $i < 12; $i++) {
            $start = $cursor->startOfMonth();
            $end = $cursor->endOfMonth();

            $count = $subscriptions
                ->filter(fn (Subscription $s): bool => $s->created_at !== null
                    && $s->created_at->betweenIncluded($start, $end))
                ->count();

            $months[] = ['label' => $cursor->format('M'), 'count' => $count];

            $cursor = $cursor->addMonthNoOverflow()->startOfMonth();
        }

        return $months;
    }

    /**
     * Active-subscription MRR grouped by plan, highest first.
     *
     * @param  Collection<string, Plan>  $plans
     * @param  Collection<int, Subscription>  $active
     * @return list<array{name: string, count: int, mrr: int}>
     */
    private function revenueByPlan(Collection $plans, Collection $active): array
    {
        $byPlan = [];

        foreach ($active as $subscription) {
            $plan = $this->planForPrice($plans, $subscription->stripe_price);

            if ($plan === null) {
                continue;
            }

            $byPlan[$plan->id] ??= ['name' => $plan->name, 'count' => 0, 'mrr' => 0];
            $byPlan[$plan->id]['count']++;
            $byPlan[$plan->id]['mrr'] += $this->monthlyValue($plans, $subscription->stripe_price);
        }

        $rows = array_values($byPlan);
        usort($rows, fn (array $a, array $b): int => $b['mrr'] <=> $a['mrr']);

        return $rows;
    }

    /**
     * @return list<array{id: string, name: string, hostname: string|null, plan: string|null, created_at: string}>
     */
    private function recentTenants(): array
    {
        // @phpstan-ignore-next-line argument.type (stancl's TenantCollection isn't generically typed as <Tenant>)
        return Tenant::latest()->take(6)->get()->map(fn (Tenant $tenant): array => [
            'id' => $tenant->getTenantKey(),
            'name' => $tenant->name,
            'hostname' => $tenant->hostname(),
            'plan' => $tenant->plan_id,
            'created_at' => $tenant->created_at->toDateString(),
        ])->all();
    }

    private function percentChange(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return $current === 0 ? 0.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
