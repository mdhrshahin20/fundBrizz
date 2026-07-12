import { TrendingUp } from 'lucide-react';
import { AreaChart } from '@/components/area-chart';

export type InsightsReport = {
    currency: string;
    range_days: number;
    funnel: {
        visits: number;
        started: number;
        completed: number;
        visit_to_start: number;
        start_to_complete: number;
        overall: number;
    };
    cohorts: {
        month: string;
        size: number;
        retention: { offset: number; count: number; pct: number }[];
    }[];
    forecast: {
        history: { label: string; value: number }[];
        forecast: { label: string; value: number }[];
    };
    sources: { source: string; conversions: number; revenue: number }[];
};

function money(cents: number, currency: string): string {
    const code = /^[A-Za-z]{3}$/.test(currency) ? currency : 'USD';

    try {
        return new Intl.NumberFormat(undefined, {
            style: 'currency',
            currency: code,
            maximumFractionDigits: 0,
            notation: cents >= 1_000_000 ? 'compact' : 'standard',
        }).format(cents / 100);
    } catch {
        return `${code} ${Math.round(cents / 100).toLocaleString()}`;
    }
}

/** #rrggbb + 0..1 alpha → #rrggbbaa. */
function withAlpha(hex: string, alpha: number): string {
    const a = Math.round(Math.max(0, Math.min(1, alpha)) * 255)
        .toString(16)
        .padStart(2, '0');

    return `${hex}${a}`;
}

function monthLabel(ym: string): string {
    const [y, m] = ym.split('-');

    return new Date(Number(y), Number(m) - 1, 1).toLocaleDateString(undefined, {
        month: 'short',
        year: '2-digit',
    });
}

function Card({
    title,
    children,
    className,
}: {
    title: string;
    children: React.ReactNode;
    className?: string;
}) {
    return (
        <div
            className={`rounded-2xl border border-border bg-card p-6 shadow-sm ${className ?? ''}`}
        >
            <h2 className="mb-4 text-sm font-medium">{title}</h2>
            {children}
        </div>
    );
}

export function InsightsView({
    report,
    brand,
}: {
    report: InsightsReport;
    brand: string;
}) {
    const { funnel, cohorts, forecast, sources, currency } = report;

    const funnelStages = [
        { label: 'Visits', value: funnel.visits, rate: null as number | null },
        {
            label: 'Started a gift',
            value: funnel.started,
            rate: funnel.visit_to_start,
        },
        {
            label: 'Completed',
            value: funnel.completed,
            rate: funnel.start_to_complete,
        },
    ];
    const funnelMax = Math.max(1, funnel.visits);

    const chartPoints = [
        ...forecast.history.map((h) => ({
            label: h.label,
            date: h.label,
            value: h.value,
        })),
        ...forecast.forecast.map((f) => ({
            label: f.label,
            date: f.label,
            value: f.value,
        })),
    ];
    const maxOffset = Math.max(1, ...cohorts.map((c) => c.retention.length));

    return (
        <div className="flex flex-col gap-6">
            {/* Funnel */}
            <Card title="Conversion funnel">
                <div className="flex flex-col gap-3">
                    {funnelStages.map((stage, i) => (
                        <div key={stage.label}>
                            <div className="mb-1 flex items-baseline justify-between text-sm">
                                <span className="font-medium">
                                    {stage.label}
                                </span>
                                <span className="text-muted-foreground tabular-nums">
                                    {stage.value.toLocaleString()}
                                    {stage.rate !== null && (
                                        <span className="ml-2 text-xs">
                                            {stage.rate}% of prev
                                        </span>
                                    )}
                                </span>
                            </div>
                            <div className="h-6 overflow-hidden rounded-md bg-muted">
                                <div
                                    className="flex h-full items-center rounded-md transition-all"
                                    style={{
                                        width: `${Math.max(2, (stage.value / funnelMax) * 100)}%`,
                                        background: withAlpha(
                                            brand,
                                            1 - i * 0.25,
                                        ),
                                    }}
                                />
                            </div>
                        </div>
                    ))}
                    <p className="mt-1 text-xs text-muted-foreground">
                        Overall visitor → donor conversion:{' '}
                        <span className="font-semibold text-foreground">
                            {funnel.overall}%
                        </span>{' '}
                        over the last {report.range_days} days.
                    </p>
                </div>
            </Card>

            {/* Forecast */}
            <Card title="Revenue & forecast">
                <AreaChart
                    points={chartPoints}
                    color={brand}
                    format={(v) => money(v, currency)}
                />
                <div className="mt-4 flex flex-wrap gap-3 border-t border-border pt-4">
                    <span className="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                        <TrendingUp className="size-3.5" />
                        Projected
                    </span>
                    {forecast.forecast.map((f) => (
                        <span key={f.label} className="text-xs">
                            <span className="text-muted-foreground">
                                {f.label}:
                            </span>{' '}
                            <span className="font-semibold tabular-nums">
                                {money(f.value, currency)}
                            </span>
                        </span>
                    ))}
                </div>
            </Card>

            {/* Cohorts */}
            <Card title="Donor retention by cohort">
                <div className="overflow-x-auto">
                    <table className="w-full border-separate border-spacing-1 text-center text-xs">
                        <thead>
                            <tr className="text-muted-foreground">
                                <th className="px-2 py-1 text-left font-medium">
                                    First gift
                                </th>
                                <th className="px-2 py-1 font-medium">
                                    Donors
                                </th>
                                {Array.from(
                                    { length: maxOffset },
                                    (_, i) => i,
                                ).map((o) => (
                                    <th
                                        key={o}
                                        className="px-2 py-1 font-medium"
                                    >
                                        M{o}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {cohorts.map((cohort) => (
                                <tr key={cohort.month}>
                                    <td className="px-2 py-1 text-left font-medium whitespace-nowrap">
                                        {monthLabel(cohort.month)}
                                    </td>
                                    <td className="px-2 py-1 text-muted-foreground tabular-nums">
                                        {cohort.size}
                                    </td>
                                    {Array.from(
                                        { length: maxOffset },
                                        (_, i) => i,
                                    ).map((offset) => {
                                        const cell = cohort.retention.find(
                                            (r) => r.offset === offset,
                                        );

                                        return (
                                            <td
                                                key={offset}
                                                className="rounded-md px-2 py-1.5 tabular-nums"
                                                style={
                                                    cell
                                                        ? {
                                                              background:
                                                                  withAlpha(
                                                                      brand,
                                                                      cell.pct /
                                                                          100,
                                                                  ),
                                                              color:
                                                                  cell.pct > 55
                                                                      ? '#fff'
                                                                      : undefined,
                                                          }
                                                        : undefined
                                                }
                                            >
                                                {cell ? `${cell.pct}%` : ''}
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <p className="mt-3 text-xs text-muted-foreground">
                    Each row is the group of donors whose first gift was that
                    month; cells show how many gave again in later months (M0 =
                    that same month).
                </p>
            </Card>

            {/* Sources */}
            <Card title="Revenue by traffic source">
                {sources.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No attributed revenue yet.
                    </p>
                ) : (
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b border-border text-left text-xs tracking-wide text-muted-foreground uppercase">
                                <th className="py-2 font-medium">Source</th>
                                <th className="py-2 text-right font-medium">
                                    Conversions
                                </th>
                                <th className="py-2 text-right font-medium">
                                    Revenue
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {sources.map((s) => (
                                <tr key={s.source}>
                                    <td className="py-2 font-medium capitalize">
                                        {s.source}
                                    </td>
                                    <td className="py-2 text-right text-muted-foreground tabular-nums">
                                        {s.conversions}
                                    </td>
                                    <td className="py-2 text-right font-semibold tabular-nums">
                                        {money(s.revenue, currency)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </Card>
        </div>
    );
}
