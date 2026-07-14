import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    ArrowDownRight,
    ArrowUpRight,
    HandCoins,
    HeartHandshake,
    Minus,
    Repeat,
    Sparkles,
    TrendingUp,
    Users,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { AreaChart  } from '@/components/area-chart';
import type {ChartPoint} from '@/components/area-chart';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as analyticsIndex } from '@/routes/tenant/analytics';
import { edit as campaignEdit } from '@/routes/tenant/campaigns';

type Stat = { value: number; previous: number; change: number | null };

type SeriesPoint = {
    date: string;
    label: string;
    raised: number;
    count: number;
};

type TopCampaign = {
    id: number;
    title: string;
    status: string;
    goal_amount: number;
    raised: number;
};

type Channel = { raised: number; count: number };

type RecentDonation = {
    id: number;
    donor: string | null;
    campaign: string | null;
    amount: number;
    currency: string;
    frequency: string;
    donated_at: string | null;
};

type Props = {
    filters: { from: string; to: string };
    stats: {
        raised: Stat;
        donations: Stat;
        donors: Stat;
        avg_gift: Stat;
    };
    series: SeriesPoint[];
    topCampaigns: TopCampaign[];
    channels: { one_time: Channel; recurring: Channel };
    recent: RecentDonation[];
    currency: string;
};

function money(cents: number, currency = 'USD', compact = false): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
        notation: compact ? 'compact' : 'standard',
        maximumFractionDigits: compact ? 1 : 0,
    }).format(cents / 100);
}

const PRESETS = [
    { label: '7d', days: 7 },
    { label: '30d', days: 30 },
    { label: '90d', days: 90 },
    { label: '12m', days: 365 },
];

function Trend({ change }: { change: number | null }) {
    if (change === null) {
        return (
            <span className="inline-flex items-center gap-1 rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground">
                <Sparkles className="size-3" />
                New
            </span>
        );
    }

    const up = change > 0;
    const flat = change === 0;
    const Icon = flat ? Minus : up ? ArrowUpRight : ArrowDownRight;
    const tone = flat
        ? 'bg-muted text-muted-foreground'
        : up
          ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
          : 'bg-red-500/10 text-red-600 dark:text-red-400';

    return (
        <span
            className={`inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium ${tone}`}
        >
            <Icon className="size-3" />
            {up ? '+' : ''}
            {change}%
        </span>
    );
}

export default function Analytics({
    filters,
    stats,
    series,
    topCampaigns,
    channels,
    recent,
    currency,
}: Props) {
    const brand =
        usePage<{ tenant: { branding: { primary_color: string } } | null }>()
            .props.tenant?.branding.primary_color ?? '#10b981';

    const [from, setFrom] = useState(filters.from);
    const [to, setTo] = useState(filters.to);
    const [metric, setMetric] = useState<'raised' | 'count'>('raised');

    const apply = (nextFrom = from, nextTo = to) => {
        router.get(
            analyticsIndex().url,
            { from: nextFrom, to: nextTo },
            { preserveState: true, preserveScroll: true },
        );
    };

    const applyPreset = (days: number) => {
        const end = new Date();
        const start = new Date();
        start.setDate(start.getDate() - days);
        const f = start.toISOString().slice(0, 10);
        const t = end.toISOString().slice(0, 10);
        setFrom(f);
        setTo(t);
        apply(f, t);
    };

    const points: ChartPoint[] = useMemo(
        () =>
            series.map((p) => ({
                label: p.label,
                date: p.date,
                value: metric === 'raised' ? p.raised : p.count,
            })),
        [series, metric],
    );

    const cards = [
        {
            key: 'raised',
            label: 'Raised',
            icon: HandCoins,
            stat: stats.raised,
            display: money(stats.raised.value, currency),
        },
        {
            key: 'donations',
            label: 'Donations',
            icon: HeartHandshake,
            stat: stats.donations,
            display: stats.donations.value.toLocaleString(),
        },
        {
            key: 'donors',
            label: 'Donors',
            icon: Users,
            stat: stats.donors,
            display: stats.donors.value.toLocaleString(),
        },
        {
            key: 'avg_gift',
            label: 'Avg gift',
            icon: TrendingUp,
            stat: stats.avg_gift,
            display: money(stats.avg_gift.value, currency),
        },
    ];

    const channelTotal =
        channels.one_time.raised + channels.recurring.raised || 1;
    const recurringShare = Math.round(
        (channels.recurring.raised / channelTotal) * 100,
    );

    return (
        <>
            <Head title="Analytics" />

            <div className="flex flex-col gap-6">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Analytics
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Performance vs the previous period.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-end gap-3">
                        <div className="flex rounded-lg border border-border p-0.5">
                            {PRESETS.map((p) => (
                                <button
                                    key={p.label}
                                    onClick={() => applyPreset(p.days)}
                                    className="rounded-md px-2.5 py-1 text-xs font-medium text-muted-foreground transition hover:bg-muted hover:text-foreground"
                                >
                                    {p.label}
                                </button>
                            ))}
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="from" className="sr-only">
                                From
                            </Label>
                            <Input
                                id="from"
                                type="date"
                                className="h-9"
                                value={from}
                                onChange={(e) => setFrom(e.target.value)}
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="to" className="sr-only">
                                To
                            </Label>
                            <Input
                                id="to"
                                type="date"
                                className="h-9"
                                value={to}
                                onChange={(e) => setTo(e.target.value)}
                            />
                        </div>
                        <Button onClick={() => apply()}>Apply</Button>
                    </div>
                </div>

                {/* Stat cards */}
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {cards.map((c) => (
                        <div
                            key={c.key}
                            className="rounded-2xl border border-border bg-card p-5 shadow-sm"
                        >
                            <div className="flex items-center justify-between">
                                <div className="flex items-center gap-2.5">
                                    <div className="flex size-9 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                        <c.icon className="size-4" />
                                    </div>
                                    <span className="text-sm text-muted-foreground">
                                        {c.label}
                                    </span>
                                </div>
                                <Trend change={c.stat.change} />
                            </div>
                            <div className="mt-3 text-3xl font-semibold tracking-tight tabular-nums">
                                {c.display}
                            </div>
                            <div className="mt-1 text-xs text-muted-foreground">
                                was{' '}
                                {c.key === 'raised' || c.key === 'avg_gift'
                                    ? money(c.stat.previous, currency)
                                    : c.stat.previous.toLocaleString()}{' '}
                                prior period
                            </div>
                        </div>
                    ))}
                </div>

                {/* Trend chart */}
                <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                    <div className="mb-4 flex items-center justify-between">
                        <h2 className="text-sm font-medium">
                            {metric === 'raised'
                                ? 'Raised over time'
                                : 'Donations over time'}
                        </h2>
                        <div className="flex rounded-lg border border-border p-0.5 text-xs font-medium">
                            {(['raised', 'count'] as const).map((m) => (
                                <button
                                    key={m}
                                    onClick={() => setMetric(m)}
                                    className={`rounded-md px-3 py-1 transition ${
                                        metric === m
                                            ? 'bg-muted text-foreground'
                                            : 'text-muted-foreground hover:text-foreground'
                                    }`}
                                >
                                    {m === 'raised' ? 'Amount' : 'Count'}
                                </button>
                            ))}
                        </div>
                    </div>
                    <AreaChart
                        points={points}
                        color={brand}
                        format={(v) =>
                            metric === 'raised'
                                ? money(v, currency)
                                : `${v.toLocaleString()} gifts`
                        }
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    {/* Top campaigns */}
                    <div className="rounded-2xl border border-border bg-card p-5 shadow-sm lg:col-span-2">
                        <h2 className="mb-4 text-sm font-medium">
                            Top campaigns
                        </h2>
                        {topCampaigns.length === 0 ? (
                            <p className="py-8 text-center text-sm text-muted-foreground">
                                No campaign donations in this range.
                            </p>
                        ) : (
                            <div className="flex flex-col gap-4">
                                {topCampaigns.map((c) => {
                                    const pct = c.goal_amount
                                        ? Math.min(
                                              100,
                                              Math.round(
                                                  (c.raised / c.goal_amount) *
                                                      100,
                                              ),
                                          )
                                        : 0;

                                    return (
                                        <div key={c.id}>
                                            <div className="mb-1.5 flex items-baseline justify-between gap-3">
                                                <Link
                                                    href={
                                                        campaignEdit(c.id).url
                                                    }
                                                    className="truncate text-sm font-medium hover:underline"
                                                >
                                                    {c.title}
                                                </Link>
                                                <span className="shrink-0 text-sm font-semibold tabular-nums">
                                                    {money(c.raised, currency)}
                                                </span>
                                            </div>
                                            <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                                                <div
                                                    className="h-full rounded-full"
                                                    style={{
                                                        width: `${Math.max(pct, 3)}%`,
                                                        background: brand,
                                                    }}
                                                />
                                            </div>
                                            {c.goal_amount > 0 && (
                                                <div className="mt-1 text-xs text-muted-foreground">
                                                    {pct}% of{' '}
                                                    {money(
                                                        c.goal_amount,
                                                        currency,
                                                        true,
                                                    )}{' '}
                                                    goal
                                                </div>
                                            )}
                                        </div>
                                    );
                                })}
                            </div>
                        )}
                    </div>

                    {/* Channel split */}
                    <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                        <h2 className="mb-4 text-sm font-medium">
                            One-time vs recurring
                        </h2>
                        <div className="flex items-center justify-center py-2">
                            <div
                                className="relative flex size-32 items-center justify-center rounded-full"
                                style={{
                                    background: `conic-gradient(${brand} ${recurringShare}%, var(--muted) 0)`,
                                }}
                            >
                                <div className="flex size-24 flex-col items-center justify-center rounded-full bg-card">
                                    <span className="text-xl font-semibold tabular-nums">
                                        {recurringShare}%
                                    </span>
                                    <span className="text-[11px] text-muted-foreground">
                                        recurring
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div className="mt-4 flex flex-col gap-2 text-sm">
                            <div className="flex items-center justify-between">
                                <span className="flex items-center gap-2 text-muted-foreground">
                                    <span
                                        className="size-2.5 rounded-full"
                                        style={{ background: brand }}
                                    />
                                    <Repeat className="size-3.5" />
                                    Recurring
                                </span>
                                <span className="font-medium tabular-nums">
                                    {money(channels.recurring.raised, currency)}
                                </span>
                            </div>
                            <div className="flex items-center justify-between">
                                <span className="flex items-center gap-2 text-muted-foreground">
                                    <span className="size-2.5 rounded-full bg-muted-foreground/40" />
                                    <HandCoins className="size-3.5" />
                                    One-time
                                </span>
                                <span className="font-medium tabular-nums">
                                    {money(channels.one_time.raised, currency)}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Recent activity */}
                <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                    <h2 className="mb-4 text-sm font-medium">
                        Recent activity
                    </h2>
                    {recent.length === 0 ? (
                        <p className="py-8 text-center text-sm text-muted-foreground">
                            No donations in this range.
                        </p>
                    ) : (
                        <ul className="divide-y divide-border">
                            {recent.map((d) => (
                                <li
                                    key={d.id}
                                    className="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                                >
                                    <div className="flex items-center gap-3">
                                        <div
                                            className="flex size-8 items-center justify-center rounded-full text-xs font-semibold text-white"
                                            style={{ background: brand }}
                                        >
                                            {(d.donor ?? 'A')
                                                .charAt(0)
                                                .toUpperCase()}
                                        </div>
                                        <div>
                                            <div className="text-sm font-medium">
                                                {d.donor ?? 'Anonymous'}
                                                {d.frequency !== 'one_time' && (
                                                    <span className="ml-2 inline-flex items-center gap-1 rounded-full bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground">
                                                        <Repeat className="size-2.5" />
                                                        {d.frequency}
                                                    </span>
                                                )}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {d.campaign ?? 'General'}
                                                {d.donated_at &&
                                                    ` · ${new Date(d.donated_at).toLocaleDateString()}`}
                                            </div>
                                        </div>
                                    </div>
                                    <span className="text-sm font-semibold tabular-nums">
                                        {money(d.amount, d.currency)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </>
    );
}
