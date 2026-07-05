<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Donation;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Fundraising analytics: headline metrics with prior-period comparison, a
 * raised-over-time series bucketed to the range, top campaigns, a one-time vs
 * recurring channel split, and a recent-activity feed. Everything runs against
 * the tenant database; all monetary amounts are in minor units (cents).
 */
class AnalyticsController extends Controller
{
    public function index(Request $request): Response
    {
        [$from, $to] = $this->range($request);
        [$prevFrom, $prevTo] = $this->priorRange($from, $to);

        $current = $this->metrics($from, $to);
        $previous = $this->metrics($prevFrom, $prevTo);

        return Inertia::render('tenant/analytics', [
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
            'stats' => [
                'raised' => $this->stat($current['raised'], $previous['raised']),
                'donations' => $this->stat($current['count'], $previous['count']),
                'donors' => $this->stat($current['donors'], $previous['donors']),
                'avg_gift' => $this->stat($current['avg'], $previous['avg']),
            ],
            'series' => $this->series($from, $to),
            'topCampaigns' => $this->topCampaigns($from, $to),
            'channels' => $this->channels($from, $to),
            'recent' => $this->recent($from, $to),
            'currency' => tenant()->currency ?? 'USD',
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
     * A stat card payload: the value plus its percentage change vs the prior
     * period. `change` is null when there is no baseline to compare against.
     *
     * @return array{value: int, previous: int, change: float|null}
     */
    private function stat(int $current, int $previous): array
    {
        return [
            'value' => $current,
            'previous' => $previous,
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
     * The raised/count time series, bucketed by day, week, or month depending on
     * the span so the chart stays readable.
     *
     * @return list<array{date: string, label: string, raised: int, count: int}>
     */
    private function series(CarbonInterface $from, CarbonInterface $to): array
    {
        $days = (int) $from->diffInDays($to) + 1;
        $unit = $days <= 45 ? 'day' : ($days <= 182 ? 'week' : 'month');

        $cursor = match ($unit) {
            'week' => $from->startOfWeek(),
            'month' => $from->startOfMonth(),
            default => $from->startOfDay(),
        };

        /** @var array<string, array{date: string, label: string, raised: int, count: int}> $buckets */
        $buckets = [];

        while ($cursor->lessThanOrEqualTo($to)) {
            $buckets[$this->bucketKey($cursor, $unit)] = [
                'date' => $cursor->toDateString(),
                'label' => $unit === 'month' ? $cursor->format('M Y') : $cursor->format('M j'),
                'raised' => 0,
                'count' => 0,
            ];

            $cursor = match ($unit) {
                'week' => $cursor->addWeek(),
                'month' => $cursor->addMonth(),
                default => $cursor->addDay(),
            };
        }

        Donation::query()
            ->where('status', Donation::STATUS_COMPLETED)
            ->whereBetween('donated_at', [$from, $to])
            ->get(['amount', 'donated_at'])
            ->each(function (Donation $donation) use (&$buckets, $unit): void {
                if ($donation->donated_at === null) {
                    return;
                }

                $key = $this->bucketKey($donation->donated_at, $unit);

                if (isset($buckets[$key])) {
                    $buckets[$key]['raised'] += $donation->amount;
                    $buckets[$key]['count']++;
                }
            });

        return array_values($buckets);
    }

    private function bucketKey(CarbonInterface $date, string $unit): string
    {
        return match ($unit) {
            'week' => $date->startOfWeek()->toDateString(),
            'month' => $date->format('Y-m'),
            default => $date->toDateString(),
        };
    }

    /**
     * The five campaigns that raised the most in the window.
     *
     * @return array<int, array{id: int, title: string, status: string, goal_amount: int, raised: int}>
     */
    private function topCampaigns(CarbonInterface $from, CarbonInterface $to): array
    {
        return Campaign::query()
            ->withSum(['donations as raised_in_range' => function ($query) use ($from, $to): void {
                $query->where('status', Donation::STATUS_COMPLETED)
                    ->whereBetween('donated_at', [$from, $to]);
            }], 'amount')
            ->orderByDesc('raised_in_range')
            ->take(5)
            ->get()
            ->map(fn (Campaign $campaign): array => [
                'id' => $campaign->id,
                'title' => $campaign->title,
                'status' => $campaign->status,
                'goal_amount' => $campaign->goal_amount,
                'raised' => (int) ($campaign->getAttribute('raised_in_range') ?? 0),
            ])
            ->filter(fn (array $campaign): bool => $campaign['raised'] > 0)
            ->values()
            ->all();
    }

    /**
     * One-time vs recurring split for the window.
     *
     * @return array{one_time: array{raised: int, count: int}, recurring: array{raised: int, count: int}}
     */
    private function channels(CarbonInterface $from, CarbonInterface $to): array
    {
        $base = Donation::query()
            ->where('status', Donation::STATUS_COMPLETED)
            ->whereBetween('donated_at', [$from, $to]);

        $oneTime = (clone $base)->where('frequency', Donation::FREQUENCY_ONE_TIME);
        $recurring = (clone $base)->where('frequency', '!=', Donation::FREQUENCY_ONE_TIME);

        return [
            'one_time' => [
                'raised' => (int) (clone $oneTime)->sum('amount'),
                'count' => (clone $oneTime)->count(),
            ],
            'recurring' => [
                'raised' => (int) (clone $recurring)->sum('amount'),
                'count' => (clone $recurring)->count(),
            ],
        ];
    }

    /**
     * The most recent completed gifts in the window.
     *
     * @return array<int, array{id: int, donor: string|null, campaign: string|null, amount: int, currency: string, frequency: string, donated_at: string|null}>
     */
    private function recent(CarbonInterface $from, CarbonInterface $to): array
    {
        return Donation::query()
            ->where('status', Donation::STATUS_COMPLETED)
            ->whereBetween('donated_at', [$from, $to])
            ->with(['donor:id,name', 'campaign:id,title'])
            ->latest('donated_at')
            ->latest('id')
            ->take(8)
            ->get()
            ->map(fn (Donation $donation): array => [
                'id' => $donation->id,
                'donor' => $donation->is_anonymous ? null : $donation->donor?->name,
                'campaign' => $donation->campaign?->title,
                'amount' => $donation->amount,
                'currency' => $donation->currency,
                'frequency' => $donation->frequency,
                'donated_at' => $donation->donated_at?->toDateString(),
            ])
            ->all();
    }

    /**
     * The requested window, defaulting to the last 30 days.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    private function range(Request $request): array
    {
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();
        $from = $request->date('from')?->startOfDay() ?? now()->subDays(30)->startOfDay();

        return [$from, $to];
    }

    /**
     * The equally-sized window immediately preceding the current one.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    private function priorRange(CarbonInterface $from, CarbonInterface $to): array
    {
        $span = (int) $from->diffInDays($to);
        $prevTo = $from->subDay()->endOfDay();
        $prevFrom = $prevTo->subDays($span)->startOfDay();

        return [$prevFrom, $prevTo];
    }
}
