import { Head, Link } from '@inertiajs/react';
import { Mail, Plus, Send, Users } from 'lucide-react';
import { create, show } from '@/routes/tenant/broadcasts';

type Campaign = {
    id: number;
    name: string;
    subject: string;
    status: string;
    segment: string | null;
    recipients_count: number;
    sent_count: number;
    scheduled_at: string | null;
    sent_at: string | null;
    created_at: string | null;
};

type Props = {
    campaigns: Campaign[];
    stats: {
        total: number;
        sent: number;
        scheduled: number;
        delivered: number;
    };
};

const statusStyles: Record<string, string> = {
    draft: 'bg-muted text-muted-foreground',
    scheduled: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
    sending: 'bg-sky-500/15 text-sky-600 dark:text-sky-400',
    sent: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
};

function when(iso: string | null): string {
    if (!iso) {
        return '—';
    }

    return new Date(iso).toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
}

export default function BroadcastsIndex({ campaigns, stats }: Props) {
    return (
        <>
            <Head title="Broadcasts" />

            <div className="mx-auto flex max-w-5xl flex-col gap-6">
                <div className="flex items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Broadcasts
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Send a branded email to your donors — everyone, or a
                            saved segment.
                        </p>
                    </div>
                    <Link
                        href={create()}
                        className="inline-flex h-10 shrink-0 items-center gap-2 rounded-full bg-primary px-5 text-sm font-semibold text-primary-foreground shadow-sm hover:opacity-90"
                    >
                        <Plus className="size-4" />
                        New broadcast
                    </Link>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard
                        icon={<Send className="size-4.5" />}
                        value={String(stats.sent)}
                        label="Sent"
                    />
                    <StatCard
                        icon={<Mail className="size-4.5" />}
                        value={String(stats.scheduled)}
                        label="Scheduled"
                    />
                    <StatCard
                        icon={<Users className="size-4.5" />}
                        value={stats.delivered.toLocaleString()}
                        label="Emails delivered"
                    />
                </div>

                {campaigns.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-border py-16 text-center text-muted-foreground">
                        No broadcasts yet — create your first email to reach your
                        donors.
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs tracking-wide text-muted-foreground uppercase">
                                        <th className="px-4 py-3 font-medium">
                                            Broadcast
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Audience
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Recipients
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Status
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Date
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {campaigns.map((c) => (
                                        <tr
                                            key={c.id}
                                            className="hover:bg-muted/40"
                                        >
                                            <td className="px-4 py-3">
                                                <Link
                                                    href={show(c.id)}
                                                    className="font-medium hover:underline"
                                                >
                                                    {c.name}
                                                </Link>
                                                <div className="truncate text-xs text-muted-foreground">
                                                    {c.subject}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {c.segment ?? 'All donors'}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {c.status === 'sent'
                                                    ? c.sent_count
                                                    : c.recipients_count || '—'}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={`inline-block rounded-full px-2 py-0.5 text-xs font-medium capitalize ${statusStyles[c.status] ?? 'bg-muted text-muted-foreground'}`}
                                                >
                                                    {c.status}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {when(
                                                    c.sent_at ??
                                                        c.scheduled_at ??
                                                        c.created_at,
                                                )}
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
