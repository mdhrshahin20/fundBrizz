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
    tags: string[];
    lifetime_value: number;
    donations_count: number;
    is_major: boolean;
    is_recurring: boolean;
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

/** Group donations into month buckets, preserving the incoming (latest-first) order. */
function groupByMonth(
    donations: Donation[],
): { month: string; items: Donation[] }[] {
    const groups: { month: string; items: Donation[] }[] = [];
    for (const d of donations) {
        const month = d.donated_at
            ? new Date(d.donated_at).toLocaleDateString('en-US', {
                  month: 'long',
                  year: 'numeric',
              })
            : 'Undated';
        const last = groups[groups.length - 1];
        if (last && last.month === month) {
            last.items.push(d);
        } else {
            groups.push({ month, items: [d] });
        }
    }
    return groups;
}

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
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {donor.name}
                            </h1>
                            {donor.is_major && (
                                <span className="rounded-full bg-amber-500/15 px-2.5 py-0.5 text-xs font-medium text-amber-600 dark:text-amber-400">
                                    Major donor
                                </span>
                            )}
                            {donor.is_recurring && (
                                <span className="rounded-full bg-blue-500/15 px-2.5 py-0.5 text-xs font-medium text-blue-600 dark:text-blue-400">
                                    Recurring
                                </span>
                            )}
                        </div>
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
                        {donor.tags.length > 0 && (
                            <div className="mt-3 flex flex-wrap gap-1.5">
                                {donor.tags.map((tag) => (
                                    <span
                                        key={tag}
                                        className="rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium"
                                    >
                                        {tag}
                                    </span>
                                ))}
                            </div>
                        )}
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
                    <h2 className="mb-3 font-medium">Activity</h2>
                    {donations.length === 0 ? (
                        <div className="rounded-2xl border border-border bg-card p-8 text-center text-sm text-muted-foreground">
                            No donations recorded yet.
                        </div>
                    ) : (
                        <div className="flex flex-col gap-6">
                            {groupByMonth(donations).map((group) => (
                                <div key={group.month}>
                                    <div className="mb-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                        {group.month}
                                    </div>
                                    <ul className="overflow-hidden rounded-2xl border border-border">
                                        {group.items.map((d) => (
                                            <li
                                                key={d.id}
                                                className="flex items-center gap-3 border-b border-border px-4 py-3 last:border-0"
                                            >
                                                <div className="flex-1">
                                                    <div className="font-medium">
                                                        {d.campaign ?? 'Donation'}
                                                        {d.frequency !==
                                                            'one_time' && (
                                                            <span className="ml-2 text-xs text-muted-foreground">
                                                                ({d.frequency})
                                                            </span>
                                                        )}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {d.donated_at
                                                            ? new Date(
                                                                  d.donated_at,
                                                              ).toLocaleDateString()
                                                            : '—'}
                                                    </div>
                                                </div>
                                                <Badge
                                                    className={`border-transparent capitalize ${
                                                        statusStyles[d.status] ??
                                                        statusStyles.refunded
                                                    }`}
                                                >
                                                    {d.status}
                                                </Badge>
                                                <span className="w-20 text-right font-medium tabular-nums">
                                                    {money(d.amount, d.currency)}
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}

