import { Head, Link } from '@inertiajs/react';
import {
    ArrowDownRight,
    ArrowUpRight,
    Ban,
    Building2,
    CreditCard,
    Minus,
    Repeat,
    Sparkles,
    TrendingUp,
    Users,
    Wallet,
    XCircle,
} from 'lucide-react';
import { AreaChart  } from '@/components/area-chart';
import type {ChartPoint} from '@/components/area-chart';
import { show as tenantShow } from '@/routes/admin/tenants';

type Money = { value: number; change: number | null };

type Props = {
    metrics: {
        mrr: Money;
        arr: number;
        active_subscriptions: number;
        trials: number;
        trial_conversion: number;
        churn_rate: number;
        arpu: number;
        ltv: number;
        new_customers: Money;
        failed_payments: number;
        active_workspaces: number;
        suspended_workspaces: number;
        canceled_accounts: number;
    };
    mrrTrend: Array<{ label: string; date: string; mrr: number }>;
    newSubscriptions: Array<{ label: string; count: number }>;
    revenueByPlan: Array<{ name: string; count: number; mrr: number }>;
    currency: string;
    recentTenants: Array<{
        id: string;
        name: string;
        hostname: string | null;
        plan: string | null;
        created_at: string;
    }>;
    acquisition: {
        sources: Array<{ label: string; count: number }>;
        types: Array<{ label: string; count: number }>;
    };
};

function money(cents: number, currency = 'usd', compact = false): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency.toUpperCase(),
        notation: compact ? 'compact' : 'standard',
        maximumFractionDigits: compact ? 1 : 0,
    }).format(cents / 100);
}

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

function AcquisitionCard({
    title,
    rows,
}: {
    title: string;
    rows: Array<{ label: string; count: number }>;
}) {
    const max = Math.max(1, ...rows.map((r) => r.count));

    return (
        <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
            <h2 className="mb-4 text-sm font-medium">{title}</h2>
            {rows.length === 0 ? (
                <p className="text-sm text-muted-foreground">No data yet.</p>
            ) : (
                <ul className="flex flex-col gap-2.5">
                    {rows.map((r) => (
                        <li key={r.label} className="flex flex-col gap-1">
                            <div className="flex items-center justify-between text-sm">
                                <span className="truncate">{r.label}</span>
                                <span className="text-muted-foreground tabular-nums">
                                    {r.count}
                                </span>
                            </div>
                            <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                <div
                                    className="h-full rounded-full bg-emerald-500"
                                    style={{
                                        width: `${(r.count / max) * 100}%`,
                                    }}
                                />
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

export default function AdminDashboard({
    metrics,
    mrrTrend,
    newSubscriptions,
    revenueByPlan,
    acquisition,
    currency,
    recentTenants,
}: Props) {
    const primary = [
        {
            label: 'MRR',
            value: money(metrics.mrr.value, currency),
            change: metrics.mrr.change,
            icon: Repeat,
        },
        { label: 'ARR', value: money(metrics.arr, currency), icon: TrendingUp },
        {
            label: 'Active subscriptions',
            value: metrics.active_subscriptions.toLocaleString(),
            icon: CreditCard,
        },
        {
            label: 'New customers',
            value: metrics.new_customers.value.toLocaleString(),
            change: metrics.new_customers.change,
            icon: Users,
            hint: 'this month',
        },
    ];

    const secondary = [
        { label: 'Trials active', value: metrics.trials.toLocaleString() },
        { label: 'Trial conversion', value: `${metrics.trial_conversion}%` },
        { label: 'Churn rate', value: `${metrics.churn_rate}%` },
        { label: 'ARPU', value: money(metrics.arpu, currency) },
        { label: 'LTV', value: money(metrics.ltv, currency, true) },
        {
            label: 'Failed payments',
            value: metrics.failed_payments.toLocaleString(),
        },
    ];

    const lifecycle = [
        {
            label: 'Active workspaces',
            value: metrics.active_workspaces,
            icon: Building2,
            tone: 'text-emerald-600 dark:text-emerald-400',
        },
        {
            label: 'Suspended',
            value: metrics.suspended_workspaces,
            icon: Ban,
            tone: 'text-amber-600 dark:text-amber-400',
        },
        {
            label: 'Canceled',
            value: metrics.canceled_accounts,
            icon: XCircle,
            tone: 'text-red-600 dark:text-red-400',
        },
    ];

    const trendPoints: ChartPoint[] = mrrTrend.map((m) => ({
        label: m.label,
        date: m.date,
        value: m.mrr,
    }));

    const maxNewSubs = Math.max(1, ...newSubscriptions.map((m) => m.count));
    const topPlanMrr = Math.max(1, ...revenueByPlan.map((p) => p.mrr));

    return (
        <>
            <Head title="Platform overview" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Platform overview
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Recurring revenue, subscriptions, and workspace
                        lifecycle across the platform.
                    </p>
                </div>

                {/* Primary metrics */}
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {primary.map((c) => (
                        <div
                            key={c.label}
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
                                {'change' in c && c.change !== undefined && (
                                    <Trend change={c.change} />
                                )}
                            </div>
                            <div className="mt-3 text-3xl font-semibold tracking-tight tabular-nums">
                                {c.value}
                            </div>
                            {'hint' in c && c.hint && (
                                <div className="mt-1 text-xs text-muted-foreground">
                                    {c.hint}
                                </div>
                            )}
                        </div>
                    ))}
                </div>

                {/* Secondary metric tiles */}
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    {secondary.map((c) => (
                        <div
                            key={c.label}
                            className="rounded-xl border border-border bg-card p-4 shadow-sm"
                        >
                            <div className="text-xs text-muted-foreground">
                                {c.label}
                            </div>
                            <div className="mt-1 text-xl font-semibold tabular-nums">
                                {c.value}
                            </div>
                        </div>
                    ))}
                </div>

                {/* MRR trend + new subscriptions */}
                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="rounded-2xl border border-border bg-card p-5 shadow-sm lg:col-span-2">
                        <div className="mb-4 flex items-center gap-2">
                            <Wallet className="size-4 text-muted-foreground" />
                            <h2 className="text-sm font-medium">
                                MRR over the last 12 months
                            </h2>
                        </div>
                        <AreaChart
                            points={trendPoints}
                            color="#10b981"
                            format={(v) => money(v, currency)}
                        />
                    </div>

                    <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                        <h2 className="mb-4 text-sm font-medium">
                            New subscriptions
                        </h2>
                        <div className="flex h-56 items-end justify-between gap-1.5">
                            {newSubscriptions.map((m) => (
                                <div
                                    key={m.label}
                                    className="flex flex-1 flex-col items-center gap-1.5"
                                    title={`${m.count} in ${m.label}`}
                                >
                                    <div className="flex w-full flex-1 items-end">
                                        <div
                                            className="w-full rounded-t bg-emerald-500/80"
                                            style={{
                                                height: `${(m.count / maxNewSubs) * 100}%`,
                                                minHeight:
                                                    m.count > 0 ? '4px' : '0',
                                            }}
                                        />
                                    </div>
                                    <span className="text-[10px] text-muted-foreground">
                                        {m.label}
                                    </span>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>

                {/* Revenue by plan + lifecycle + recent */}
                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                        <h2 className="mb-4 text-sm font-medium">
                            MRR by plan
                        </h2>
                        {revenueByPlan.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                No active subscriptions yet.
                            </p>
                        ) : (
                            <div className="flex flex-col gap-4">
                                {revenueByPlan.map((p) => (
                                    <div key={p.name}>
                                        <div className="mb-1.5 flex items-baseline justify-between text-sm">
                                            <span className="font-medium">
                                                {p.name}
                                                <span className="ml-1.5 text-xs text-muted-foreground">
                                                    ×{p.count}
                                                </span>
                                            </span>
                                            <span className="font-semibold tabular-nums">
                                                {money(p.mrr, currency)}
                                            </span>
                                        </div>
                                        <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                                            <div
                                                className="h-full rounded-full bg-emerald-500"
                                                style={{
                                                    width: `${Math.max((p.mrr / topPlanMrr) * 100, 3)}%`,
                                                }}
                                            />
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>

                    <div className="flex flex-col gap-3">
                        {lifecycle.map((c) => (
                            <div
                                key={c.label}
                                className="flex items-center justify-between rounded-2xl border border-border bg-card p-5 shadow-sm"
                            >
                                <div className="flex items-center gap-2.5">
                                    <c.icon className={`size-5 ${c.tone}`} />
                                    <span className="text-sm text-muted-foreground">
                                        {c.label}
                                    </span>
                                </div>
                                <span className="text-2xl font-semibold tabular-nums">
                                    {c.value}
                                </span>
                            </div>
                        ))}
                    </div>

                    <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                        <h2 className="mb-4 text-sm font-medium">
                            Recent workspaces
                        </h2>
                        <ul className="divide-y divide-border">
                            {recentTenants.map((t) => (
                                <li key={t.id} className="py-2.5 first:pt-0">
                                    <Link
                                        href={tenantShow(t.id).url}
                                        className="flex items-center justify-between gap-3 hover:opacity-80"
                                    >
                                        <div className="min-w-0">
                                            <div className="truncate text-sm font-medium">
                                                {t.name}
                                            </div>
                                            <div className="truncate text-xs text-muted-foreground">
                                                {t.hostname}
                                            </div>
                                        </div>
                                        <div className="shrink-0 text-right">
                                            {t.plan && (
                                                <span className="rounded-full bg-muted px-2 py-0.5 text-[10px] font-medium text-muted-foreground capitalize">
                                                    {t.plan}
                                                </span>
                                            )}
                                            <div className="mt-0.5 text-[10px] text-muted-foreground">
                                                {t.created_at}
                                            </div>
                                        </div>
                                    </Link>
                                </li>
                            ))}
                            {recentTenants.length === 0 && (
                                <li className="py-6 text-center text-sm text-muted-foreground">
                                    No workspaces yet.
                                </li>
                            )}
                        </ul>
                    </div>
                </div>

                {/* Acquisition — from onboarding business-discovery answers. */}
                <div className="grid gap-6 sm:grid-cols-2">
                    <AcquisitionCard
                        title="Acquisition sources"
                        rows={acquisition.sources}
                    />
                    <AcquisitionCard
                        title="Organization types"
                        rows={acquisition.types}
                    />
                </div>
            </div>
        </>
    );
}
