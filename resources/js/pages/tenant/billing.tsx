import { Head, router } from '@inertiajs/react';
import { Check, Tag } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import {
    cancel as cancelRoute,
    checkout,
    paddleCheckout,
    pause as pauseRoute,
    portal,
    resume as resumeRoute,
    retry as retryRoute,
    swap,
} from '@/routes/tenant/billing';

declare global {
    interface Window {
        Paddle?: {
            Environment: { set: (env: string) => void };
            Initialize: (opts: { token: string }) => void;
            Checkout: { open: (opts: Record<string, unknown>) => void };
        };
    }
}

type Plan = {
    id: string;
    name: string;
    description: string | null;
    price: number;
    currency: string;
    interval: string;
    monthly_price: number | null;
    yearly_price: number | null;
    lifetime_price: number | null;
    is_popular: boolean;
    is_recommended: boolean;
    features: string[];
    purchasable: boolean;
};

type Period = 'month' | 'year';

type Operations = {
    upgrade: boolean;
    downgrade: boolean;
    renew: boolean;
    pause: boolean;
    resume: boolean;
    refund: boolean;
    retry: boolean;
    cancel: boolean;
};

type Engine = {
    state: string;
    label: string;
    description: string;
    operations: Operations;
};

type Subscription = {
    active: boolean;
    on_trial: boolean;
    on_grace_period: boolean;
    canceled: boolean;
    status: string | null;
    plan_id: string | null;
    trial_ends_at: string | null;
    ends_at: string | null;
    card_last_four: string | null;
    engine: Engine;
};

const STATE_TONE: Record<string, string> = {
    active: 'bg-emerald-600 hover:bg-emerald-600',
    trial: 'bg-sky-600 hover:bg-sky-600',
    grace_period: 'bg-amber-500 hover:bg-amber-500',
    past_due: 'bg-red-600 hover:bg-red-600',
    paused: 'bg-zinc-500 hover:bg-zinc-500',
    canceled: 'bg-zinc-500 hover:bg-zinc-500',
    expired: 'bg-zinc-400 hover:bg-zinc-400',
    suspended: 'bg-red-700 hover:bg-red-700',
};

type Props = {
    provider: string;
    billingConfigured: boolean;
    paddle: {
        seller_id: string | null;
        client_token: string | null;
        sandbox: boolean;
    };
    plans: Plan[];
    subscription: Subscription;
};

/** Load Paddle.js once and initialise it with the platform's client token. */
function loadPaddle(token: string, sandbox: boolean): Promise<Window['Paddle']> {
    return new Promise((resolve, reject) => {
        const init = () => {
            if (!window.Paddle) {
                return reject(new Error('Paddle failed to load'));
            }

            if (sandbox) {
                window.Paddle.Environment.set('sandbox');
            }

            window.Paddle.Initialize({ token });
            resolve(window.Paddle);
        };

        if (window.Paddle) {
            return init();
        }

        const s = document.createElement('script');
        s.src = 'https://cdn.paddle.com/paddle/v2/paddle.js';
        s.onload = init;
        s.onerror = () => reject(new Error('Paddle failed to load'));
        document.head.appendChild(s);
    });
}

function money(cents: number, currency: string): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency.toUpperCase(),
    }).format(cents / 100);
}

export default function Billing({
    provider,
    billingConfigured,
    paddle,
    plans,
    subscription,
}: Props) {
    const [period, setPeriod] = useState<Period>('month');
    const [couponCode, setCouponCode] = useState('');
    const engine = subscription.engine;

    // Whether any plan offers a yearly price (so the period toggle is worth showing).
    const hasYearly = plans.some((p) => p.yearly_price !== null);

    // Annual savings vs monthly, per plan and the best across plans.
    const savingsPct = (plan: Plan): number => {
        if (!plan.monthly_price || !plan.yearly_price) {
return 0;
}

        const yearlyIfMonthly = plan.monthly_price * 12;

        return Math.max(
            0,
            Math.round(
                ((yearlyIfMonthly - plan.yearly_price) / yearlyIfMonthly) * 100,
            ),
        );
    };
    const maxSaving = Math.max(0, ...plans.map(savingsPct));

    // The plan's price (cents) for a billing period — maps 'month'/'year' to the
    // monthly_price/yearly_price fields.
    const priceFor = (plan: Plan, p: Period): number | null =>
        p === 'year' ? plan.yearly_price : plan.monthly_price;

    // The period to charge for a plan, falling back to whichever it offers.
    const periodOf = (plan: Plan): Period =>
        priceFor(plan, period) !== null
            ? period
            : plan.monthly_price !== null
              ? 'month'
              : 'year';

    const displayPrice = (plan: Plan) => {
        const p = periodOf(plan);

        return { cents: priceFor(plan, p) ?? plan.price, period: p };
    };

    const subscribe = (plan: Plan) => {
        const p = periodOf(plan);
        const coupon = couponCode.trim() || undefined;

        if (provider === 'stripe') {
            router.post(checkout().url, { plan: plan.id, period: p, coupon });

            return;
        }

        // Paddle: fetch the checkout options, then open the client-side overlay.
        void (async () => {
            const res = await fetch(paddleCheckout(plan.id).url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': decodeURIComponent(
                        (document.cookie.match(/XSRF-TOKEN=([^;]+)/) ?? [])[1] ??
                            '',
                    ),
                },
                body: JSON.stringify({ period: p }),
                credentials: 'same-origin',
            });

            if (!res.ok) {
                return;
            }

            const { options } = await res.json();
            const pad = await loadPaddle(
                paddle.client_token ?? '',
                paddle.sandbox,
            );
            pad?.Checkout.open(options);
        })();
    };

    const switchPlan = (plan: Plan) => {
        router.post(
            swap().url,
            { plan: plan.id, period: periodOf(plan) },
            { preserveScroll: true },
        );
    };

    const act = (url: string, confirmText?: string) => {
        if (confirmText && !confirm(confirmText)) {
            return;
        }

        router.post(url, {}, { preserveScroll: true });
    };

    const cancel = () =>
        act(
            cancelRoute().url,
            'Cancel your subscription at the end of the period?',
        );

    const date = (value: string | null) =>
        value ? new Date(value).toLocaleDateString() : null;

    return (
        <>
            <Head title="Billing" />

            <div className="flex flex-col gap-8">
                <div className="flex items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold">Billing</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage your subscription and payment method.
                        </p>
                    </div>
                    {subscription.active && billingConfigured && (
                        <a href={portal().url}>
                            <Button variant="outline">Manage billing</Button>
                        </a>
                    )}
                </div>

                {!billingConfigured && (
                    <div className="rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-700 dark:text-amber-400">
                        Billing isn't configured yet — the platform hasn't set up a
                        payment gateway. Please check back soon.
                    </div>
                )}

                {/* Current status — driven by the canonical billing state */}
                <div className="rounded-xl border border-border p-5">
                    <div className="flex items-center gap-3">
                        <span className="font-medium">Current status</span>
                        <Badge
                            className={cn(
                                'text-white',
                                STATE_TONE[engine.state] ?? 'bg-zinc-500',
                            )}
                        >
                            {engine.label}
                        </Badge>
                    </div>
                    <p className="mt-2 text-sm text-muted-foreground">
                        {engine.description}
                    </p>
                    <div className="mt-1 text-sm text-muted-foreground">
                        {subscription.on_trial && subscription.trial_ends_at && (
                            <p>Trial ends {date(subscription.trial_ends_at)}.</p>
                        )}
                        {subscription.on_grace_period && subscription.ends_at && (
                            <p>Access ends {date(subscription.ends_at)}.</p>
                        )}
                        {subscription.card_last_four && (
                            <p>
                                Card on file ending in{' '}
                                {subscription.card_last_four}.
                            </p>
                        )}
                    </div>

                    {/* Lifecycle operations available from the current state */}
                    {billingConfigured && (
                        <div className="mt-4 flex flex-wrap gap-2">
                            {engine.operations.retry && (
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => act(retryRoute().url)}
                                >
                                    Retry payment
                                </Button>
                            )}
                            {engine.operations.resume && (
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => act(resumeRoute().url)}
                                >
                                    Resume
                                </Button>
                            )}
                            {engine.operations.pause && (
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        act(
                                            pauseRoute().url,
                                            'Pause billing for this subscription?',
                                        )
                                    }
                                >
                                    Pause
                                </Button>
                            )}
                            {engine.operations.cancel && (
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    className="text-destructive"
                                    onClick={cancel}
                                >
                                    Cancel subscription
                                </Button>
                            )}
                        </div>
                    )}
                </div>

                {/* Billing period toggle (always shown when yearly is offered) */}
                {hasYearly && (
                    <div className="flex flex-col items-center gap-1.5">
                        <div className="inline-flex rounded-full border border-border bg-card p-1 text-sm shadow-sm">
                            {(['month', 'year'] as Period[]).map((p) => (
                                <button
                                    key={p}
                                    type="button"
                                    onClick={() => setPeriod(p)}
                                    className={cn(
                                        'rounded-full px-5 py-1.5 font-medium transition',
                                        period === p
                                            ? 'bg-foreground text-background'
                                            : 'text-muted-foreground hover:text-foreground',
                                    )}
                                >
                                    {p === 'month' ? 'Monthly' : 'Yearly'}
                                </button>
                            ))}
                        </div>
                        {maxSaving > 0 && (
                            <span className="text-xs font-medium text-emerald-600 dark:text-emerald-400">
                                Save up to {maxSaving}% with annual billing
                            </span>
                        )}
                    </div>
                )}

                {/* Promo code (needs a configured gateway to redeem) */}
                {billingConfigured && !subscription.active && (
                    <div className="flex flex-col items-center gap-1.5">
                        <div className="relative w-full max-w-xs">
                            <Tag className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                className="pl-9 uppercase"
                                placeholder="Promo code"
                                value={couponCode}
                                onChange={(e) => setCouponCode(e.target.value)}
                            />
                        </div>
                        <p className="text-xs text-muted-foreground">
                            Have a code? Enter it, then choose a plan.
                        </p>
                    </div>
                )}

                {/* Plans */}
                <div className="grid gap-6 lg:grid-cols-3">
                    {plans.map((plan) => {
                        const isCurrent = subscription.plan_id === plan.id;
                        const shown = displayPrice(plan);

                        return (
                            <div
                                key={plan.id}
                                className={cn(
                                    'flex flex-col rounded-xl border p-6',
                                    plan.is_recommended
                                        ? 'border-emerald-500 ring-1 ring-emerald-500'
                                        : 'border-border',
                                )}
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <h3 className="text-lg font-semibold">
                                        {plan.name}
                                    </h3>
                                    <div className="flex items-center gap-1">
                                        {plan.is_popular && (
                                            <Badge variant="secondary">
                                                Popular
                                            </Badge>
                                        )}
                                        {plan.is_recommended && (
                                            <Badge className="bg-emerald-600 hover:bg-emerald-600">
                                                Recommended
                                            </Badge>
                                        )}
                                        {isCurrent && <Badge>Current</Badge>}
                                    </div>
                                </div>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {plan.description}
                                </p>
                                <div className="mt-4">
                                    <span className="text-3xl font-semibold">
                                        {money(
                                            shown.period === 'year'
                                                ? Math.round(shown.cents / 12)
                                                : shown.cents,
                                            plan.currency,
                                        )}
                                    </span>
                                    <span className="text-sm text-muted-foreground">
                                        /mo
                                    </span>
                                    <div className="mt-1 h-4 text-xs text-muted-foreground">
                                        {shown.period === 'year'
                                            ? `Billed annually — ${money(shown.cents, plan.currency)}/yr${savingsPct(plan) > 0 ? ` · save ${savingsPct(plan)}%` : ''}`
                                            : 'Billed monthly'}
                                    </div>
                                    {plan.lifetime_price !== null && (
                                        <div className="mt-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                                            or{' '}
                                            {money(
                                                plan.lifetime_price,
                                                plan.currency,
                                            )}{' '}
                                            lifetime
                                        </div>
                                    )}
                                </div>
                                <ul className="mt-4 flex flex-1 flex-col gap-2 text-sm">
                                    {plan.features.map((feature) => (
                                        <li
                                            key={feature}
                                            className="flex items-center gap-2"
                                        >
                                            <Check className="size-4 text-emerald-500" />
                                            {feature}
                                        </li>
                                    ))}
                                </ul>
                                <Button
                                    className="mt-6"
                                    variant={
                                        subscription.active && !isCurrent
                                            ? 'outline'
                                            : 'default'
                                    }
                                    disabled={
                                        isCurrent ||
                                        !plan.purchasable ||
                                        !billingConfigured
                                    }
                                    onClick={() =>
                                        subscription.active
                                            ? switchPlan(plan)
                                            : subscribe(plan)
                                    }
                                >
                                    {isCurrent
                                        ? 'Current plan'
                                        : subscription.active
                                          ? 'Switch to this plan'
                                          : 'Subscribe'}
                                </Button>
                            </div>
                        );
                    })}
                </div>
            </div>
        </>
    );
}

