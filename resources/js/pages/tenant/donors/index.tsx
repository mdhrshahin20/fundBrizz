import { Head, Link, router } from '@inertiajs/react';
import { Plus, Trash2, Users } from 'lucide-react';
import { Pagination, type Paginated } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { create, destroy, show } from '@/routes/tenant/donors';

type Donor = {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    lifetime_value: number;
    donations_count: number;
    last_donated_at: string | null;
};

type Props = {
    donors: Paginated<Donor>;
    can: { create: boolean; update: boolean; delete: boolean };
};

function money(cents: number): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    }).format(cents / 100);
}

export default function DonorsIndex({ donors, can }: Props) {
    const remove = (donor: Donor) => {
        if (confirm(`Delete ${donor.name}? Their donations will be kept but unlinked.`)) {
            router.delete(destroy(donor.id).url, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Donors" />

            <div className="flex flex-col gap-8">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Donors
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Your supporter CRM — {donors.total}{' '}
                            {donors.total === 1 ? 'donor' : 'donors'}.
                        </p>
                    </div>
                    {can.create && (
                        <Link href={create()}>
                            <Button>
                                <Plus className="size-4" />
                                Add donor
                            </Button>
                        </Link>
                    )}
                </div>

                {donors.total === 0 ? (
                    <div className="flex flex-col items-center justify-center gap-4 rounded-2xl border border-dashed border-border py-20 text-center">
                        <div className="flex size-12 items-center justify-center rounded-full bg-muted">
                            <Users className="size-6 text-muted-foreground" />
                        </div>
                        <div>
                            <h2 className="font-medium">No donors yet</h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Donors are added automatically when gifts come
                                in, or add one manually.
                            </p>
                        </div>
                        {can.create && (
                            <Link href={create()}>
                                <Button variant="outline">
                                    <Plus className="size-4" />
                                    Add donor
                                </Button>
                            </Link>
                        )}
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-2xl border border-border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Donor
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        Lifetime value
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        Gifts
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Last gift
                                    </th>
                                    <th className="px-4 py-3" />
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {donors.data.map((donor) => (
                                    <tr
                                        key={donor.id}
                                        className="hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3">
                                            <Link
                                                href={show(donor.id)}
                                                className="font-medium hover:underline"
                                            >
                                                {donor.name}
                                            </Link>
                                            {donor.email && (
                                                <div className="text-xs text-muted-foreground">
                                                    {donor.email}
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-right font-medium tabular-nums">
                                            {money(donor.lifetime_value)}
                                        </td>
                                        <td className="px-4 py-3 text-right tabular-nums text-muted-foreground">
                                            {donor.donations_count}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {donor.last_donated_at
                                                ? new Date(
                                                      donor.last_donated_at,
                                                  ).toLocaleDateString()
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {can.delete && (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    title="Delete donor"
                                                    onClick={() => remove(donor)}
                                                >
                                                    <Trash2 className="size-4 text-destructive" />
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {donors.total > 0 && <Pagination page={donors} />}
            </div>
        </>
    );
}

