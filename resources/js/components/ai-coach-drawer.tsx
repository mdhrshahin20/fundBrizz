import { Loader2, Sparkles, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { campaignCoach } from '@/routes/tenant/ai';

type Fix = {
    title: string;
    detail: string;
    impact: 'high' | 'medium' | 'low';
};

type Coach = { score?: number; summary?: string; fixes?: Fix[] };

function xsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

const impactStyles: Record<Fix['impact'], string> = {
    high: 'bg-red-500/15 text-red-600 dark:text-red-400',
    medium: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
    low: 'bg-muted text-muted-foreground',
};

function scoreColor(score: number): string {
    if (score >= 70) {
        return '#10b981';
    }
    if (score >= 40) {
        return '#f59e0b';
    }
    return '#ef4444';
}

function Gauge({ score }: { score: number }) {
    const clamped = Math.max(0, Math.min(100, score));
    const r = 52;
    const circumference = 2 * Math.PI * r;
    const dash = (clamped / 100) * circumference;

    return (
        <div className="relative size-32">
            <svg viewBox="0 0 120 120" className="size-full -rotate-90">
                <circle
                    cx="60"
                    cy="60"
                    r={r}
                    fill="none"
                    strokeWidth="10"
                    className="stroke-muted"
                />
                <circle
                    cx="60"
                    cy="60"
                    r={r}
                    fill="none"
                    strokeWidth="10"
                    strokeLinecap="round"
                    stroke={scoreColor(clamped)}
                    strokeDasharray={`${dash} ${circumference}`}
                />
            </svg>
            <div className="absolute inset-0 flex flex-col items-center justify-center">
                <span className="text-3xl font-bold tabular-nums">
                    {clamped}
                </span>
                <span className="text-xs text-muted-foreground">/ 100</span>
            </div>
        </div>
    );
}

export function AiCoachDrawer({
    open,
    onClose,
    campaignId,
}: {
    open: boolean;
    onClose: () => void;
    campaignId: number;
}) {
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [coach, setCoach] = useState<Coach | null>(null);

    useEffect(() => {
        if (!open) {
            return;
        }
        let cancelled = false;
        setLoading(true);
        setError(null);
        setCoach(null);
        (async () => {
            try {
                const res = await fetch(campaignCoach(campaignId).url, {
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
                    setError('The review could not be generated — try again.');
                } else {
                    setCoach(data.coach as Coach);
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
        })();

        return () => {
            cancelled = true;
        };
    }, [open, campaignId]);

    if (!open) {
        return null;
    }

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
                        AI Fundraising Coach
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
                            <p className="text-sm">
                                Reviewing your campaign…
                            </p>
                        </div>
                    )}

                    {error && !loading && (
                        <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                            {error}
                        </div>
                    )}

                    {coach && !loading && (
                        <>
                            <div className="flex flex-col items-center gap-3 text-center">
                                <Gauge score={coach.score ?? 0} />
                                {coach.summary && (
                                    <p className="max-w-sm text-sm text-muted-foreground">
                                        {coach.summary}
                                    </p>
                                )}
                            </div>

                            {coach.fixes && coach.fixes.length > 0 && (
                                <div className="flex flex-col gap-2">
                                    <h3 className="text-sm font-medium">
                                        Suggested improvements
                                    </h3>
                                    {coach.fixes.map((fix, i) => (
                                        <div
                                            key={i}
                                            className="rounded-xl border border-border p-4"
                                        >
                                            <div className="flex items-center justify-between gap-3">
                                                <span className="font-medium">
                                                    {fix.title}
                                                </span>
                                                <span
                                                    className={`rounded-full px-2 py-0.5 text-[11px] font-medium capitalize ${impactStyles[fix.impact] ?? impactStyles.low}`}
                                                >
                                                    {fix.impact}
                                                </span>
                                            </div>
                                            <p className="mt-1 text-sm text-muted-foreground">
                                                {fix.detail}
                                            </p>
                                        </div>
                                    ))}
                                </div>
                            )}

                            <p className="text-xs text-muted-foreground">
                                AI-generated from your live metrics — use your
                                judgement.
                            </p>
                        </>
                    )}
                </div>
            </div>
        </div>
    );
}
