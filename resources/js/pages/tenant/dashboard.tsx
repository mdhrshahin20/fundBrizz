import { Head } from '@inertiajs/react';
import { Users } from 'lucide-react';

type Props = {
    workspace: {
        id: string;
        name: string;
        hostname: string;
        trial_ends_at: string | null;
    };
    stats: {
        members: number;
    };
};

export default function TenantDashboard({ workspace, stats }: Props) {
    const trialEnds = workspace.trial_ends_at
        ? new Date(workspace.trial_ends_at).toLocaleDateString()
        : null;

    return (
        <>
            <Head title="Dashboard" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold">
                        Welcome to {workspace.name}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Your isolated workspace at {workspace.hostname}
                    </p>
                </div>

                {trialEnds && (
                    <div className="rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-700 dark:text-amber-400">
                        You're on a free trial until <strong>{trialEnds}</strong>.
                    </div>
                )}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div className="rounded-xl border border-border p-5">
                        <div className="flex items-center gap-2 text-muted-foreground">
                            <Users className="size-4" />
                            <span className="text-sm">Members</span>
                        </div>
                        <div className="mt-2 text-3xl font-semibold">
                            {stats.members}
                        </div>
                    </div>
                </div>

                <div className="rounded-xl border border-dashed border-border p-8 text-center text-sm text-muted-foreground">
                    This is your tenant dashboard. Roles &amp; permissions, team
                    members, and billing are added in the next phases.
                </div>
            </div>
        </>
    );
}

TenantDashboard.layout = {};
