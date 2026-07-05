import { Head, router } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    cancel as cancelRoute,
    checkout,
    paddleCheckout,
    portal,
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
    features: string[];
    purchasable: boolean;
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
    const subscribe = (plan: Plan) => {
        if (provider === 'stripe') {
            router.post(checkout().url, { plan: plan.id });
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
                credentials: 'same-origin',
            });
            if (!res.ok) {
                return;
            }
            const { options } = await res.json();
            const p = await loadPaddle(
                paddle.client_token ?? '',
                paddle.sandbox,
            );
            p?.Checkout.open(options);
        })();
    };

    const switchPlan = (plan: Plan) => {
        router.post(swap().url, { plan: plan.id }, { preserveScroll: true });
    };

    const cancel = () => {
        if (confirm('Cancel your subscription at the end of the period?')) {
            router.post(cancelRoute().url, {}, { preserveScroll: true });
        }
    };

    const statusLabel = subscription.active
        ? subscription.on_grace_period
            ? 'Cancelling'
            : 'Active'
        : subscription.on_trial
          ? 'Trial'
          : 'Inactive';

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

                {/* Current status */}
                <div className="rounded-xl border border-border p-5">
                    <div className="flex items-center gap-3">
                        <span className="font-medium">Current status</span>
                        <Badge
                            variant={
                                subscription.active || subscription.on_trial
                                    ? 'default'
                                    : 'secondary'
                            }
                        >
                            {statusLabel}
                        </Badge>
                    </div>
                    <div className="mt-2 text-sm text-muted-foreground">
                        {subscription.on_trial && subscription.trial_ends_at && (
                            <p>Trial ends {date(subscription.trial_ends_at)}.</p>
                        )}
                        {subscription.on_grace_period && subscription.ends_at && (
                            <p>Access ends {date(subscription.ends_at)}.</p>
                        )}
                        {subscription.card_last_four && (
                            <p>Card on file ending in {subscription.card_last_four}.</p>
                        )}
                    </div>
                    {subscription.active && !subscription.on_grace_period && (
                        <Button
                            variant="ghost"
                            size="sm"
                            className="mt-3 text-destructive"
                            onClick={cancel}
                        >
                            Cancel subscription
                        </Button>
                    )}
                </div>

                {/* Plans */}
                <div className="grid gap-6 lg:grid-cols-3">
                    {plans.map((plan) => {
                        const isCurrent = subscription.plan_id === plan.id;

                        return (
                            <div
                                key={plan.id}
                                className="flex flex-col rounded-xl border border-border p-6"
                            >
                                <div className="flex items-center justify-between">
                                    <h3 className="text-lg font-semibold">
                                        {plan.name}
                                    </h3>
                                    {isCurrent && <Badge>Current</Badge>}
                                </div>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {plan.description}
                                </p>
                                <div className="mt-4">
                                    <span className="text-3xl font-semibold">
                                        {money(plan.price, plan.currency)}
                                    </span>
                                    <span className="text-sm text-muted-foreground">
                                        /{plan.interval}
                                    </span>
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

