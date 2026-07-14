import { Head, router } from '@inertiajs/react';
import {
    AlertTriangle,
    Ban,
    Pause,
    Pencil,
    Play,
    Repeat,
    TrendingUp,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { update } from '@/routes/tenant/recurring';

type Plan = {
    id: number;
    donor: string | null;
    campaign: string | null;
    amount: number;
    currency: string;
    frequency: string;
    status: string;
    next_charge_at: string | null;
    failed_attempts: number;
};

type Props = {
    stats: {
        mrr: number;
        active: number;
        paused: number;
        cancelled: number;
        failing: number;
    };
    plans: Plan[];
    canManage: boolean;
};

function money(cents: number, currency = 'USD'): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
        maximumFractionDigits: 0,
    }).format(cents / 100);
}

const statusStyles: Record<string, string> = {
    active: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
    paused: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
    cancelled: 'bg-muted text-muted-foreground',
};

export default function Recurring({ stats, plans, canManage }: Props) {
    const act = (plan: Plan, action: string, amount?: number) => {
        router.patch(
            update(plan.id).url,
            amount !== undefined ? { action, amount } : { action },
            { preserveScroll: true },
        );
    };

    const changeAmount = (plan: Plan) => {
        const input = window.prompt(
            'New amount (per period):',
            String(plan.amount / 100),
        );
        const value = input ? parseFloat(input) : NaN;

        if (!Number.isNaN(value) && value >= 1) {
            act(plan, 'set_amount', value);
        }
    };

    const cards = [
        {
            label: 'Monthly recurring revenue',
            value: money(stats.mrr),
            icon: TrendingUp,
        },
        { label: 'Active', value: stats.active, icon: Repeat },
        { label: 'Paused', value: stats.paused, icon: Pause },
        { label: 'Needs attention', value: stats.failing, icon: AlertTriangle },
    ];

    return (
        <>
            <Head title="Recurring" />

            <div className="flex flex-col gap-8">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Recurring donations
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Monthly, weekly, and yearly gifts that renew
                        automatically.
                    </p>
                </div>

                <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    {cards.map((c) => (
                        <div
                            key={c.label}
                            className="rounded-2xl border border-border bg-card p-5 shadow-sm"
                        >
                            <div className="flex items-center gap-3">
                                <div className="flex size-9 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                    <c.icon className="size-4" />
                                </div>
                                <span className="text-sm text-muted-foreground">
                                    {c.label}
                                </span>
                            </div>
                            <div className="mt-3 text-3xl font-semibold tracking-tight">
                                {c.value}
                            </div>
                        </div>
                    ))}
                </div>

                {plans.length === 0 ? (
                    <div className="flex flex-col items-center justify-center gap-4 rounded-2xl border border-dashed border-border py-20 text-center">
                        <div className="flex size-12 items-center justify-center rounded-full bg-muted">
                            <Repeat className="size-6 text-muted-foreground" />
                        </div>
                        <div>
                            <h2 className="font-medium">
                                No recurring donations yet
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                They appear here once a donor sets up a monthly
                                gift.
                            </p>
                        </div>
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-2xl border border-border bg-card">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Donor
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Campaign
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Amount
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Status
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Next charge
                                    </th>
                                    <th className="px-4 py-3" />
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {plans.map((plan) => (
                                    <tr
                                        key={plan.id}
                                        className="hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            {plan.donor ?? (
                                                <span className="text-muted-foreground italic">
                                                    Anonymous
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            {plan.campaign ?? '—'}
                                        </td>
                                        <td className="px-4 py-3 font-medium tabular-nums">
                                            {money(plan.amount, plan.currency)}
                                            <span className="text-xs text-muted-foreground">
                                                {' '}
                                                / {plan.frequency}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge
                                                className={`border-transparent capitalize ${
                                                    statusStyles[plan.status] ??
                                                    statusStyles.cancelled
                                                }`}
                                            >
                                                {plan.status}
                                            </Badge>
                                            {plan.failed_attempts > 0 &&
                                                plan.status === 'active' && (
                                                    <span className="ml-2 text-xs text-red-600 dark:text-red-400">
                                                        {plan.failed_attempts}{' '}
                                                        failed
                                                    </span>
                                                )}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {plan.next_charge_at
                                                ? new Date(
                                                      plan.next_charge_at,
                                                  ).toLocaleDateString()
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            {canManage &&
                                                plan.status !== 'cancelled' && (
                                                    <div className="flex items-center justify-end gap-1">
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            title="Change amount"
                                                            onClick={() =>
                                                                changeAmount(
                                                                    plan,
                                                                )
                                                            }
                                                        >
                                                            <Pencil className="size-4" />
                                                        </Button>
                                                        {plan.status ===
                                                        'active' ? (
                                                            <Button
                                                                variant="ghost"
                                                                size="icon"
                                                                title="Pause"
                                                                onClick={() =>
                                                                    act(
                                                                        plan,
                                                                        'pause',
                                                                    )
                                                                }
                                                            >
                                                                <Pause className="size-4" />
                                                            </Button>
                                                        ) : (
                                                            <Button
                                                                variant="ghost"
                                                                size="icon"
                                                                title="Resume"
                                                                onClick={() =>
                                                                    act(
                                                                        plan,
                                                                        'resume',
                                                                    )
                                                                }
                                                            >
                                                                <Play className="size-4" />
                                                            </Button>
                                                        )}
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            title="Cancel"
                                                            onClick={() =>
                                                                confirm(
                                                                    'Cancel this recurring gift?',
                                                                ) &&
                                                                act(
                                                                    plan,
                                                                    'cancel',
                                                                )
                                                            }
                                                        >
                                                            <Ban className="size-4 text-destructive" />
                                                        </Button>
                                                    </div>
                                                )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}
