import { router } from '@inertiajs/react';
import { Sparkles } from 'lucide-react';
import { useCallback, useEffect, useLayoutEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { complete as tourComplete } from '@/routes/tenant/tour';

type TourStep = {
    /** `data-tour` value of the element to spotlight; null = centered step. */
    target: string | null;
    title: string;
    body: string;
};

const STEPS: TourStep[] = [
    {
        target: 'dashboard',
        title: 'Your dashboard',
        body: 'Your fundraising at a glance — totals, trends, and recent gifts.',
    },
    {
        target: 'campaigns',
        title: 'Campaigns',
        body: 'Create and manage donation campaigns with branded hosted pages.',
    },
    {
        target: 'crm',
        title: 'Donor CRM',
        body: 'Every donor in one place — tags, segments, and giving history.',
    },
    {
        target: 'analytics',
        title: 'Analytics',
        body: 'See what’s working with trends, sources, and conversion insights.',
    },
    {
        target: 'payments',
        title: 'Accept donations',
        body: 'Connect Stripe, PayPal, or offline pledges to start collecting.',
    },
    {
        target: 'settings',
        title: 'Settings',
        body: 'Organization profile, receipts, timezone, and currency live here.',
    },
    {
        target: null,
        title: 'AI, coming soon',
        body: 'AI will analyze your campaigns and suggest ways to raise more. Stay tuned!',
    },
];

type Rect = { top: number; left: number; width: number; height: number };

function DashboardTour({
    completed,
    startSignal,
}: {
    completed: boolean;
    startSignal: number;
}) {
    const [open, setOpen] = useState(false);
    const [index, setIndex] = useState(0);
    const [rect, setRect] = useState<Rect | null>(null);

    // Auto-start once for a member who hasn't seen it.
    useEffect(() => {
        if (!completed) {
            setIndex(0);
            setOpen(true);
        }
    }, [completed]);

    // Manual (re)start from the "Take a tour" button.
    useEffect(() => {
        if (startSignal > 0) {
            setIndex(0);
            setOpen(true);
        }
    }, [startSignal]);

    const step = STEPS[index];

    const measure = useCallback(() => {
        if (!step?.target) {
            setRect(null);
            return;
        }
        const el = document.querySelector<HTMLElement>(
            `[data-tour="${step.target}"]`,
        );
        if (!el) {
            setRect(null);
            return;
        }
        el.scrollIntoView({ block: 'nearest' });
        const r = el.getBoundingClientRect();
        setRect({ top: r.top, left: r.left, width: r.width, height: r.height });
    }, [step]);

    useLayoutEffect(() => {
        if (!open) {
            return;
        }
        measure();
        window.addEventListener('resize', measure);
        return () => window.removeEventListener('resize', measure);
    }, [open, measure]);

    if (!open || !step) {
        return null;
    }

    const finish = () => {
        setOpen(false);
        if (!completed) {
            router.post(
                tourComplete().url,
                {},
                { preserveScroll: true, preserveState: true },
            );
        }
    };

    const isLast = index === STEPS.length - 1;
    const next = () => (isLast ? finish() : setIndex((i) => i + 1));

    // Position the tooltip: to the right of a spotlighted sidebar item, or
    // centered when there's no target.
    const pad = 6;
    const tooltipStyle: React.CSSProperties = rect
        ? {
              position: 'fixed',
              top: Math.max(12, Math.min(rect.top, window.innerHeight - 220)),
              left: rect.left + rect.width + 16,
              width: 300,
          }
        : {
              position: 'fixed',
              top: '50%',
              left: '50%',
              transform: 'translate(-50%, -50%)',
              width: 320,
          };

    return (
        <div className="fixed inset-0 z-50" aria-live="polite">
            {/* Dimmer + spotlight. The box-shadow spread darkens everything
                except the cut-out around the target. */}
            {rect ? (
                <div
                    className="pointer-events-none fixed rounded-lg ring-2 ring-emerald-400 transition-all duration-300"
                    style={{
                        top: rect.top - pad,
                        left: rect.left - pad,
                        width: rect.width + pad * 2,
                        height: rect.height + pad * 2,
                        boxShadow: '0 0 0 9999px rgba(0,0,0,0.6)',
                    }}
                />
            ) : (
                <div className="fixed inset-0 bg-black/60" />
            )}

            {/* Tooltip card */}
            <div
                style={tooltipStyle}
                className="rounded-xl border border-border bg-popover p-4 text-popover-foreground shadow-xl"
            >
                <div className="flex items-center gap-2">
                    {step.target === null && (
                        <Sparkles className="size-4 text-emerald-500" />
                    )}
                    <p className="text-sm font-semibold">{step.title}</p>
                </div>
                <p className="mt-1 text-sm text-muted-foreground">
                    {step.body}
                </p>

                <div className="mt-4 flex items-center justify-between">
                    <div className="flex gap-1">
                        {STEPS.map((_, i) => (
                            <span
                                key={i}
                                className={
                                    i === index
                                        ? 'size-1.5 rounded-full bg-emerald-500'
                                        : 'size-1.5 rounded-full bg-muted-foreground/30'
                                }
                            />
                        ))}
                    </div>
                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            onClick={finish}
                            className="text-xs text-muted-foreground hover:text-foreground"
                        >
                            Skip tour
                        </button>
                        <Button size="sm" onClick={next}>
                            {isLast ? 'Finish' : 'Next'}
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    );
}

export default DashboardTour;
