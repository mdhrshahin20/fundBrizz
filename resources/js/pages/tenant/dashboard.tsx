import { Head } from '@inertiajs/react';
import { CheckCircle2, FolderKanban, ListTodo, Users } from 'lucide-react';
import { Badge } from '@/components/ui/badge';

type Project = {
    id: number;
    name: string;
    status: string;
    total_tasks: number;
    completed_tasks: number;
};

type Props = {
    workspace: {
        id: string;
        name: string;
        hostname: string;
        trial_ends_at: string | null;
    };
    stats: {
        members: number;
        projects: number;
        open_tasks: number;
        completed_tasks: number;
    };
    recentProjects: Project[];
};

export default function TenantDashboard({
    workspace,
    stats,
    recentProjects,
}: Props) {
    const trialEnds = workspace.trial_ends_at
        ? new Date(workspace.trial_ends_at).toLocaleDateString()
        : null;

    const cards = [
        { label: 'Projects', value: stats.projects, icon: FolderKanban },
        { label: 'Open tasks', value: stats.open_tasks, icon: ListTodo },
        {
            label: 'Completed tasks',
            value: stats.completed_tasks,
            icon: CheckCircle2,
        },
        { label: 'Members', value: stats.members, icon: Users },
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
                        Your isolated workspace at {workspace.hostname}
                    </p>
                </div>

                {trialEnds && (
                    <div className="rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-700 dark:text-amber-400">
                        You're on a free trial until <strong>{trialEnds}</strong>.
                    </div>
                )}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {cards.map((card) => (
                        <div
                            key={card.label}
                            className="rounded-xl border border-border p-5"
                        >
                            <div className="flex items-center gap-2 text-muted-foreground">
                                <card.icon className="size-4" />
                                <span className="text-sm">{card.label}</span>
                            </div>
                            <div className="mt-2 text-3xl font-semibold">
                                {card.value}
                            </div>
                        </div>
                    ))}
                </div>

                <div>
                    <h2 className="mb-3 font-medium">Recent projects</h2>
                    <div className="overflow-hidden rounded-xl border border-border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Project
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
                                {recentProjects.map((project) => {
                                    const pct =
                                        project.total_tasks > 0
                                            ? Math.round(
                                                  (project.completed_tasks /
                                                      project.total_tasks) *
                                                      100,
                                              )
                                            : 0;

                                    return (
                                        <tr key={project.id}>
                                            <td className="px-4 py-3 font-medium">
                                                {project.name}
                                            </td>
                                            <td className="px-4 py-3">
                                                <Badge
                                                    variant={
                                                        project.status ===
                                                        'active'
                                                            ? 'default'
                                                            : 'secondary'
                                                    }
                                                >
                                                    {project.status}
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
                                                        {project.completed_tasks}/
                                                        {project.total_tasks}
                                                    </span>
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })}
                                {recentProjects.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={3}
                                            className="px-4 py-8 text-center text-muted-foreground"
                                        >
                                            No projects yet.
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

TenantDashboard.layout = {};
