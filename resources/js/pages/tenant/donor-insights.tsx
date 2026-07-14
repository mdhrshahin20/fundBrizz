import { Head, Link } from '@inertiajs/react';
import {
    ArrowUpRight,
    Loader2,
    Sparkles,
    TrendingUp,
    UserMinus,
    X,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { donorStrategy } from '@/routes/tenant/ai';
import { show as donorShow } from '@/routes/tenant/donors';

type Donor = {
    id: number;
    name: string;
    email: string | null;
    gifts: number;
    lifetime: number;
    average_gift: number;
    last_gift_at: string;
    days_since_last: number;
    risk?: 'high' | 'medium' | 'low';
    suggested_ask?: number;
};

type Summary = {
    lapsing_count: number;
    lapsing_value: number;
    avg_days_since_last_gift: number;
    upgrade_count: number;
    upgrade_current_avg_gift: number;
    upgrade_potential_uplift: number;
    active_donors: number;
};

type Props = {
    insights: {
        currency: string;
        lapsing: Donor[];
        upgrades: Donor[];
        summary: Summary;
    };
    aiAvailable: boolean;
};

type Strategy = {
    summary?: string;
    lapsed_actions?: string[];
    upgrade_actions?: string[];
};

/** Defensive currency formatter — tenant currency may be unset (per-campaign). */
function money(cents: number, currency: string): string {
    const code = /^[A-Za-z]{3}$/.test(currency) ? currency : 'USD';

    try {
        return new Intl.NumberFormat(undefined, {
            style: 'currency',
            currency: code,
            maximumFractionDigits: 0,
        }).format(cents / 100);
    } catch {
        return `${code} ${Math.round(cents / 100).toLocaleString()}`;
    }
}

/** Whole dollars (summary figures already arrive in the org's currency units). */
function dollars(value: number, currency: string): string {
    return money(Math.round(value * 100), currency);
}

function xsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

const riskStyles: Record<NonNullable<Donor['risk']>, string> = {
    high: 'bg-red-500/15 text-red-600 dark:text-red-400',
    medium: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
    low: 'bg-muted text-muted-foreground',
};

function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

export default function DonorInsightsPage({ insights, aiAvailable }: Props) {
    const { currency, lapsing, upgrades, summary } = insights;
    const [open, setOpen] = useState(false);

    return (
        <>
            <Head title="Donor insights" />

            <div className="flex flex-col gap-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                            <TrendingUp className="size-5 text-primary" />
                            Donor insights
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Who's slipping away and who's ready for a bigger ask
                            — scored from your giving history.
                        </p>
                    </div>
                    {aiAvailable && (
                        <button
                            type="button"
                            onClick={() => setOpen(true)}
                            className="inline-flex h-10 items-center gap-2 rounded-full bg-primary px-5 text-sm font-semibold text-primary-foreground hover:opacity-90"
                        >
                            <Sparkles className="size-4" />
                            AI strategy
                        </button>
                    )}
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="At-risk donors"
                        value={String(summary.lapsing_count)}
                        hint={`${dollars(summary.lapsing_value, currency)} lifetime value at risk`}
                    />
                    <StatCard
                        label="Avg. days quiet"
                        value={String(summary.avg_days_since_last_gift)}
                        hint="Since last gift, at-risk donors"
                    />
                    <StatCard
                        label="Upgrade candidates"
                        value={String(summary.upgrade_count)}
                        hint={`${dollars(summary.upgrade_current_avg_gift, currency)} average gift today`}
                    />
                    <StatCard
                        label="Upgrade upside"
                        value={dollars(
                            summary.upgrade_potential_uplift,
                            currency,
                        )}
                        hint="If every suggested ask lands"
                    />
                </div>

                <section className="rounded-2xl border border-border bg-card shadow-sm">
                    <header className="flex items-center gap-2 border-b border-border px-5 py-4">
                        <UserMinus className="size-4.5 text-red-500" />
                        <h2 className="font-semibold">Lapse risk</h2>
                        <span className="text-sm text-muted-foreground">
                            Established donors who've gone quiet
                        </span>
                    </header>
                    {lapsing.length === 0 ? (
                        <EmptyRow text="No donors are flagged as lapsing. Nice retention!" />
                    ) : (
                        <DonorTable
                            donors={lapsing}
                            currency={currency}
                            variant="lapsing"
                        />
                    )}
                </section>

                <section className="rounded-2xl border border-border bg-card shadow-sm">
                    <header className="flex items-center gap-2 border-b border-border px-5 py-4">
                        <TrendingUp className="size-4.5 text-emerald-500" />
                        <h2 className="font-semibold">Upgrade potential</h2>
                        <span className="text-sm text-muted-foreground">
                            Loyal, recent donors ready for a bigger ask
                        </span>
                    </header>
                    {upgrades.length === 0 ? (
                        <EmptyRow text="No upgrade candidates yet — they'll appear as repeat giving builds." />
                    ) : (
                        <DonorTable
                            donors={upgrades}
                            currency={currency}
                            variant="upgrade"
                        />
                    )}
                </section>
            </div>

            {open && <StrategyDrawer onClose={() => setOpen(false)} />}
        </>
    );
}

function StatCard({
    label,
    value,
    hint,
}: {
    label: string;
    value: string;
    hint: string;
}) {
    return (
        <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
            <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {label}
            </p>
            <p className="mt-1 text-2xl font-semibold tabular-nums">{value}</p>
            <p className="mt-1 text-xs text-muted-foreground">{hint}</p>
        </div>
    );
}

function EmptyRow({ text }: { text: string }) {
    return (
        <p className="px-5 py-8 text-center text-sm text-muted-foreground">
            {text}
        </p>
    );
}

function DonorTable({
    donors,
    currency,
    variant,
}: {
    donors: Donor[];
    currency: string;
    variant: 'lapsing' | 'upgrade';
}) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full text-sm">
                <thead>
                    <tr className="border-b border-border text-left text-xs text-muted-foreground">
                        <th className="px-5 py-2.5 font-medium">Donor</th>
                        <th className="px-3 py-2.5 font-medium">Gifts</th>
                        <th className="px-3 py-2.5 font-medium">Lifetime</th>
                        <th className="px-3 py-2.5 font-medium">Avg gift</th>
                        <th className="px-3 py-2.5 font-medium">Last gift</th>
                        <th className="px-5 py-2.5 text-right font-medium">
                            {variant === 'lapsing' ? 'Risk' : 'Suggested ask'}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {donors.map((d) => (
                        <tr
                            key={d.id}
                            className="border-b border-border/60 last:border-0 hover:bg-muted/40"
                        >
                            <td className="px-5 py-3">
                                <Link
                                    href={donorShow(d.id).url}
                                    className="inline-flex items-center gap-1 font-medium hover:underline"
                                >
                                    {d.name}
                                    <ArrowUpRight className="size-3.5 text-muted-foreground" />
                                </Link>
                                {d.email && (
                                    <div className="text-xs text-muted-foreground">
                                        {d.email}
                                    </div>
                                )}
                            </td>
                            <td className="px-3 py-3 tabular-nums">
                                {d.gifts}
                            </td>
                            <td className="px-3 py-3 tabular-nums">
                                {money(d.lifetime, currency)}
                            </td>
                            <td className="px-3 py-3 tabular-nums">
                                {money(d.average_gift, currency)}
                            </td>
                            <td className="px-3 py-3 whitespace-nowrap text-muted-foreground">
                                {formatDate(d.last_gift_at)}
                                <span className="block text-xs">
                                    {d.days_since_last}d ago
                                </span>
                            </td>
                            <td className="px-5 py-3 text-right">
                                {variant === 'lapsing' && d.risk ? (
                                    <span
                                        className={`rounded-full px-2.5 py-0.5 text-xs font-medium capitalize ${riskStyles[d.risk]}`}
                                    >
                                        {d.risk}
                                    </span>
                                ) : (
                                    <span className="font-semibold text-emerald-600 tabular-nums dark:text-emerald-400">
                                        {money(d.suggested_ask ?? 0, currency)}
                                    </span>
                                )}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function StrategyDrawer({ onClose }: { onClose: () => void }) {
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);
    const [strategy, setStrategy] = useState<Strategy | null>(null);

    useEffect(() => {
        let cancelled = false;

        const load = async () => {
            try {
                const res = await fetch(donorStrategy().url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-XSRF-TOKEN': xsrfToken(),
                    },
                    credentials: 'same-origin',
                });
                const data = await res.json();

                if (cancelled) {
                    return;
                }

                if (!data.available) {
                    setError('AI is not enabled for this workspace yet.');
                } else if (!data.ok) {
                    setError(
                        'The strategy could not be generated — try again.',
                    );
                } else {
                    setStrategy(data.strategy as Strategy);
                }
            } catch {
                if (!cancelled) {
                    setError('Something went wrong. Please try again.');
                }
            } finally {
                if (!cancelled) {
                    setLoading(false);
                }
            }
        };

        void load();

        return () => {
            cancelled = true;
        };
    }, []);

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            onClick={onClose}
        >
            <div
                className="flex max-h-[85vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-border bg-card shadow-xl"
                onClick={(e) => e.stopPropagation()}
            >
                <div className="flex items-center justify-between border-b border-border px-5 py-4">
                    <h2 className="flex items-center gap-2 font-semibold">
                        <Sparkles className="size-4.5 text-primary" />
                        Retention & upgrade strategy
                    </h2>
                    <button
                        type="button"
                        onClick={onClose}
                        className="text-muted-foreground hover:text-foreground"
                        aria-label="Close"
                    >
                        <X className="size-5" />
                    </button>
                </div>

                <div className="flex flex-col gap-5 overflow-y-auto p-6">
                    {loading && (
                        <div className="flex flex-col items-center gap-3 py-10 text-muted-foreground">
                            <Loader2 className="size-6 animate-spin" />
                            <p className="text-sm">Building your plan…</p>
                        </div>
                    )}

                    {error && !loading && (
                        <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                            {error}
                        </div>
                    )}

                    {strategy && !loading && (
                        <>
                            {strategy.summary && (
                                <p className="text-sm text-muted-foreground">
                                    {strategy.summary}
                                </p>
                            )}
                            <ActionList
                                title="Win back lapsing donors"
                                actions={strategy.lapsed_actions}
                                accent="text-red-500"
                            />
                            <ActionList
                                title="Grow loyal donors"
                                actions={strategy.upgrade_actions}
                                accent="text-emerald-500"
                            />
                            <p className="text-xs text-muted-foreground">
                                AI-generated from your aggregate figures — no
                                individual donor data leaves your workspace.
                            </p>
                        </>
                    )}
                </div>
            </div>
        </div>
    );
}

function ActionList({
    title,
    actions,
    accent,
}: {
    title: string;
    actions?: string[];
    accent: string;
}) {
    if (!actions || actions.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-col gap-2">
            <h3 className={`text-sm font-semibold ${accent}`}>{title}</h3>
            <ul className="flex flex-col gap-2">
                {actions.map((action, i) => (
                    <li
                        key={i}
                        className="rounded-xl border border-border px-4 py-3 text-sm"
                    >
                        {action}
                    </li>
                ))}
            </ul>
        </div>
    );
}
