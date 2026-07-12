import { Head, Link, router } from '@inertiajs/react';
import { Mail, Plus, Workflow, Zap } from 'lucide-react';
import { show, store } from '@/routes/tenant/automations';

type Automation = {
    id: number;
    name: string;
    trigger: string;
    trigger_label: string;
    enabled: boolean;
    steps_count: number;
    enrolled_count: number;
};

type Recipe = {
    key: string;
    name: string;
    description: string;
    trigger_label: string;
    steps_count: number;
};

type Props = {
    automations: Automation[];
    recipes: Recipe[];
    stats: { total: number; active: number; sent: number };
};

export default function AutomationsIndex({
    automations,
    recipes,
    stats,
}: Props) {
    const add = (recipe: string) => {
        router.post(store().url, { recipe });
    };

    return (
        <>
            <Head title="Automations" />

            <div className="mx-auto flex max-w-5xl flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Automations
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Set it once — the right email reaches the right donor at
                        the right moment.
                    </p>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard
                        icon={<Workflow className="size-4.5" />}
                        value={String(stats.total)}
                        label="Automations"
                    />
                    <StatCard
                        icon={<Zap className="size-4.5" />}
                        value={String(stats.active)}
                        label="Active"
                    />
                    <StatCard
                        icon={<Mail className="size-4.5" />}
                        value={stats.sent.toLocaleString()}
                        label="Emails sent"
                    />
                </div>

                {/* Active automations */}
                {automations.length > 0 && (
                    <div className="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs tracking-wide text-muted-foreground uppercase">
                                        <th className="px-4 py-3 font-medium">
                                            Automation
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Trigger
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Enrolled
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Status
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {automations.map((a) => (
                                        <tr
                                            key={a.id}
                                            className="hover:bg-muted/40"
                                        >
                                            <td className="px-4 py-3">
                                                <Link
                                                    href={show(a.id)}
                                                    className="font-medium hover:underline"
                                                >
                                                    {a.name}
                                                </Link>
                                                <div className="text-xs text-muted-foreground">
                                                    {a.steps_count} step
                                                    {a.steps_count === 1
                                                        ? ''
                                                        : 's'}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {a.trigger_label}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {a.enrolled_count}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={`inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium ${a.enabled ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-muted text-muted-foreground'}`}
                                                >
                                                    <span
                                                        className={`size-1.5 rounded-full ${a.enabled ? 'bg-emerald-500' : 'bg-muted-foreground/50'}`}
                                                    />
                                                    {a.enabled
                                                        ? 'Active'
                                                        : 'Off'}
                                                </span>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                {/* Recipe gallery */}
                <div>
                    <h2 className="mb-3 text-sm font-medium text-muted-foreground">
                        {automations.length > 0
                            ? 'Add another automation'
                            : 'Start from a recipe'}
                    </h2>
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {recipes.map((r) => (
                            <div
                                key={r.key}
                                className="flex flex-col rounded-2xl border border-border bg-card p-5 shadow-sm"
                            >
                                <div className="flex items-center gap-2">
                                    <span className="flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                        <Zap className="size-4.5" />
                                    </span>
                                    <span className="text-[11px] font-medium tracking-wide text-muted-foreground uppercase">
                                        {r.trigger_label}
                                    </span>
                                </div>
                                <h3 className="mt-3 font-semibold">{r.name}</h3>
                                <p className="mt-1 flex-1 text-sm text-muted-foreground">
                                    {r.description}
                                </p>
                                <button
                                    type="button"
                                    onClick={() => add(r.key)}
                                    className="mt-4 inline-flex h-9 items-center justify-center gap-1.5 self-start rounded-full border border-input px-4 text-sm font-medium hover:bg-muted"
                                >
                                    <Plus className="size-4" />
                                    Add ({r.steps_count} step
                                    {r.steps_count === 1 ? '' : 's'})
                                </button>
                            </div>
                        ))}
                    </div>
                </div>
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
