import { Head, Link } from '@inertiajs/react';
import { Ban, CreditCard, DollarSign, Clock } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { show as tenantShow } from '@/routes/admin/tenants';

type Subscription = {
    id: number;
    tenant_id: string;
    tenant_name: string;
    plan: string | null;
    status: string | null;
    price: number | null;
    currency: string;
    interval: string | null;
    on_grace_period: boolean;
    canceled: boolean;
    ends_at: string | null;
    created_at: string | null;
};

type Props = {
    metrics: {
        mrr: number;
        active: number;
        trials: number;
        canceled: number;
    };
    revenueByPlan: Array<{ name: string; count: number; mrr: number }>;
    subscriptions: Subscription[];
};

const money = (cents: number, currency = 'usd') =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency.toUpperCase(),
    }).format(cents / 100);

export default function AdminBilling({
    metrics,
    revenueByPlan,
    subscriptions,
}: Props) {
    const cards = [
        { label: 'MRR', value: money(metrics.mrr), icon: DollarSign },
        {
            label: 'Active subscriptions',
            value: metrics.active,
            icon: CreditCard,
        },
        { label: 'On trial', value: metrics.trials, icon: Clock },
        { label: 'Canceled', value: metrics.canceled, icon: Ban },
    ];

    const statusBadge = (sub: Subscription) => {
        if (sub.canceled) {
return <Badge variant="outline">Canceled</Badge>;
}

        if (sub.on_grace_period) {
return <Badge variant="secondary">Grace period</Badge>;
}

        if (sub.status === 'active') {
return <Badge>Active</Badge>;
}

        if (sub.status === 'trialing') {
return <Badge variant="secondary">Trialing</Badge>;
}

        return <Badge variant="outline">{sub.status ?? '—'}</Badge>;
    };

    return (
        <>
            <Head title="Billing" />

            <div className="flex flex-col gap-8">
                <h1 className="text-2xl font-semibold">Billing overview</h1>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {cards.map((card) => (
                        <div
                            key={card.label}
                            className="rounded-xl border border-border p-5"
                        >
                            <div className="flex items-center gap-2 text-muted-foreground">
                                <card.icon className="size-4" />
                                <span className="text-sm">{card.label}</span>
                            </div>
                            <div className="mt-2 text-3xl font-semibold">
                                {card.value}
                            </div>
                        </div>
                    ))}
                </div>

                {revenueByPlan.length > 0 && (
                    <div>
                        <h2 className="mb-3 font-medium">Revenue by plan</h2>
                        <div className="grid gap-4 sm:grid-cols-3">
                            {revenueByPlan.map((row) => (
                                <div
                                    key={row.name}
                                    className="rounded-xl border border-border p-5"
                                >
                                    <div className="text-sm text-muted-foreground">
                                        {row.name}
                                    </div>
                                    <div className="mt-1 text-2xl font-semibold">
                                        {money(row.mrr)}
                                        <span className="text-sm font-normal text-muted-foreground">
                                            {' '}
                                            / mo
                                        </span>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {row.count} subscription
                                        {row.count === 1 ? '' : 's'}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                <div>
                    <h2 className="mb-3 font-medium">All subscriptions</h2>
                    <div className="overflow-hidden rounded-xl border border-border bg-card">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Workspace
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Plan
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Price
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Status
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Ends
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {subscriptions.map((sub) => (
                                    <tr key={sub.id}>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={tenantShow(sub.tenant_id)}
                                                className="font-medium hover:underline"
                                            >
                                                {sub.tenant_name}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3">
                                            {sub.plan ?? '—'}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {sub.price !== null
                                                ? `${money(sub.price, sub.currency)} / ${sub.interval}`
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            {statusBadge(sub)}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {sub.ends_at ?? '—'}
                                        </td>
                                    </tr>
                                ))}
                                {subscriptions.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-8 text-center text-muted-foreground"
                                        >
                                            No subscriptions yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </>
    );
}
