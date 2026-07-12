import { Head } from '@inertiajs/react';
import { ExternalLink, HeartHandshake, Trophy, Users } from 'lucide-react';

type P2PPage = {
    id: number;
    title: string;
    fundraiser_name: string;
    campaign: string;
    slug: string;
    raised: number;
    supporters: number;
    status: string;
    created_at: string | null;
};

type Props = {
    pages: P2PPage[];
    stats: { pages: number; raised: number; active: number; currency: string };
};

function money(cents: number, currency: string): string {
    return new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency,
        maximumFractionDigits: 0,
    }).format(cents / 100);
}

const statusStyles: Record<string, string> = {
    active: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
    closed: 'bg-muted text-muted-foreground',
};

export default function TenantP2P({ pages, stats }: Props) {
    return (
        <>
            <Head title="Fundraisers" />

            <div className="mx-auto flex max-w-5xl flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Fundraisers
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Peer-to-peer pages your supporters created to raise
                        money for your campaigns.
                    </p>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard
                        icon={<HeartHandshake className="size-4.5" />}
                        value={money(stats.raised, stats.currency)}
                        label="Raised by fundraisers"
                    />
                    <StatCard
                        icon={<Trophy className="size-4.5" />}
                        value={String(stats.pages)}
                        label="Fundraiser pages"
                    />
                    <StatCard
                        icon={<Users className="size-4.5" />}
                        value={String(stats.active)}
                        label="Active pages"
                    />
                </div>

                {pages.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-border py-16 text-center text-muted-foreground">
                        No fundraiser pages yet — supporters can start one from
                        any live campaign page.
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs tracking-wide text-muted-foreground uppercase">
                                        <th className="px-4 py-3 font-medium">
                                            Fundraiser
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Campaign
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Raised
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Supporters
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Status
                                        </th>
                                        <th className="px-4 py-3" />
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {pages.map((p) => (
                                        <tr
                                            key={p.id}
                                            className="hover:bg-muted/40"
                                        >
                                            <td className="px-4 py-3">
                                                <div className="font-medium">
                                                    {p.fundraiser_name}
                                                </div>
                                                <div className="truncate text-xs text-muted-foreground">
                                                    {p.title}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {p.campaign}
                                            </td>
                                            <td className="px-4 py-3 text-right font-semibold tabular-nums">
                                                {money(
                                                    p.raised,
                                                    stats.currency,
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {p.supporters}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={`inline-block rounded-full px-2 py-0.5 text-xs font-medium capitalize ${statusStyles[p.status] ?? 'bg-muted text-muted-foreground'}`}
                                                >
                                                    {p.status}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <a
                                                    href={`/p/${p.slug}`}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex items-center gap-1 text-muted-foreground hover:text-foreground"
                                                >
                                                    View
                                                    <ExternalLink className="size-3.5" />
                                                </a>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

function StatCard({
    icon,
    value,
    label,
}: {
    icon: React.ReactNode;
    value: string;
    label: string;
}) {
    return (
        <div className="flex items-center gap-3 rounded-2xl border border-border bg-card p-5 shadow-sm">
            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                {icon}
            </span>
            <div>
                <div className="text-xl font-bold tracking-tight tabular-nums">
                    {value}
                </div>
                <div className="text-xs text-muted-foreground">{label}</div>
            </div>
        </div>
    );
}
