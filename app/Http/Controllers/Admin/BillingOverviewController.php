<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only platform billing overview for the super-admin: MRR, active/trial
 * counts, revenue-by-plan, and a roster of every subscription. All figures are
 * derived from the local `subscriptions` + `plans` tables — no Stripe API calls.
 */
class BillingOverviewController extends Controller
{
    public function index(): Response
    {
        /** @var Collection<string, Plan> $plans */
        $plans = Plan::all()->keyBy('id');

        // Active subscriptions joined to their tenant + plan (via price id).
        $activeSubscriptions = Subscription::query()->active()->get();

        $normalizedMrr = 0;
        $revenueByPlan = [];

        foreach ($activeSubscriptions as $subscription) {
            $plan = $this->planForPrice($plans, $subscription->stripe_price);

            if (! $plan) {
                continue;
            }

            // Normalize each subscription to a monthly figure for a comparable MRR,
            // based on the period its gateway price belongs to.
            $monthly = $plan->normalizedMonthlyCents($subscription->stripe_price);

            $normalizedMrr += $monthly;

            $revenueByPlan[$plan->id] ??= ['name' => $plan->name, 'count' => 0, 'mrr' => 0];
            $revenueByPlan[$plan->id]['count']++;
            $revenueByPlan[$plan->id]['mrr'] += $monthly;
        }

        // Workspace names keyed by id, so an orphaned subscription still renders.
        $tenantNames = Tenant::query()->pluck('name', 'id');

        $subscriptions = Subscription::query()
            ->latest()
            ->get()
            ->map(function (Subscription $subscription) use ($plans, $tenantNames): array {
                $plan = $this->planForPrice($plans, $subscription->stripe_price);

                return [
                    'id' => $subscription->id,
                    'tenant_id' => $subscription->tenant_id,
                    'tenant_name' => $tenantNames->get($subscription->tenant_id) ?? $subscription->tenant_id,
                    'plan' => $plan?->name,
                    'status' => $subscription->stripe_status,
                    'price' => $plan?->price,
                    'currency' => $plan !== null ? $plan->currency : 'usd',
                    'interval' => $plan?->interval,
                    'on_grace_period' => $subscription->onGracePeriod(),
                    'canceled' => $subscription->canceled(),
                    'ends_at' => $subscription->ends_at?->toDateString(),
                    'created_at' => $subscription->created_at?->toDateString(),
                ];
            });

        return Inertia::render('admin/billing', [
            'metrics' => [
                'mrr' => $normalizedMrr,
                'active' => $activeSubscriptions->count(),
                'trials' => Tenant::whereNull('suspended_at')
                    ->where('trial_ends_at', '>', now())
                    ->count(),
                'canceled' => Subscription::query()->canceled()->count(),
            ],
            'revenueByPlan' => array_values($revenueByPlan),
            'subscriptions' => $subscriptions,
        ]);
    }

    /**
     * Resolve which plan a subscription's Stripe price id belongs to.
     *
     * @param  Collection<string, Plan>  $plans
     */
    private function planForPrice($plans, ?string $priceId): ?Plan
    {
        if ($priceId === null) {
            return null;
        }

        return $plans->first(fn (Plan $plan) => $plan->matchesGatewayPrice($priceId));
    }
}
