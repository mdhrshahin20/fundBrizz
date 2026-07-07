import { Link } from '@inertiajs/react';
import { Check, Sparkles } from 'lucide-react';
import { useState } from 'react';
import { cn } from '@/lib/utils';

export type PublicPlan = {
    id: string;
    name: string;
    description: string | null;
    currency: string;
    monthly_price: number | null;
    yearly_price: number | null;
    lifetime_price: number | null;
    features: string[];
    is_popular: boolean;
    is_recommended: boolean;
};

type Period = 'month' | 'year';

function money(cents: number, currency: string, fraction = 0): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency.toUpperCase(),
        minimumFractionDigits: fraction,
        maximumFractionDigits: fraction,
    }).format(cents / 100);
}

/** Annual savings vs paying monthly, as a whole percentage (0 when N/A). */
function savings(plan: PublicPlan): number {
    if (!plan.monthly_price || !plan.yearly_price) return 0;
    const yearlyIfMonthly = plan.monthly_price * 12;
    return Math.max(
        0,
        Math.round(((yearlyIfMonthly - plan.yearly_price) / yearlyIfMonthly) * 100),
    );
}

export function PricingPlans({
    plans,
    registerHref = '/register',
    contactHref = '/contact',
}: {
    plans: PublicPlan[];
    registerHref?: string;
    contactHref?: string;
}) {
    const [period, setPeriod] = useState<Period>('month');

    const hasYearly = plans.some((p) => p.yearly_price !== null);
    const maxSaving = Math.max(0, ...plans.map(savings));

    return (
        <div className="flex flex-col gap-8">
            {/* Billing toggle */}
            {hasYearly && (
                <div className="flex flex-col items-center gap-2">
                    <div className="inline-flex items-center rounded-full border border-border bg-card p-1 text-sm shadow-sm">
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
                        <span className="inline-flex items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                            <Sparkles className="size-3.5" />
                            Save up to {maxSaving}% with annual billing
                        </span>
                    )}
                </div>
            )}

            {/* Plan cards */}
            <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                {plans.map((plan) => {
                    const featured = plan.is_recommended || plan.is_popular;
                    const priceCents =
                        period === 'year'
                            ? (plan.yearly_price ?? plan.monthly_price)
                            : (plan.monthly_price ?? plan.yearly_price);
                    // When showing yearly, display the per-month equivalent.
                    const perMonth =
                        period === 'year' && plan.yearly_price
                            ? Math.round(plan.yearly_price / 12)
                            : priceCents;
                    const save = savings(plan);

                    return (
                        <div
                            key={plan.id}
                            className={cn(
                                'group relative flex flex-col gap-6 rounded-3xl border p-7 shadow-sm transition-all duration-200 hover:-translate-y-1',
                                featured
                                    ? 'border-emerald-500/60 bg-gradient-to-b from-emerald-500/[0.08] to-card shadow-lg shadow-emerald-600/10 ring-1 ring-emerald-500/40 hover:shadow-xl hover:shadow-emerald-600/20'
                                    : 'border-border bg-card hover:border-emerald-500/30 hover:shadow-xl hover:shadow-emerald-600/5',
                            )}
                        >
                            {featured && (
                                <span className="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-gradient-to-r from-emerald-500 to-teal-600 px-3 py-1 text-xs font-semibold text-white shadow-lg shadow-emerald-600/30">
                                    {plan.is_recommended
                                        ? 'Recommended'
                                        : 'Most popular'}
                                </span>
                            )}

                            <div className="flex flex-col gap-1">
                                <h3 className="text-lg font-semibold">
                                    {plan.name}
                                </h3>
                                {plan.description && (
                                    <p className="text-sm text-muted-foreground">
                                        {plan.description}
                                    </p>
                                )}
                            </div>

                            <div>
                                <div className="flex items-baseline gap-1.5">
                                    <span className="text-4xl font-bold tracking-tight">
                                        {perMonth !== null
                                            ? money(perMonth, plan.currency)
                                            : 'Custom'}
                                    </span>
                                    {perMonth !== null && (
                                        <span className="text-sm text-muted-foreground">
                                            /mo
                                        </span>
                                    )}
                                </div>
                                <p className="mt-1 h-4 text-xs text-muted-foreground">
                                    {period === 'year' && plan.yearly_price
                                        ? `Billed annually — ${money(plan.yearly_price, plan.currency)}/yr${save > 0 ? ` · save ${save}%` : ''}`
                                        : plan.monthly_price
                                          ? 'Billed monthly'
                                          : ''}
                                </p>
                                {plan.lifetime_price && (
                                    <p className="mt-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                                        or {money(plan.lifetime_price, plan.currency)}{' '}
                                        one-time (lifetime)
                                    </p>
                                )}
                            </div>

                            <Link
                                href={registerHref}
                                className={cn(
                                    'inline-flex h-10 w-full items-center justify-center rounded-xl text-sm font-semibold transition-all duration-200',
                                    featured
                                        ? 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-lg shadow-emerald-600/25 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-emerald-600/35'
                                        : 'border border-border hover:border-emerald-500/40 hover:bg-muted',
                                )}
                            >
                                Start free trial
                            </Link>

                            {plan.features.length > 0 && (
                                <ul className="flex flex-col gap-2.5 border-t border-border pt-5">
                                    {plan.features.map((f) => (
                                        <li
                                            key={f}
                                            className="flex items-start gap-2.5 text-sm text-muted-foreground"
                                        >
                                            <Check className="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                            {f}
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    );
                })}

                {/* Enterprise / contact card */}
                <div className="flex flex-col gap-6 rounded-3xl border border-dashed border-border bg-muted/20 p-7">
                    <div className="flex flex-col gap-1">
                        <h3 className="text-lg font-semibold">Enterprise</h3>
                        <p className="text-sm text-muted-foreground">
                            For large and multi-org organizations.
                        </p>
                    </div>
                    <div>
                        <span className="text-4xl font-bold tracking-tight">
                            Custom
                        </span>
                        <p className="mt-1 h-4 text-xs text-muted-foreground">
                            Tailored to your scale
                        </p>
                    </div>
                    <Link
                        href={contactHref}
                        className="inline-flex h-10 w-full items-center justify-center rounded-xl border border-border text-sm font-semibold transition hover:bg-muted"
                    >
                        Talk to sales
                    </Link>
                    <ul className="flex flex-col gap-2.5 border-t border-border pt-5">
                        {[
                            'SSO (SAML/OIDC) & white-label',
                            'Org-of-orgs hierarchy',
                            'Data-residency & SLA',
                            'Dedicated support',
                        ].map((f) => (
                            <li
                                key={f}
                                className="flex items-start gap-2.5 text-sm text-muted-foreground"
                            >
                                <Check className="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                {f}
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
        </div>
    );
}
