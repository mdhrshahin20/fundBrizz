import { Head } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import { Pagination  } from '@/components/pagination';
import type {Paginated} from '@/components/pagination';

type Invoice = {
    id: number;
    number: string;
    tenant: string | null;
    plan: string | null;
    total: number;
    currency: string;
    status: string;
    paid_at: string | null;
    created_at: string | null;
};

type Props = {
    summary: {
        revenue_month: number;
        revenue_year: number;
        revenue_total: number;
        outstanding: number;
    };
    invoices: Paginated<Invoice>;
};

function money(cents: number, currency = 'usd'): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency.toUpperCase(),
        maximumFractionDigits: 0,
    }).format(cents / 100);
}

const statusStyles: Record<string, string> = {
    paid: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
    pending: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
    failed: 'bg-red-500/15 text-red-600 dark:text-red-400',
    refunded: 'bg-muted text-muted-foreground',
    void: 'bg-muted text-muted-foreground',
};

export default function AdminInvoices({ summary, invoices }: Props) {
    const cards = [
        { label: 'Revenue this month', value: money(summary.revenue_month) },
        { label: 'Revenue this year', value: money(summary.revenue_year) },
        { label: 'Revenue all time', value: money(summary.revenue_total) },
        { label: 'Outstanding', value: money(summary.outstanding) },
    ];

    return (
        <>
            <Head title="Invoices" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Invoices
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Recognized revenue from paid platform invoices.
                    </p>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {cards.map((c) => (
                        <div
                            key={c.label}
                            className="rounded-2xl border border-border bg-card p-5 shadow-sm"
                        >
                            <div className="text-sm text-muted-foreground">
                                {c.label}
                            </div>
                            <div className="mt-2 text-2xl font-semibold tabular-nums">
                                {c.value}
                            </div>
                        </div>
                    ))}
                </div>

                {invoices.total === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-border py-16 text-center">
                        <FileText className="size-6 text-muted-foreground" />
                        <p className="text-sm text-muted-foreground">
                            No invoices yet. They’re created automatically when
                            Stripe charges a subscription.
                        </p>
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-2xl border border-border bg-card">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Invoice
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Workspace
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Plan
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Status
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Date
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        Total
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {invoices.data.map((i) => (
                                    <tr
                                        key={i.id}
                                        className="hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3 font-mono font-medium">
                                            {i.number}
                                        </td>
                                        <td className="px-4 py-3">
                                            {i.tenant}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground capitalize">
                                            {i.plan ?? '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={`rounded-full px-2.5 py-0.5 text-xs font-medium capitalize ${statusStyles[i.status] ?? statusStyles.void}`}
                                            >
                                                {i.status}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {i.paid_at ?? i.created_at ?? '—'}
                                        </td>
                                        <td className="px-4 py-3 text-right font-medium tabular-nums">
                                            {money(i.total, i.currency)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {invoices.total > 0 && <Pagination page={invoices} />}
            </div>
        </>
    );
}
