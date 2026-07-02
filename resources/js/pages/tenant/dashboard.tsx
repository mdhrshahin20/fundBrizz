import { Head } from '@inertiajs/react';
import { HeartHandshake, Megaphone, Target, Users } from 'lucide-react';
import { Badge } from '@/components/ui/badge';

type Campaign = {
    id: number;
    title: string;
    status: string;
    goal_amount: number;
    raised: number;
};

type Props = {
    workspace: {
        id: string;
        name: string;
        hostname: string;
        trial_ends_at: string | null;
    };
    stats: {
        campaigns: number;
        active_campaigns: number;
        donors: number;
        total_raised: number;
        donations: number;
    };
    recentCampaigns: Campaign[];
};

/** Format an amount in minor units (cents) as USD. */
function money(cents: number): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    }).format(cents / 100);
}

export default function TenantDashboard({
    workspace,
    stats,
    recentCampaigns,
}: Props) {
    const trialEnds = workspace.trial_ends_at
        ? new Date(workspace.trial_ends_at).toLocaleDateString()
        : null;

    const cards = [
        { label: 'Total raised', value: money(stats.total_raised), icon: Target },
        { label: 'Donations', value: stats.donations, icon: HeartHandshake },
        { label: 'Active campaigns', value: stats.active_campaigns, icon: Megaphone },
        { label: 'Donors', value: stats.donors, icon: Users },
    ];

    return (
        <>
            <Head title="Dashboard" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold">
                        Welcome to {workspace.name}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Your fundraising workspace at {workspace.hostname}
                    </p>
                </div>

                {trialEnds && (
                    <div className="rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-700 dark:text-amber-400">
                        You're on a free trial until <strong>{trialEnds}</strong>.
                    </div>
                )}

                <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    {cards.map((card) => (
                        <div
                            key={card.label}
                            className="rounded-2xl border border-border bg-card p-5 shadow-sm"
                        >
                            <div className="flex items-center gap-3">
                                <div className="flex size-9 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                    <card.icon className="size-4" />
                                </div>
                                <span className="text-sm text-muted-foreground">
                                    {card.label}
                                </span>
                            </div>
                            <div className="mt-3 text-3xl font-semibold tracking-tight">
                                {card.value}
                            </div>
                        </div>
                    ))}
                </div>

                <div>
                    <h2 className="mb-3 font-medium">Recent campaigns</h2>
                    <div className="overflow-hidden rounded-xl border border-border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Campaign
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Status
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Progress
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {recentCampaigns.map((campaign) => {
                                    const pct =
                                        campaign.goal_amount > 0
                                            ? Math.min(
                                                  100,
                                                  Math.round(
                                                      (campaign.raised /
                                                          campaign.goal_amount) *
                                                          100,
                                                  ),
                                              )
                                            : 0;

                                    return (
                                        <tr key={campaign.id}>
                                            <td className="px-4 py-3 font-medium">
                                                {campaign.title}
                                            </td>
                                            <td className="px-4 py-3">
                                                <Badge
                                                    variant={
                                                        campaign.status ===
                                                        'active'
                                                            ? 'default'
                                                            : 'secondary'
                                                    }
                                                >
                                                    {campaign.status}
                                                </Badge>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex items-center gap-2">
                                                    <div className="h-2 w-32 overflow-hidden rounded-full bg-muted">
                                                        <div
                                                            className="h-full rounded-full bg-emerald-500"
                                                            style={{
                                                                width: `${pct}%`,
                                                            }}
                                                        />
                                                    </div>
                                                    <span className="text-xs text-muted-foreground">
                                                        {money(campaign.raised)}{' '}
                                                        / {money(campaign.goal_amount)}
                                                    </span>
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })}
                                {recentCampaigns.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={3}
                                            className="px-4 py-8 text-center text-muted-foreground"
                                        >
                                            No campaigns yet.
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

