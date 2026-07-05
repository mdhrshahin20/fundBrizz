import { Head, Link, router } from '@inertiajs/react';
import { Check, HeartHandshake, Plus, Trash2 } from 'lucide-react';
import { Pagination, type Paginated } from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { confirm as confirmRoute, create, destroy } from '@/routes/tenant/donations';

type Donation = {
    id: number;
    amount: number;
    currency: string;
    status: string;
    frequency: string;
    payment_method: string | null;
    campaign: string | null;
    donor: string | null;
    donated_at: string | null;
};

type Props = {
    donations: Paginated<Donation>;
    totals: { raised: number; count: number };
    can: { create: boolean; delete: boolean };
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

export default function DonationsIndex({ donations, totals, can }: Props) {
    const remove = (donation: Donation) => {
        if (confirm('Delete this donation? This cannot be undone.')) {
            router.delete(destroy(donation.id).url, { preserveScroll: true });
        }
    };

    const markPaid = (donation: Donation) => {
        router.patch(
            confirmRoute(donation.id).url,
            {},
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Donations" />

            <div className="flex flex-col gap-8">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Donations
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {money(totals.raised)} raised across {totals.count}{' '}
                            {totals.count === 1 ? 'gift' : 'gifts'}.
                        </p>
                    </div>
                    {can.create && (
                        <Link href={create()}>
                            <Button>
                                <Plus className="size-4" />
                                Record donation
                            </Button>
                        </Link>
                    )}
                </div>

                {donations.total === 0 ? (
                    <div className="flex flex-col items-center justify-center gap-4 rounded-2xl border border-dashed border-border py-20 text-center">
                        <div className="flex size-12 items-center justify-center rounded-full bg-muted">
                            <HeartHandshake className="size-6 text-muted-foreground" />
                        </div>
                        <div>
                            <h2 className="font-medium">No donations yet</h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Record an offline gift or share a campaign to
                                start collecting.
                            </p>
                        </div>
                        {can.create && (
                            <Link href={create()}>
                                <Button variant="outline">
                                    <Plus className="size-4" />
                                    Record donation
                                </Button>
                            </Link>
                        )}
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-2xl border border-border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">Date</th>
                                    <th className="px-4 py-3 font-medium">Donor</th>
                                    <th className="px-4 py-3 font-medium">
                                        Campaign
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Method
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Status
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        Amount
                                    </th>
                                    <th className="px-4 py-3" />
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {donations.data.map((d) => (
                                    <tr key={d.id} className="hover:bg-muted/30">
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {d.donated_at
                                                ? new Date(
                                                      d.donated_at,
                                                  ).toLocaleDateString()
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            {d.donor ?? (
                                                <span className="text-muted-foreground italic">
                                                    Anonymous
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            {d.campaign ?? '—'}
                                            {d.frequency !== 'one_time' && (
                                                <span className="ml-2 text-xs text-muted-foreground">
                                                    ({d.frequency})
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 capitalize text-muted-foreground">
                                            {d.payment_method ?? '—'}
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
                                        <td className="px-4 py-3">
                                            <div className="flex items-center justify-end gap-1">
                                                {can.create &&
                                                    d.status === 'pending' && (
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() =>
                                                                markPaid(d)
                                                            }
                                                        >
                                                            <Check className="size-3.5" />
                                                            Mark paid
                                                        </Button>
                                                    )}
                                                {can.delete && (
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        title="Delete donation"
                                                        onClick={() => remove(d)}
                                                    >
                                                        <Trash2 className="size-4 text-destructive" />
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {donations.total > 0 && <Pagination page={donations} />}
            </div>
        </>
    );
}

