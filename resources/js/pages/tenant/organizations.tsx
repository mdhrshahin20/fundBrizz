import { Head } from '@inertiajs/react';
import {
    Building2,
    ExternalLink,
    HeartHandshake,
    Lock,
    Megaphone,
    Users,
} from 'lucide-react';

type Workspace = {
    id: string;
    name: string;
    url: string | null;
    donors: number;
    raised: number;
    campaigns: number;
};

type Totals = {
    workspaces: number;
    donors: number;
    raised: number;
    campaigns: number;
};

type Props = {
    planAllows: boolean;
    inGroup: boolean;
    accountName: string | null;
    currentTenantId: string;
    overview: { workspaces: Workspace[]; totals: Totals };
};

/** Defensive currency formatter — workspace currencies vary; default to USD. */
function money(cents: number): string {
    try {
        return new Intl.NumberFormat(undefined, {
            style: 'currency',
            currency: 'USD',
            maximumFractionDigits: 0,
        }).format(cents / 100);
    } catch {
        return `$${Math.round(cents / 100).toLocaleString()}`;
    }
}

export default function Organizations({
    planAllows,
    inGroup,
    accountName,
    currentTenantId,
    overview,
}: Props) {
    const { workspaces, totals } = overview;

    return (
        <>
            <Head title="Organizations" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <Building2 className="size-5 text-primary" />
                        Organizations
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {accountName
                            ? `A combined view across every workspace in ${accountName}.`
                            : 'A combined view across every workspace in your group.'}
                    </p>
                </div>

                {!inGroup ? (
                    <EmptyState
                        icon={<Building2 className="size-6" />}
                        text="This workspace isn't part of an organization group yet. Grouped workspaces roll up their donors, funds, and campaigns here."
                    />
                ) : !planAllows ? (
                    <EmptyState
                        icon={<Lock className="size-6" />}
                        text="The org-of-orgs console is available on higher plans. Upgrade to see combined donors, funds raised, and campaigns across your workspaces."
                    />
                ) : (
                    <>
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <StatCard
                                label="Workspaces"
                                value={String(totals.workspaces)}
                            />
                            <StatCard
                                label="Total raised"
                                value={money(totals.raised)}
                            />
                            <StatCard
                                label="Donors"
                                value={totals.donors.toLocaleString()}
                            />
                            <StatCard
                                label="Active campaigns"
                                value={String(totals.campaigns)}
                            />
                        </div>

                        <div className="overflow-hidden rounded-2xl border border-border bg-card">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-left text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            Workspace
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            <span className="inline-flex items-center gap-1">
                                                <Users className="size-3.5" />
                                                Donors
                                            </span>
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            <span className="inline-flex items-center gap-1">
                                                <HeartHandshake className="size-3.5" />
                                                Raised
                                            </span>
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            <span className="inline-flex items-center gap-1">
                                                <Megaphone className="size-3.5" />
                                                Campaigns
                                            </span>
                                        </th>
                                        <th className="px-4 py-3" />
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {workspaces.map((w) => (
                                        <tr
                                            key={w.id}
                                            className="hover:bg-muted/30"
                                        >
                                            <td className="px-4 py-3 font-medium">
                                                {w.name}
                                                {w.id === currentTenantId && (
                                                    <span className="ml-2 rounded-full bg-primary/10 px-1.5 py-0.5 text-[10px] font-medium text-primary">
                                                        This workspace
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {w.donors.toLocaleString()}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {money(w.raised)}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {w.campaigns}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {w.url &&
                                                    w.id !==
                                                        currentTenantId && (
                                                        <a
                                                            href={w.url}
                                                            className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                                                        >
                                                            Open
                                                            <ExternalLink className="size-3" />
                                                        </a>
                                                    )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </>
                )}
            </div>
        </>
    );
}

function StatCard({ label, value }: { label: string; value: string }) {
    return (
        <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
            <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {label}
            </p>
            <p className="mt-1 text-2xl font-semibold tabular-nums">{value}</p>
        </div>
    );
}

function EmptyState({ icon, text }: { icon: React.ReactNode; text: string }) {
    return (
        <div className="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-border py-16 text-center text-muted-foreground">
            {icon}
            <p className="max-w-md text-sm">{text}</p>
        </div>
    );
}
