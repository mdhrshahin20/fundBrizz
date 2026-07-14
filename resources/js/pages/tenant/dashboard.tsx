import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowDownRight,
    ArrowUpRight,
    BarChart3,
    Compass,
    ExternalLink,
    HeartHandshake,
    Megaphone,
    Plus,
    Rocket,
    Sparkles,
    TrendingUp,
    Users,
    Wallet,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { AreaChart  } from '@/components/area-chart';
import type {ChartPoint} from '@/components/area-chart';
import DashboardTour from '@/components/dashboard-tour';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { gettingStarted } from '@/routes/tenant';
import { index as analyticsIndex } from '@/routes/tenant/analytics';
import {
    create as newCampaign,
    edit as editCampaign,
    index as campaignsIndex,
} from '@/routes/tenant/campaigns';
import {
    create as newDonation,
    index as donationsIndex,
} from '@/routes/tenant/donations';

type Kpi = { value: number; change: number | null };

type SeriesPoint = {
    date: string;
    label: string;
    raised: number;
    count: number;
};

type RecentDonation = {
    id: number;
    donor: string | null;
    campaign: string | null;
    amount: number;
    currency: string;
    frequency: string;
    donated_at: string | null;
};

type TopCampaign = {
    id: number;
    title: string;
    status: string;
    goal_amount: number;
    currency: string;
    raised: number;
    donations_count: number;
};

type Props = {
    workspace: {
        id: string;
        name: string;
        hostname: string;
        trial_ends_at: string | null;
    };
    totals: {
        members: number;
        campaigns: number;
        active_campaigns: number;
        donors: number;
        lifetime_raised: number;
    };
    kpis: {
        raised: Kpi;
        donations: Kpi;
        donors: Kpi;
        avg_gift: Kpi;
    };
    series: SeriesPoint[];
    recentDonations: RecentDonation[];
    topCampaigns: TopCampaign[];
    paymentReadiness: {
        ready: boolean;
        live: boolean;
        method: string | null;
        label: string;
        headline: string;
        detail: string;
    };
    setup: {
        items: {
            key: string;
            label: string;
            description: string;
            done: boolean;
            href: string | null;
        }[];
        completed: number;
        total: number;
        percent: number;
        done: boolean;
    };
    currency: string;
};

function money(cents: number, currency = 'USD'): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
        maximumFractionDigits: 0,
    }).format(cents / 100);
}

/** A compact "2h ago" / "3d ago" relative time. */
function timeAgo(iso: string | null): string {
    if (!iso) {
        return '';
    }

    const then = new Date(iso).getTime();
    const diff = Math.max(0, Date.now() - then);
    const mins = Math.round(diff / 60000);

    if (mins < 1) {
        return 'just now';
    }

    if (mins < 60) {
        return `${mins}m ago`;
    }

    const hours = Math.round(mins / 60);

    if (hours < 24) {
        return `${hours}h ago`;
    }

    const days = Math.round(hours / 24);

    if (days < 30) {
        return `${days}d ago`;
    }

    return new Date(iso).toLocaleDateString();
}

function initials(name: string): string {
    return name
        .split(' ')
        .map((p) => p[0])
        .filter(Boolean)
        .slice(0, 2)
        .join('')
        .toUpperCase();
}

const statusStyles: Record<string, string> = {
    active: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
    draft: 'bg-muted text-muted-foreground',
    paused: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
    completed: 'bg-blue-500/15 text-blue-600 dark:text-blue-400',
};

/** Colored up/down chip for a KPI's period-over-period change. */
function ChangeChip({ change }: { change: number | null }) {
    if (change === null) {
        return (
            <span className="inline-flex items-center gap-0.5 rounded-full bg-muted px-1.5 py-0.5 text-[11px] font-medium text-muted-foreground">
                New
            </span>
        );
    }

    const up = change >= 0;

    return (
        <span
            className={cn(
                'inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-[11px] font-medium',
                up
                    ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'
                    : 'bg-red-500/15 text-red-600 dark:text-red-400',
            )}
        >
            {up ? (
                <ArrowUpRight className="size-3" />
            ) : (
                <ArrowDownRight className="size-3" />
            )}
            {Math.abs(change)}%
        </span>
    );
}

function KpiCard({
    label,
    value,
    change,
    icon: Icon,
    tint,
}: {
    label: string;
    value: string;
    change: number | null;
    icon: typeof Wallet;
    tint: string;
}) {
    return (
        <div className="rounded-2xl border border-border bg-card p-5 shadow-sm transition-shadow hover:shadow-md">
            <div className="flex items-center justify-between">
                <div
                    className={cn(
                        'flex size-9 items-center justify-center rounded-lg',
                        tint,
                    )}
                >
                    <Icon className="size-4.5" />
                </div>
                <ChangeChip change={change} />
            </div>
            <div className="mt-4 text-2xl font-semibold tracking-tight tabular-nums">
                {value}
            </div>
            <div className="mt-0.5 text-sm text-muted-foreground">{label}</div>
        </div>
    );
}

export default function TenantDashboard({
    workspace,
    totals,
    kpis,
    series,
    recentDonations,
    topCampaigns,
    setup,
    currency,
}: Props) {
    const tenantProps = usePage<{
        tenant: {
            branding: { primary_color: string };
            tour_completed: boolean;
        } | null;
    }>().props.tenant;
    const brand = tenantProps?.branding.primary_color ?? '#10b981';
    const tourCompleted = tenantProps?.tour_completed ?? true;
    const [tourSignal, setTourSignal] = useState(0);

    const trialEnds = workspace.trial_ends_at
        ? new Date(workspace.trial_ends_at)
        : null;
    const trialDaysLeft = trialEnds
        ? Math.ceil((trialEnds.getTime() - Date.now()) / 86400000)
        : null;

    const points: ChartPoint[] = useMemo(
        () =>
            series.map((s) => ({
                label: s.label,
                date: s.date,
                value: s.raised,
            })),
        [series],
    );
    const periodRaised = kpis.raised.value;

    return (
        <>
            <Head title="Dashboard" />

            <div className="flex flex-col gap-6">
                {/* Header */}
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Welcome back, {workspace.name}
                        </h1>
                        <a
                            href={`//${workspace.hostname}`}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="mt-1 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                        >
                            {workspace.hostname}
                            <ExternalLink className="size-3.5" />
                        </a>
                    </div>
                    <div className="flex items-center gap-2">
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => setTourSignal((s) => s + 1)}
                        >
                            <Compass className="size-4" />
                            Take a tour
                        </Button>
                        <Link href={newDonation()}>
                            <Button variant="outline">
                                <HeartHandshake className="size-4" />
                                Record donation
                            </Button>
                        </Link>
                        <Link href={newCampaign()}>
                            <Button>
                                <Plus className="size-4" />
                                New campaign
                            </Button>
                        </Link>
                    </div>
                </div>

                <DashboardTour
                    completed={tourCompleted}
                    startSignal={tourSignal}
                />

                {/* Trial banner */}
                {trialDaysLeft !== null && trialDaysLeft >= 0 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-500/30 bg-gradient-to-r from-amber-500/10 to-transparent px-5 py-4">
                        <div className="flex items-center gap-3">
                            <div className="flex size-9 items-center justify-center rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-400">
                                <Sparkles className="size-4.5" />
                            </div>
                            <div className="text-sm">
                                <p className="font-medium">
                                    {trialDaysLeft === 0
                                        ? 'Your free trial ends today'
                                        : `${trialDaysLeft} ${trialDaysLeft === 1 ? 'day' : 'days'} left on your free trial`}
                                </p>
                                <p className="text-muted-foreground">
                                    Upgrade any time to keep your campaigns
                                    running.
                                </p>
                            </div>
                        </div>
                        <Link href="/billing">
                            <Button
                                size="sm"
                                className="bg-amber-600 text-white hover:bg-amber-700"
                            >
                                Upgrade plan
                            </Button>
                        </Link>
                    </div>
                )}

                {/* Activation checklist — guides a new workspace to "ready".
                    Disappears once every step is complete. */}
                {!setup.done && (
                    <div className="flex flex-col gap-3 rounded-2xl border border-border bg-card p-5 shadow-sm">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div className="flex items-center gap-3">
                                <div className="flex size-9 items-center justify-center rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                    <Rocket className="size-4.5" />
                                </div>
                                <div className="text-sm">
                                    <p className="font-medium">
                                        Finish setting up your workspace
                                    </p>
                                    <p className="text-muted-foreground">
                                        {setup.completed} of {setup.total} done
                                        · {setup.percent}%
                                    </p>
                                </div>
                            </div>
                            <Link href={gettingStarted()}>
                                <Button size="sm">Continue setup</Button>
                            </Link>
                        </div>
                        <div className="h-2 overflow-hidden rounded-full bg-muted">
                            <div
                                className="h-full rounded-full bg-emerald-500 transition-[width] duration-500"
                                style={{ width: `${setup.percent}%` }}
                            />
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {setup.items
                                .filter((i) => !i.done && i.href)
                                .slice(0, 4)
                                .map((i) => (
                                    <Link
                                        key={i.key}
                                        href={i.href as string}
                                        className="inline-flex items-center gap-1 rounded-full border border-border px-3 py-1 text-xs text-muted-foreground transition-colors hover:border-emerald-500/50 hover:text-foreground"
                                    >
                                        {i.label}
                                        <ArrowUpRight className="size-3" />
                                    </Link>
                                ))}
                        </div>
                    </div>
                )}

                {/* KPI cards */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <KpiCard
                        label="Raised · 30 days"
                        value={money(kpis.raised.value, currency)}
                        change={kpis.raised.change}
                        icon={Wallet}
                        tint="bg-emerald-500/15 text-emerald-600 dark:text-emerald-400"
                    />
                    <KpiCard
                        label="Donations · 30 days"
                        value={kpis.donations.value.toLocaleString()}
                        change={kpis.donations.change}
                        icon={HeartHandshake}
                        tint="bg-sky-500/15 text-sky-600 dark:text-sky-400"
                    />
                    <KpiCard
                        label="Donors · 30 days"
                        value={kpis.donors.value.toLocaleString()}
                        change={kpis.donors.change}
                        icon={Users}
                        tint="bg-violet-500/15 text-violet-600 dark:text-violet-400"
                    />
                    <KpiCard
                        label="Average gift"
                        value={money(kpis.avg_gift.value, currency)}
                        change={kpis.avg_gift.change}
                        icon={TrendingUp}
                        tint="bg-amber-500/15 text-amber-600 dark:text-amber-400"
                    />
                </div>

                {/* Chart + recent donations */}
                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="rounded-2xl border border-border bg-card p-5 shadow-sm lg:col-span-2">
                        <div className="mb-4 flex items-start justify-between">
                            <div>
                                <h2 className="text-sm font-medium">
                                    Donations trend
                                </h2>
                                <p className="text-xs text-muted-foreground">
                                    Last 30 days
                                </p>
                            </div>
                            <div className="text-right">
                                <p className="text-lg font-semibold tabular-nums">
                                    {money(periodRaised, currency)}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    raised
                                </p>
                            </div>
                        </div>
                        <AreaChart
                            points={points}
                            color={brand}
                            format={(v) => money(v, currency)}
                        />
                    </div>

                    <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                        <div className="mb-4 flex items-center justify-between">
                            <h2 className="text-sm font-medium">
                                Recent donations
                            </h2>
                            <Link
                                href={donationsIndex()}
                                className="text-xs text-muted-foreground hover:text-foreground"
                            >
                                View all
                            </Link>
                        </div>
                        {recentDonations.length === 0 ? (
                            <div className="flex flex-col items-center justify-center gap-2 py-10 text-center">
                                <HeartHandshake className="size-6 text-muted-foreground" />
                                <p className="text-sm text-muted-foreground">
                                    No donations yet.
                                </p>
                            </div>
                        ) : (
                            <ul className="flex flex-col gap-1">
                                {recentDonations.map((d) => (
                                    <li
                                        key={d.id}
                                        className="flex items-center gap-3 rounded-lg px-2 py-2 hover:bg-muted/50"
                                    >
                                        <div className="flex size-9 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-medium text-muted-foreground">
                                            {d.donor ? initials(d.donor) : '★'}
                                        </div>
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-medium">
                                                {d.donor ?? 'Anonymous'}
                                            </p>
                                            <p className="truncate text-xs text-muted-foreground">
                                                {d.campaign ?? '—'}
                                            </p>
                                        </div>
                                        <div className="text-right">
                                            <p className="text-sm font-semibold tabular-nums">
                                                {money(d.amount, d.currency)}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {timeAgo(d.donated_at)}
                                            </p>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </div>

                {/* Top campaigns */}
                <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                    <div className="mb-4 flex items-center justify-between">
                        <div>
                            <h2 className="text-sm font-medium">
                                Top campaigns
                            </h2>
                            <p className="text-xs text-muted-foreground">
                                {totals.active_campaigns} active ·{' '}
                                {money(totals.lifetime_raised, currency)} raised
                                all-time
                            </p>
                        </div>
                        <Link
                            href={campaignsIndex()}
                            className="text-xs text-muted-foreground hover:text-foreground"
                        >
                            View all
                        </Link>
                    </div>

                    {topCampaigns.length === 0 ? (
                        <div className="flex flex-col items-center justify-center gap-3 py-12 text-center">
                            <div className="flex size-11 items-center justify-center rounded-full bg-muted">
                                <Megaphone className="size-5 text-muted-foreground" />
                            </div>
                            <p className="text-sm text-muted-foreground">
                                No campaigns yet — launch your first to start
                                raising.
                            </p>
                            <Link href={newCampaign()}>
                                <Button variant="outline" size="sm">
                                    <Plus className="size-4" />
                                    New campaign
                                </Button>
                            </Link>
                        </div>
                    ) : (
                        <ul className="flex flex-col divide-y divide-border">
                            {topCampaigns.map((c) => {
                                const pct =
                                    c.goal_amount > 0
                                        ? Math.min(
                                              100,
                                              Math.round(
                                                  (c.raised / c.goal_amount) *
                                                      100,
                                              ),
                                          )
                                        : 0;

                                return (
                                    <li
                                        key={c.id}
                                        className="flex items-center gap-4 py-3"
                                    >
                                        <div className="min-w-0 flex-1">
                                            <div className="flex items-center gap-2">
                                                <Link
                                                    href={editCampaign(c.id)}
                                                    className="truncate text-sm font-medium hover:underline"
                                                >
                                                    {c.title}
                                                </Link>
                                                <span
                                                    className={cn(
                                                        'shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium capitalize',
                                                        statusStyles[
                                                            c.status
                                                        ] ?? statusStyles.draft,
                                                    )}
                                                >
                                                    {c.status}
                                                </span>
                                            </div>
                                            <div className="mt-1.5 flex items-center gap-3">
                                                <div className="h-1.5 w-full max-w-xs overflow-hidden rounded-full bg-muted">
                                                    <div
                                                        className="h-full rounded-full bg-emerald-500 transition-all"
                                                        style={{
                                                            width: `${pct}%`,
                                                        }}
                                                    />
                                                </div>
                                                <span className="shrink-0 text-xs text-muted-foreground tabular-nums">
                                                    {c.donations_count}{' '}
                                                    {c.donations_count === 1
                                                        ? 'gift'
                                                        : 'gifts'}
                                                </span>
                                            </div>
                                        </div>
                                        <div className="text-right">
                                            <p className="text-sm font-semibold tabular-nums">
                                                {money(c.raised, c.currency)}
                                            </p>
                                            <p className="text-xs text-muted-foreground tabular-nums">
                                                of{' '}
                                                {money(
                                                    c.goal_amount,
                                                    c.currency,
                                                )}
                                            </p>
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </div>

                {/* Quick link to analytics */}
                <Link
                    href={analyticsIndex()}
                    className="flex items-center justify-between rounded-2xl border border-border bg-card px-5 py-4 text-sm shadow-sm transition-colors hover:bg-muted/40"
                >
                    <span className="flex items-center gap-3">
                        <span className="flex size-9 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                            <BarChart3 className="size-4.5" />
                        </span>
                        <span>
                            <span className="font-medium">
                                Dive into analytics
                            </span>
                            <span className="block text-muted-foreground">
                                Trends, top campaigns, and donor insights over
                                any range.
                            </span>
                        </span>
                    </span>
                    <ArrowUpRight className="size-4 text-muted-foreground" />
                </Link>
            </div>
        </>
    );
}
