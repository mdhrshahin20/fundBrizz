import { Head, Link, router } from '@inertiajs/react';
import { Check, HeartHandshake, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
    AdvancedToggle,
    FilterField,
    PillGroup,
    SearchField,
    SelectField,
    
    useListFilters
} from '@/components/list-filters';
import type {SelectOption} from '@/components/list-filters';
import { Pagination  } from '@/components/pagination';
import type {Paginated} from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    confirm as confirmRoute,
    create,
    destroy,
    index as donationsIndex,
} from '@/routes/tenant/donations';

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

type Filters = {
    search: string;
    status: string;
    frequency: string;
    method: string;
    campaign: string;
    from: string;
    to: string;
    min: string;
    max: string;
    sort: string;
};

type Props = {
    donations: Paginated<Donation>;
    filters: Filters;
    totals: { raised: number; count: number; average: number };
    campaignOptions: SelectOption[];
    methodOptions: SelectOption[];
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

const STATUS_OPTIONS: SelectOption[] = [
    { value: 'completed', label: 'Completed' },
    { value: 'pending', label: 'Pending' },
    { value: 'failed', label: 'Failed' },
    { value: 'refunded', label: 'Refunded' },
];

const FREQUENCY_OPTIONS: SelectOption[] = [
    { value: 'one_time', label: 'One-time' },
    { value: 'weekly', label: 'Weekly' },
    { value: 'monthly', label: 'Monthly' },
    { value: 'yearly', label: 'Yearly' },
];

const SORT_OPTIONS: SelectOption[] = [
    { value: 'recent', label: 'Newest first' },
    { value: 'oldest', label: 'Oldest first' },
    { value: 'amount_high', label: 'Amount: high to low' },
    { value: 'amount_low', label: 'Amount: low to high' },
];

function Stat({ label, value }: { label: string; value: string }) {
    return (
        <div className="rounded-2xl border border-border bg-card p-5">
            <p className="text-xs font-medium text-muted-foreground">{label}</p>
            <p className="mt-1 text-2xl font-semibold tracking-tight tabular-nums">
                {value}
            </p>
        </div>
    );
}

export default function DonationsIndex({
    donations,
    filters,
    totals,
    campaignOptions,
    methodOptions,
    can,
}: Props) {
    const { values, set, reset, activeCount } = useListFilters(
        donationsIndex().url,
        filters,
        { sort: 'recent' },
    );
    const advancedCount = [
        'campaign',
        'frequency',
        'method',
        'from',
        'to',
        'min',
        'max',
    ].filter((k) => (values[k] ?? '') !== '').length;
    const [showAdvanced, setShowAdvanced] = useState(advancedCount > 0);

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

            <div className="flex flex-col gap-6">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Donations
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Track every gift and reconcile offline pledges.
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

                <div className="grid gap-4 sm:grid-cols-3">
                    <Stat label="Raised (filtered)" value={money(totals.raised)} />
                    <Stat
                        label="Completed gifts"
                        value={totals.count.toLocaleString()}
                    />
                    <Stat label="Average gift" value={money(totals.average)} />
                </div>

                {/* Filter toolbar */}
                <div className="flex flex-col gap-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <SearchField
                            value={values.search ?? ''}
                            onChange={(v) => set('search', v, { debounce: true })}
                            placeholder="Search donor, campaign or note…"
                        />
                        <SelectField
                            value={values.sort ?? 'recent'}
                            onChange={(v) => set('sort', v)}
                            options={SORT_OPTIONS}
                        />
                        <AdvancedToggle
                            open={showAdvanced}
                            onToggle={() => setShowAdvanced((o) => !o)}
                            activeCount={advancedCount}
                        />
                        {activeCount > 0 && (
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={reset}
                            >
                                Clear all
                            </Button>
                        )}
                    </div>

                    <PillGroup
                        value={values.status ?? ''}
                        onChange={(v) => set('status', v)}
                        options={STATUS_OPTIONS}
                    />

                    {showAdvanced && (
                        <div className="grid gap-4 rounded-2xl border border-border bg-muted/30 p-4 sm:grid-cols-2 lg:grid-cols-3">
                            <FilterField label="Campaign">
                                <SelectField
                                    value={values.campaign ?? ''}
                                    onChange={(v) => set('campaign', v)}
                                    options={campaignOptions}
                                    placeholder="All campaigns"
                                    className="w-full"
                                />
                            </FilterField>
                            <FilterField label="Frequency">
                                <SelectField
                                    value={values.frequency ?? ''}
                                    onChange={(v) => set('frequency', v)}
                                    options={FREQUENCY_OPTIONS}
                                    placeholder="Any frequency"
                                    className="w-full"
                                />
                            </FilterField>
                            <FilterField label="Payment method">
                                <SelectField
                                    value={values.method ?? ''}
                                    onChange={(v) => set('method', v)}
                                    options={methodOptions}
                                    placeholder="Any method"
                                    className="w-full capitalize"
                                />
                            </FilterField>
                            <FilterField label="From date">
                                <Input
                                    type="date"
                                    value={values.from ?? ''}
                                    onChange={(e) => set('from', e.target.value)}
                                />
                            </FilterField>
                            <FilterField label="To date">
                                <Input
                                    type="date"
                                    value={values.to ?? ''}
                                    onChange={(e) => set('to', e.target.value)}
                                />
                            </FilterField>
                            <div className="grid grid-cols-2 gap-2">
                                <FilterField label="Min amount">
                                    <Input
                                        type="number"
                                        min="0"
                                        inputMode="decimal"
                                        placeholder="0"
                                        value={values.min ?? ''}
                                        onChange={(e) =>
                                            set('min', e.target.value, {
                                                debounce: true,
                                            })
                                        }
                                    />
                                </FilterField>
                                <FilterField label="Max amount">
                                    <Input
                                        type="number"
                                        min="0"
                                        inputMode="decimal"
                                        placeholder="Any"
                                        value={values.max ?? ''}
                                        onChange={(e) =>
                                            set('max', e.target.value, {
                                                debounce: true,
                                            })
                                        }
                                    />
                                </FilterField>
                            </div>
                        </div>
                    )}
                </div>

                {donations.total === 0 ? (
                    <div className="flex flex-col items-center justify-center gap-4 rounded-2xl border border-dashed border-border py-20 text-center">
                        <div className="flex size-12 items-center justify-center rounded-full bg-muted">
                            <HeartHandshake className="size-6 text-muted-foreground" />
                        </div>
                        <div>
                            <h2 className="font-medium">
                                {activeCount > 0
                                    ? 'No donations match your filters'
                                    : 'No donations yet'}
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {activeCount > 0
                                    ? 'Try widening your search or clearing filters.'
                                    : 'Record an offline gift or share a campaign to start collecting.'}
                            </p>
                        </div>
                        {activeCount > 0 ? (
                            <Button variant="outline" onClick={reset}>
                                Clear filters
                            </Button>
                        ) : (
                            can.create && (
                                <Link href={create()}>
                                    <Button variant="outline">
                                        <Plus className="size-4" />
                                        Record donation
                                    </Button>
                                </Link>
                            )
                        )}
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border border-border">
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
                                        <td className="px-4 py-3 whitespace-nowrap text-muted-foreground">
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
