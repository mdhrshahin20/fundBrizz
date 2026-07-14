import { Head, router } from '@inertiajs/react';
import { Download, FileText, HandCoins, Receipt, Users } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { issue } from '@/routes/tenant/receipts';
import { exportMethod, index as reportsIndex } from '@/routes/tenant/reports';

type DonationRow = {
    id: number;
    donated_at: string | null;
    donor: string | null;
    campaign: string | null;
    amount: number;
    currency: string;
    has_receipt: boolean;
};

type Props = {
    filters: { from: string; to: string };
    summary: { raised: number; count: number; donors: number };
    donations: DonationRow[];
    receiptsEnabled: boolean;
};

function money(cents: number, currency = 'USD'): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
        maximumFractionDigits: 0,
    }).format(cents / 100);
}

export default function Reports({
    filters,
    summary,
    donations,
    receiptsEnabled,
}: Props) {
    const [from, setFrom] = useState(filters.from);
    const [to, setTo] = useState(filters.to);

    const apply = () => {
        router.get(reportsIndex().url, { from, to }, { preserveState: true });
    };

    const cards = [
        { label: 'Raised', value: money(summary.raised), icon: HandCoins },
        { label: 'Donations', value: summary.count, icon: FileText },
        { label: 'Donors', value: summary.donors, icon: Users },
    ];

    return (
        <>
            <Head title="Reports" />

            <div className="flex flex-col gap-8">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Reports
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Donation totals and tax receipts for a date range.
                        </p>
                    </div>
                    <a href={exportMethod({ query: { from, to } }).url}>
                        <Button variant="outline">
                            <Download className="size-4" />
                            Export CSV
                        </Button>
                    </a>
                </div>

                {/* Date range */}
                <div className="flex flex-wrap items-end gap-3 rounded-2xl border border-border bg-card p-4 shadow-sm">
                    <div className="grid gap-1.5">
                        <Label htmlFor="from">From</Label>
                        <Input
                            id="from"
                            type="date"
                            className="h-9"
                            value={from}
                            onChange={(e) => setFrom(e.target.value)}
                        />
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="to">To</Label>
                        <Input
                            id="to"
                            type="date"
                            className="h-9"
                            value={to}
                            onChange={(e) => setTo(e.target.value)}
                        />
                    </div>
                    <Button onClick={apply}>Apply</Button>
                </div>

                <div className="grid gap-5 sm:grid-cols-3">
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

                <div className="overflow-hidden rounded-2xl border border-border bg-card">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 font-medium">Date</th>
                                <th className="px-4 py-3 font-medium">Donor</th>
                                <th className="px-4 py-3 font-medium">
                                    Campaign
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Amount
                                </th>
                                <th className="px-4 py-3" />
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {donations.map((d) => (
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
                                    </td>
                                    <td className="px-4 py-3 text-right font-medium tabular-nums">
                                        {money(d.amount, d.currency)}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        {receiptsEnabled && (
                                            <a
                                                href={issue(d.id).url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground hover:text-foreground"
                                            >
                                                <Receipt className="size-3.5" />
                                                {d.has_receipt
                                                    ? 'Receipt'
                                                    : 'Issue receipt'}
                                            </a>
                                        )}
                                    </td>
                                </tr>
                            ))}
                            {donations.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-4 py-10 text-center text-muted-foreground"
                                    >
                                        No donations in this range.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}
