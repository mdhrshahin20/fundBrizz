import { Head, router, usePage } from '@inertiajs/react';
import { Check, Copy, Link2, RefreshCw } from 'lucide-react';
import { useState } from 'react';
import { InsightsView } from '@/components/insights-view';
import type { InsightsReport } from '@/components/insights-view';
import { index, share } from '@/routes/tenant/insights';

type Props = {
    report: InsightsReport;
    share: { enabled: boolean; url: string | null };
};

type SharedProps = {
    tenant: { branding: { primary_color: string } } | null;
};

const RANGES = [
    { days: 30, label: '30 days' },
    { days: 90, label: '90 days' },
    { days: 365, label: '12 months' },
];

export default function Insights({ report, share: shareInfo }: Props) {
    const { tenant } = usePage<SharedProps>().props;
    const brand = tenant?.branding.primary_color ?? '#10b981';
    const [copied, setCopied] = useState(false);

    const setRange = (days: number) => {
        router.get(
            index().url,
            { days },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const doShare = (action: 'enable' | 'regenerate' | 'disable') => {
        router.post(share().url, { action }, { preserveScroll: true });
    };

    const copyUrl = () => {
        if (!shareInfo.url) {
            return;
        }

        navigator.clipboard?.writeText(shareInfo.url).then(() => {
            setCopied(true);
            setTimeout(() => setCopied(false), 1600);
        });
    };

    return (
        <>
            <Head title="Insights" />

            <div className="mx-auto flex max-w-3xl flex-col gap-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Insights
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Funnel, retention, forecast, and where your donors
                            come from.
                        </p>
                    </div>
                    <div className="flex rounded-lg border border-border p-0.5 text-xs font-medium">
                        {RANGES.map((r) => (
                            <button
                                key={r.days}
                                onClick={() => setRange(r.days)}
                                className={`rounded-md px-3 py-1 transition ${
                                    report.range_days === r.days
                                        ? 'bg-muted text-foreground'
                                        : 'text-muted-foreground hover:text-foreground'
                                }`}
                            >
                                {r.label}
                            </button>
                        ))}
                    </div>
                </div>

                <InsightsView report={report} brand={brand} />

                {/* Share */}
                <div className="rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <h2 className="flex items-center gap-2 text-sm font-medium">
                        <Link2 className="size-4" />
                        Shareable dashboard
                    </h2>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Publish a read-only link to these numbers — no login
                        required.
                    </p>

                    {shareInfo.enabled && shareInfo.url ? (
                        <div className="mt-4 flex flex-col gap-3">
                            <div className="flex flex-wrap gap-2">
                                <input
                                    readOnly
                                    value={shareInfo.url}
                                    onFocus={(e) => e.currentTarget.select()}
                                    className="h-10 flex-1 rounded-md border border-input bg-background px-3 font-mono text-xs shadow-sm"
                                />
                                <button
                                    type="button"
                                    onClick={copyUrl}
                                    className="inline-flex h-10 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:opacity-90"
                                >
                                    {copied ? (
                                        <Check className="size-4" />
                                    ) : (
                                        <Copy className="size-4" />
                                    )}
                                    {copied ? 'Copied' : 'Copy'}
                                </button>
                            </div>
                            <div className="flex gap-3">
                                <button
                                    type="button"
                                    onClick={() => doShare('regenerate')}
                                    className="inline-flex items-center gap-1.5 text-xs text-muted-foreground hover:text-foreground"
                                >
                                    <RefreshCw className="size-3.5" />
                                    Regenerate
                                </button>
                                <button
                                    type="button"
                                    onClick={() => doShare('disable')}
                                    className="text-xs text-muted-foreground hover:text-red-600"
                                >
                                    Disable link
                                </button>
                            </div>
                        </div>
                    ) : (
                        <button
                            type="button"
                            onClick={() => doShare('enable')}
                            className="mt-4 inline-flex h-10 items-center gap-2 rounded-full bg-primary px-5 text-sm font-semibold text-primary-foreground hover:opacity-90"
                        >
                            <Link2 className="size-4" />
                            Enable public link
                        </button>
                    )}
                </div>
            </div>
        </>
    );
}
