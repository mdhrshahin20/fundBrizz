import { Head, Link } from '@inertiajs/react';
import { ArrowRight, CheckCircle2, Circle, PartyPopper } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';

type ChecklistItem = {
    key: string;
    label: string;
    description: string;
    done: boolean;
    href: string | null;
};

type Props = {
    workspace: { name: string; url: string | null };
    checklist: {
        items: ChecklistItem[];
        completed: number;
        total: number;
        percent: number;
        done: boolean;
    };
};

export default function GettingStarted({ workspace, checklist }: Props) {
    const { items, completed, total, percent, done } = checklist;

    return (
        <>
            <Head title="Getting started" />

            <div className="mx-auto flex max-w-2xl flex-col gap-6">
                {/* Reward */}
                {done ? (
                    <div className="flex flex-col items-center gap-2 rounded-2xl border border-emerald-500/30 bg-gradient-to-b from-emerald-500/10 to-transparent px-6 py-8 text-center">
                        <PartyPopper className="size-10 text-emerald-600 dark:text-emerald-400" />
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Congratulations!
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {workspace.name} is ready to receive donations.
                        </p>
                    </div>
                ) : (
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Let’s get {workspace.name} ready
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Finish these steps to start receiving donations.
                        </p>
                    </div>
                )}

                {/* Progress */}
                <div className="flex flex-col gap-3 rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <div className="flex items-center justify-between">
                        <span className="text-sm font-medium">
                            {done ? 'Workspace Ready' : 'Workspace setup'}
                        </span>
                        <span className="text-sm tabular-nums text-muted-foreground">
                            {completed} of {total} · {percent}%
                        </span>
                    </div>
                    <div className="h-2.5 overflow-hidden rounded-full bg-muted">
                        <div
                            className="h-full rounded-full bg-emerald-500 transition-[width] duration-500"
                            style={{ width: `${percent}%` }}
                        />
                    </div>

                    <ul className="mt-2 flex flex-col divide-y divide-border">
                        {items.map((item) => (
                            <li
                                key={item.key}
                                className="flex items-center gap-3 py-3"
                            >
                                {item.done ? (
                                    <CheckCircle2 className="size-5 shrink-0 text-emerald-500" />
                                ) : (
                                    <Circle className="size-5 shrink-0 text-muted-foreground/50" />
                                )}
                                <div className="min-w-0 flex-1">
                                    <p
                                        className={cn(
                                            'text-sm font-medium',
                                            item.done &&
                                                'text-muted-foreground line-through',
                                        )}
                                    >
                                        {item.label}
                                    </p>
                                    {!item.done && (
                                        <p className="text-xs text-muted-foreground">
                                            {item.description}
                                        </p>
                                    )}
                                </div>
                                {!item.done && item.href && (
                                    <Link href={item.href}>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            className="shrink-0"
                                        >
                                            Set up
                                            <ArrowRight className="size-3.5" />
                                        </Button>
                                    </Link>
                                )}
                            </li>
                        ))}
                    </ul>
                </div>

                <div className="flex items-center justify-between gap-3">
                    <Link href={dashboard()}>
                        <Button variant={done ? 'default' : 'outline'}>
                            Go to dashboard
                        </Button>
                    </Link>
                    {done && workspace.url && (
                        <a href={workspace.url} target="_blank" rel="noreferrer">
                            <Button variant="outline">View your site</Button>
                        </a>
                    )}
                </div>
            </div>
        </>
    );
}
