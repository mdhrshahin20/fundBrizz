import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Mail, Pencil, Phone, Trash2 } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { destroy, edit, index } from '@/routes/tenant/donors';

type Donation = {
    id: number;
    amount: number;
    currency: string;
    status: string;
    frequency: string;
    campaign: string | null;
    donated_at: string | null;
};

type Donor = {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    notes: string | null;
    lifetime_value: number;
    donations_count: number;
};

type Props = {
    donor: Donor;
    donations: Donation[];
    can: { update: boolean; delete: boolean };
};

function money(cents: number, currency = 'USD'): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
        maximumFractionDigits: 0,
    }).format(cents / 100);
}

const statusStyles: Record<string, string> = {
    completed: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
    pending: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
    failed: 'bg-red-500/15 text-red-600 dark:text-red-400',
    refunded: 'bg-muted text-muted-foreground',
};

export default function DonorShow({ donor, donations, can }: Props) {
    const remove = () => {
        if (confirm(`Delete ${donor.name}?`)) {
            router.delete(destroy(donor.id).url);
        }
    };

    return (
        <>
            <Head title={donor.name} />

            <div className="mx-auto flex max-w-3xl flex-col gap-6">
                <Link
                    href={index()}
                    className="flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    Back to donors
                </Link>

                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {donor.name}
                        </h1>
                        <div className="mt-2 flex flex-wrap gap-4 text-sm text-muted-foreground">
                            {donor.email && (
                                <span className="flex items-center gap-1.5">
                                    <Mail className="size-4" />
                                    {donor.email}
                                </span>
                            )}
                            {donor.phone && (
                                <span className="flex items-center gap-1.5">
                                    <Phone className="size-4" />
                                    {donor.phone}
                                </span>
                            )}
                        </div>
                    </div>
                    <div className="flex items-center gap-2">
                        {can.update && (
                            <Link href={edit(donor.id)}>
                                <Button variant="outline" size="sm">
                                    <Pencil className="size-3.5" />
                                    Edit
                                </Button>
                            </Link>
                        )}
                        {can.delete && (
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={remove}
                                title="Delete donor"
                            >
                                <Trash2 className="size-4 text-destructive" />
                            </Button>
                        )}
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                    <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                        <div className="text-sm text-muted-foreground">
                            Lifetime value
                        </div>
                        <div className="mt-1 text-3xl font-semibold tracking-tight">
                            {money(donor.lifetime_value)}
                        </div>
                    </div>
                    <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                        <div className="text-sm text-muted-foreground">
                            Completed gifts
                        </div>
                        <div className="mt-1 text-3xl font-semibold tracking-tight">
                            {donor.donations_count}
                        </div>
                    </div>
                </div>

                {donor.notes && (
                    <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                        <h2 className="mb-1 text-sm font-medium">Notes</h2>
                        <p className="whitespace-pre-line text-sm text-muted-foreground">
                            {donor.notes}
                        </p>
                    </div>
                )}

                <div>
                    <h2 className="mb-3 font-medium">Donation history</h2>
                    <div className="overflow-hidden rounded-2xl border border-border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Date
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Campaign
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Status
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        Amount
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {donations.map((d) => (
                                    <tr key={d.id}>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {d.donated_at
                                                ? new Date(
                                                      d.donated_at,
                                                  ).toLocaleDateString()
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            {d.campaign ?? '—'}
                                            {d.frequency !== 'one_time' && (
                                                <span className="ml-2 text-xs text-muted-foreground">
                                                    ({d.frequency})
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge
                                                className={`border-transparent capitalize ${
                                                    statusStyles[d.status] ??
                                                    statusStyles.refunded
                                                }`}
                                            >
                                                {d.status}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3 text-right font-medium tabular-nums">
                                            {money(d.amount, d.currency)}
                                        </td>
                                    </tr>
                                ))}
                                {donations.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={4}
                                            className="px-4 py-8 text-center text-muted-foreground"
                                        >
                                            No donations recorded yet.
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

