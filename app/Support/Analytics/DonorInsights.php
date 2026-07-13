<?php

namespace App\Support\Analytics;

use App\Models\Donation;
use App\Models\Donor;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Deterministic donor-behaviour heuristics: who is slipping away (lapse risk)
 * and who is a strong candidate for a larger ask (upgrade potential). All of it
 * is computed locally from completed donations — no data leaves the workspace.
 * The optional AI narrative layer only ever sees the aggregate summary here.
 */
class DonorInsights
{
    /** Only donors with an established pattern (this many completed gifts) qualify. */
    private const MIN_GIFTS = 2;

    /** A quiet donor isn't "lapsing" until at least this many days have passed. */
    private const LAPSE_FLOOR_DAYS = 60;

    /** Quiet for this long flags lapse risk regardless of cadence. */
    private const LAPSE_HARD_DAYS = 180;

    /** Upgrade candidates must have given within this window (still warm). */
    private const UPGRADE_RECENT_DAYS = 120;

    /** How many donors to surface in each list. */
    private const LIMIT = 25;

    /**
     * @return array{
     *     currency: string,
     *     lapsing: list<array<string, mixed>>,
     *     upgrades: list<array<string, mixed>>,
     *     summary: array<string, int|float|null>
     * }
     */
    public function build(): array
    {
        $now = Carbon::now();

        /** @var Collection<int, Donor> $donors */
        $donors = Donor::query()
            ->whereHas('donations', fn ($q) => $q->where('status', Donation::STATUS_COMPLETED))
            ->with(['donations' => fn ($q) => $q
                ->where('status', Donation::STATUS_COMPLETED)
                ->orderBy('donated_at'),
            ])
            ->get();

        $lapsing = [];
        $upgrades = [];
        $currency = 'USD';
        $latestGift = null;
        $activeCount = 0;

        foreach ($donors as $donor) {
            $gifts = $donor->donations;
            $count = $gifts->count();

            if ($count < self::MIN_GIFTS) {
                continue;
            }

            /** @var Donation $lastGift */
            $lastGift = $gifts->last();
            /** @var Donation $firstGift */
            $firstGift = $gifts->first();

            $last = $lastGift->donated_at ?? $donor->updated_at ?? $now;
            $first = $firstGift->donated_at ?? $last;

            if ($latestGift === null || $last->gt($latestGift)) {
                $latestGift = $last;
                if ($lastGift->currency !== '') {
                    $currency = $lastGift->currency;
                }
            }

            $lifetime = (int) $gifts->sum('amount');
            $avg = (int) round($lifetime / $count);
            $daysSinceLast = (int) $last->diffInDays($now);
            $tenureDays = (int) $first->diffInDays($last);
            // Guaranteed here: $count >= self::MIN_GIFTS (2), so the gap is defined.
            $avgGapDays = $tenureDays / ($count - 1);

            if ($daysSinceLast <= self::UPGRADE_RECENT_DAYS) {
                $activeCount++;
            }

            $isLapsing = $daysSinceLast >= self::LAPSE_FLOOR_DAYS
                && (
                    $daysSinceLast >= self::LAPSE_HARD_DAYS
                    || ($avgGapDays > 0 && $daysSinceLast > $avgGapDays * 1.5)
                );

            if ($isLapsing) {
                $cadence = $avgGapDays > 0 ? $avgGapDays : 90;
                $overdueRatio = $daysSinceLast / $cadence;
                $risk = $overdueRatio >= 3 || $daysSinceLast >= 365
                    ? 'high'
                    : ($overdueRatio >= 2 ? 'medium' : 'low');

                $lapsing[] = [
                    'id' => $donor->id,
                    'name' => $donor->name,
                    'email' => $donor->email,
                    'gifts' => $count,
                    'lifetime' => $lifetime,
                    'average_gift' => $avg,
                    'last_gift_at' => $last->toIso8601String(),
                    'days_since_last' => $daysSinceLast,
                    'risk' => $risk,
                    // Rank valuable, more-overdue donors first.
                    'priority' => $lifetime * min($overdueRatio, 6),
                ];

                continue;
            }

            if ($daysSinceLast <= self::UPGRADE_RECENT_DAYS) {
                $upgrades[] = [
                    'id' => $donor->id,
                    'name' => $donor->name,
                    'email' => $donor->email,
                    'gifts' => $count,
                    'lifetime' => $lifetime,
                    'average_gift' => $avg,
                    'last_gift_at' => $last->toIso8601String(),
                    'days_since_last' => $daysSinceLast,
                    'suggested_ask' => $this->suggestedAsk($avg),
                    // Loyal, higher-value donors first.
                    'priority' => $lifetime * $count,
                ];
            }
        }

        usort($lapsing, fn ($a, $b) => $b['priority'] <=> $a['priority']);
        usort($upgrades, fn ($a, $b) => $b['priority'] <=> $a['priority']);

        $lapsing = array_slice($lapsing, 0, self::LIMIT);
        $upgrades = array_slice($upgrades, 0, self::LIMIT);

        $strip = fn (array $rows): array => array_values(array_map(
            fn (array $r): array => Arr::except($r, 'priority'),
            $rows,
        ));

        return [
            'currency' => $currency,
            'lapsing' => $strip($lapsing),
            'upgrades' => $strip($upgrades),
            'summary' => $this->summary($lapsing, $upgrades, $activeCount),
        ];
    }

    /**
     * Aggregate, PII-free figures — the only thing handed to the AI narrator.
     *
     * @param  list<array<string, mixed>>  $lapsing
     * @param  list<array<string, mixed>>  $upgrades
     * @return array<string, int|float|null>
     */
    private function summary(array $lapsing, array $upgrades, int $activeCount): array
    {
        $lapsedValue = (int) array_sum(array_column($lapsing, 'lifetime'));
        $upgradeAvg = $upgrades !== []
            ? (int) round(array_sum(array_column($upgrades, 'average_gift')) / count($upgrades))
            : 0;
        $upgradeUplift = 0;
        foreach ($upgrades as $u) {
            $upgradeUplift += max(0, $u['suggested_ask'] - $u['average_gift']);
        }
        $avgDaysSinceLast = $lapsing !== []
            ? (int) round(array_sum(array_column($lapsing, 'days_since_last')) / count($lapsing))
            : 0;

        return [
            'lapsing_count' => count($lapsing),
            'lapsing_value' => round($lapsedValue / 100, 2),
            'avg_days_since_last_gift' => $avgDaysSinceLast,
            'upgrade_count' => count($upgrades),
            'upgrade_current_avg_gift' => round($upgradeAvg / 100, 2),
            'upgrade_potential_uplift' => round($upgradeUplift / 100, 2),
            'active_donors' => $activeCount,
        ];
    }

    /**
     * A tasteful "next" ask: ~30% above the donor's average, rounded up to a
     * clean figure (nearest $10 under $250, nearest $50 above).
     */
    private function suggestedAsk(int $averageCents): int
    {
        $target = $averageCents * 1.3 / 100; // dollars
        $step = $target < 250 ? 10 : 50;

        return (int) (ceil($target / $step) * $step) * 100;
    }
}
