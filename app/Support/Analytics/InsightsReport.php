<?php

namespace App\Support\Analytics;

use App\Models\CampaignVisit;
use App\Models\Donation;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Builds the advanced-analytics report from the tenant's donations + campaign
 * visits: a conversion funnel, donor retention cohorts, a linear revenue
 * forecast, and traffic-source breakdown. Pure roll-up queries — no warehouse.
 */
class InsightsReport
{
    /**
     * @return array{
     *   currency: string,
     *   range_days: int,
     *   funnel: array{visits: int, started: int, completed: int, visit_to_start: float, start_to_complete: float, overall: float},
     *   cohorts: array<int, array{month: string, size: int, retention: array<int, array{offset: int, count: int, pct: int}>}>,
     *   forecast: array{history: array<int, array{label: string, value: int}>, forecast: array<int, array{label: string, value: int}>},
     *   sources: array<int, array{source: string, conversions: int, revenue: int}>
     * }
     */
    public function build(int $days = 90): array
    {
        $from = now()->subDays($days)->startOfDay();
        $to = now()->endOfDay();

        $currency = (string) tenant()->currency;

        return [
            'currency' => $currency !== '' ? $currency : 'USD',
            'range_days' => $days,
            'funnel' => $this->funnel($from, $to),
            'cohorts' => $this->cohorts(),
            'forecast' => $this->forecast(),
            'sources' => $this->sources($from, $to),
        ];
    }

    /**
     * @return array{visits: int, started: int, completed: int, visit_to_start: float, start_to_complete: float, overall: float}
     */
    private function funnel(CarbonInterface $from, CarbonInterface $to): array
    {
        $visits = CampaignVisit::query()->whereBetween('visited_at', [$from, $to])->count();
        $started = Donation::query()->whereBetween('created_at', [$from, $to])->count();
        $completed = Donation::query()
            ->where('status', Donation::STATUS_COMPLETED)
            ->whereBetween('donated_at', [$from, $to])
            ->count();

        $rate = fn (int $num, int $den): float => $den > 0 ? round($num / $den * 100, 1) : 0.0;

        return [
            'visits' => $visits,
            'started' => $started,
            'completed' => $completed,
            'visit_to_start' => $rate($started, $visits),
            'start_to_complete' => $rate($completed, $started),
            'overall' => $rate($completed, $visits),
        ];
    }

    /**
     * Donor retention: for each of the last 6 first-gift cohorts, how many of
     * that cohort gave again in each subsequent month.
     *
     * @return array<int, array{month: string, size: int, retention: array<int, array{offset: int, count: int, pct: int}>}>
     */
    private function cohorts(): array
    {
        /** @var array<int, list<string>> $byDonor donor id → months they gave */
        $byDonor = [];

        Donation::query()
            ->where('status', Donation::STATUS_COMPLETED)
            ->whereNotNull('donor_id')
            ->whereNotNull('donated_at')
            ->get(['donor_id', 'donated_at'])
            ->each(function (Donation $donation) use (&$byDonor): void {
                $byDonor[(int) $donation->donor_id][] = $donation->donated_at->format('Y-m');
            });

        // Bucket donors into the cohort of their first-ever gift month.
        /** @var array<string, array<int, list<string>>> $cohortMembers */
        $cohortMembers = [];
        foreach ($byDonor as $donorId => $months) {
            if ($months === []) {
                continue;
            }
            $cohortMembers[min($months)][$donorId] = array_values(array_unique($months));
        }

        $nowMonth = now()->format('Y-m');
        $cohortMonths = [];
        for ($i = 5; $i >= 0; $i--) {
            $cohortMonths[] = now()->startOfMonth()->subMonths($i)->format('Y-m');
        }

        $result = [];
        foreach ($cohortMonths as $cohortMonth) {
            $members = $cohortMembers[$cohortMonth] ?? [];
            $size = count($members);
            $retention = [];

            for ($k = 0; $k < 6; $k++) {
                $target = Carbon::parse($cohortMonth.'-01')->addMonths($k)->format('Y-m');
                if ($target > $nowMonth) {
                    break;
                }
                $count = 0;
                foreach ($members as $activeMonths) {
                    if (in_array($target, $activeMonths, true)) {
                        $count++;
                    }
                }
                $retention[] = [
                    'offset' => $k,
                    'count' => $count,
                    'pct' => $size > 0 ? (int) round($count / $size * 100) : 0,
                ];
            }

            $result[] = ['month' => $cohortMonth, 'size' => $size, 'retention' => $retention];
        }

        return $result;
    }

    /**
     * Monthly revenue for the last 12 months + a 3-month linear projection.
     *
     * @return array{history: array<int, array{label: string, value: int}>, forecast: array<int, array{label: string, value: int}>}
     */
    private function forecast(): array
    {
        $history = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->startOfMonth()->subMonths($i);
            $revenue = (int) Donation::query()
                ->where('status', Donation::STATUS_COMPLETED)
                ->whereBetween('donated_at', [$month->startOfMonth(), $month->endOfMonth()])
                ->sum('amount');
            $history[] = ['label' => $month->format('M'), 'value' => $revenue];
        }

        $values = array_column($history, 'value');
        [$slope, $intercept] = $this->linearFit($values);
        $n = count($values);

        $forecast = [];
        for ($k = 1; $k <= 3; $k++) {
            $projected = (int) round($intercept + $slope * ($n - 1 + $k));
            $forecast[] = [
                'label' => now()->startOfMonth()->addMonths($k)->format('M'),
                'value' => max(0, $projected),
            ];
        }

        return ['history' => $history, 'forecast' => $forecast];
    }

    /**
     * Least-squares fit of y against x = 0..n-1.
     *
     * @param  list<int>  $values
     * @return array{0: float, 1: float} [slope, intercept]
     */
    private function linearFit(array $values): array
    {
        $n = count($values);
        if ($n < 2) {
            return [0.0, $n === 1 ? (float) $values[0] : 0.0];
        }

        $sumX = 0;
        $sumY = 0;
        $sumXY = 0;
        $sumXX = 0;
        foreach ($values as $x => $y) {
            $sumX += $x;
            $sumY += $y;
            $sumXY += $x * $y;
            $sumXX += $x * $x;
        }

        $denominator = $n * $sumXX - $sumX * $sumX;
        if ($denominator === 0) {
            return [0.0, $sumY / $n];
        }

        $slope = ($n * $sumXY - $sumX * $sumY) / $denominator;
        $intercept = ($sumY - $slope * $sumX) / $n;

        return [$slope, $intercept];
    }

    /**
     * Completed-donation revenue by traffic source (UTM source, else referrer,
     * else Direct).
     *
     * @return array<int, array{source: string, conversions: int, revenue: int}>
     */
    private function sources(CarbonInterface $from, CarbonInterface $to): array
    {
        return Donation::query()
            ->where('status', Donation::STATUS_COMPLETED)
            ->whereBetween('donated_at', [$from, $to])
            ->selectRaw("COALESCE(NULLIF(utm_source, ''), NULLIF(referrer_host, ''), 'Direct') as source, COUNT(*) as conversions, SUM(amount) as revenue")
            ->groupBy('source')
            ->orderByDesc('revenue')
            ->limit(8)
            ->get()
            ->map(fn ($row): array => [
                'source' => (string) $row->getAttribute('source'),
                'conversions' => (int) $row->getAttribute('conversions'),
                'revenue' => (int) $row->getAttribute('revenue'),
            ])
            ->all();
    }
}
