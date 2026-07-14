import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    ExternalLink,
    Eye,
    HeartHandshake,
    Pencil,
    Target,
    TrendingUp,
    Users,
    Wallet,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { AreaChart  } from '@/components/area-chart';
import type {ChartPoint} from '@/components/area-chart';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { edit, index as campaignsIndex } from '@/routes/tenant/campaigns';

type Group = { label: string; count: number };

type Props = {
    campaign: {
        id: number;
        title: string;
        slug: string;
        status: string;
        goal_amount: number;
        currency: string;
        image_url: string | null;
        public_url: string;
    };
    kpis: {
        raised: number;
        goal: number;
        progress: number;
        donations: number;
        donors: number;
        views: number;
        conversion_rate: number;
        avg_gift: number;
    };
    series: { date: string; label: string; raised: number; visits: number }[];
    sources: {
        referrers: Group[];
        utm_source: Group[];
        utm_medium: Group[];
        utm_campaign: Group[];
    };
    attribution: { label: string; conversions: number; revenue: number }[];
    recentDonations: {
        id: number;
        donor: string | null;
        amount: number;
        currency: string;
        donated_at: string | null;
    }[];
    can: { update: boolean };
};

function money(cents: number, currency = 'USD'): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
        maximumFractionDigits: 0,
    }).format(cents / 100);
}

function timeAgo(iso: string | null): string {
    if (!iso) {
return '';
}

    const diff = Math.max(0, Date.now() - new Date(iso).getTime());
    const d = Math.floor(diff / 86400000);

    if (d > 0) {
return `${d}d ago`;
}

    const h = Math.floor(diff / 3600000);

    if (h > 0) {
return `${h}h ago`;
}

    return 'just now';
}

function Kpi({
    label,
    value,
    icon: Icon,
    tint,
}: {
    label: string;
    value: string;
    icon: typeof Wallet;
    tint: string;
}) {
    return (
        <div className="rounded-2xl border border-border bg-card p-5">
            <div
                className={cn(
                    'flex size-9 items-center justify-center rounded-lg',
                    tint,
                )}
            >
                <Icon className="size-4.5" />
            </div>
            <div className="mt-3 text-2xl font-semibold tracking-tight tabular-nums">
                {value}
            </div>
            <div className="mt-0.5 text-sm text-muted-foreground">{label}</div>
        </div>
    );
}

function SourceCard({ title, rows }: { title: string; rows: Group[] }) {
    const max = Math.max(1, ...rows.map((r) => r.count));

    return (
        <div className="rounded-2xl border border-border bg-card p-5">
            <h3 className="text-sm font-medium">{title}</h3>
            {rows.length === 0 ? (
                <p className="mt-3 text-sm text-muted-foreground">No data yet.</p>
            ) : (
                <ul className="mt-3 flex flex-col gap-2.5">
                    {rows.map((r) => (
                        <li key={r.label} className="flex flex-col gap-1">
                            <div className="flex items-center justify-between text-sm">
                                <span className="truncate">{r.label}</span>
                                <span className="tabular-nums text-muted-foreground">
                                    {r.count}
                                </span>
                            </div>
                            <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                <div
                                    className="h-full rounded-full bg-emerald-500"
                                    style={{ width: `${(r.count / max) * 100}%` }}
                                />
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

export default function CampaignAnalytics({
    campaign,
    kpis,
    series,
    sources,
    attribution,
    recentDonations,
    can,
}: Props) {
    const brand =
        usePage<{ tenant: { branding: { primary_color: string } } | null }>()
            .props.tenant?.branding.primary_color ?? '#10b981';
    const [metric, setMetric] = useState<'raised' | 'visits'>('raised');

    const points: ChartPoint[] = useMemo(
        () =>
            series.map((s) => ({
                label: s.label,
                date: s.date,
                value: metric === 'raised' ? s.raised : s.visits,
            })),
        [series, metric],
    );

    return (
        <>
            <Head title={`Analytics — ${campaign.title}`} />

            <div className="flex flex-col gap-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <Link
                            href={campaignsIndex()}
                            className="flex size-9 items-center justify-center rounded-lg border border-border text-muted-foreground hover:bg-muted"
                        >
                            <ArrowLeft className="size-4" />
                        </Link>
                        <div>
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {campaign.title}
                            </h1>
                            <p className="mt-0.5 text-sm text-muted-foreground">
                                Campaign analytics
                            </p>
                        </div>
                    </div>
                    <div className="flex items-center gap-2">
                        <a
                            href={campaign.public_url}
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <Button variant="outline">
                                <ExternalLink className="size-4" />
                                View page
                            </Button>
                        </a>
                        {can.update && (
                            <Link href={edit(campaign.id)}>
                                <Button variant="outline">
                                    <Pencil className="size-4" />
                                    Edit
                                </Button>
                            </Link>
                        )}
                    </div>
                </div>

                {/* KPIs */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                    <Kpi
                        label="Raised"
                        value={money(kpis.raised, campaign.currency)}
                        icon={Wallet}
                        tint="bg-emerald-500/15 text-emerald-600 dark:text-emerald-400"
                    />
                    <Kpi
                        label={`of ${money(kpis.goal, campaign.currency)} · ${kpis.progress}%`}
                        value={`${kpis.progress}%`}
                        icon={Target}
                        tint="bg-teal-500/15 text-teal-600 dark:text-teal-400"
                    />
                    <Kpi
                        label="Donations"
                        value={kpis.donations.toLocaleString()}
                        icon={HeartHandshake}
                        tint="bg-sky-500/15 text-sky-600 dark:text-sky-400"
                    />
                    <Kpi
                        label="Page views"
                        value={kpis.views.toLocaleString()}
                        icon={Eye}
                        tint="bg-violet-500/15 text-violet-600 dark:text-violet-400"
                    />
                    <Kpi
                        label="Conversion rate"
                        value={`${kpis.conversion_rate}%`}
                        icon={TrendingUp}
                        tint="bg-amber-500/15 text-amber-600 dark:text-amber-400"
                    />
                    <Kpi
                        label="Avg gift"
                        value={money(kpis.avg_gift, campaign.currency)}
                        icon={Users}
                        tint="bg-rose-500/15 text-rose-600 dark:text-rose-400"
                    />
                </div>

                {/* Trend chart */}
                <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                    <div className="mb-4 flex items-center justify-between">
                        <div>
                            <h2 className="text-sm font-medium">Trend</h2>
                            <p className="text-xs text-muted-foreground">
                                Last 30 days
                            </p>
                        </div>
                        <div className="inline-flex rounded-lg border border-border p-0.5 text-sm">
                            {(['raised', 'visits'] as const).map((m) => (
                                <button
                                    key={m}
                                    type="button"
                                    onClick={() => setMetric(m)}
                                    className={cn(
                                        'rounded-md px-3 py-1 font-medium capitalize transition-colors',
                                        metric === m
                                            ? 'bg-foreground text-background'
                                            : 'text-muted-foreground hover:text-foreground',
                                    )}
                                >
                                    {m === 'visits' ? 'Views' : 'Raised'}
                                </button>
                            ))}
                        </div>
                    </div>
                    <AreaChart
                        points={points}
                        color={brand}
                        format={(v) =>
                            metric === 'raised'
                                ? money(v, campaign.currency)
                                : `${v.toLocaleString()} views`
                        }
                    />
                </div>

                {/* Marketing / traffic sources */}
                <div>
                    <h2 className="mb-3 text-sm font-medium text-muted-foreground">
                        Traffic sources
                    </h2>
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <SourceCard title="Referrers" rows={sources.referrers} />
                        <SourceCard
                            title="UTM source"
                            rows={sources.utm_source}
                        />
                        <SourceCard
                            title="UTM medium"
                            rows={sources.utm_medium}
                        />
                        <SourceCard
                            title="UTM campaign"
                            rows={sources.utm_campaign}
                        />
                    </div>
                </div>

                {/* Conversions attributed by source */}
                <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                    <div className="mb-4">
                        <h2 className="text-sm font-medium">
                            Conversions by source
                        </h2>
                        <p className="text-xs text-muted-foreground">
                            Which first-touch source drove each completed gift.
                        </p>
                    </div>
                    {attribution.length === 0 ? (
                        <p className="py-6 text-center text-sm text-muted-foreground">
                            No attributed conversions yet.
                        </p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="text-left text-muted-foreground">
                                    <tr>
                                        <th className="pb-2 font-medium">
                                            Source
                                        </th>
                                        <th className="pb-2 text-right font-medium">
                                            Conversions
                                        </th>
                                        <th className="pb-2 text-right font-medium">
                                            Revenue
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {attribution.map((a) => (
                                        <tr key={a.label}>
                                            <td className="py-2.5 font-medium capitalize">
                                                {a.label}
                                            </td>
                                            <td className="py-2.5 text-right tabular-nums text-muted-foreground">
                                                {a.conversions.toLocaleString()}
                                            </td>
                                            <td className="py-2.5 text-right font-semibold tabular-nums">
                                                {money(
                                                    a.revenue,
                                                    campaign.currency,
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>

                {/* Recent donations */}
                <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                    <h2 className="mb-4 text-sm font-medium">Recent donations</h2>
                    {recentDonations.length === 0 ? (
                        <p className="py-6 text-center text-sm text-muted-foreground">
                            No donations yet.
                        </p>
                    ) : (
                        <ul className="flex flex-col divide-y divide-border">
                            {recentDonations.map((d) => (
                                <li
                                    key={d.id}
                                    className="flex items-center justify-between py-2.5"
                                >
                                    <span className="text-sm">
                                        {d.donor ?? (
                                            <span className="text-muted-foreground italic">
                                                Anonymous
                                            </span>
                                        )}
                                    </span>
                                    <span className="flex items-center gap-3">
                                        <span className="text-sm font-semibold tabular-nums">
                                            {money(d.amount, d.currency)}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {timeAgo(d.donated_at)}
                                        </span>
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
