import { Head, Link } from '@inertiajs/react';
import { CalendarDays, Plus, QrCode, Ticket, Users } from 'lucide-react';
import { checkin, create, edit } from '@/routes/tenant/events';

type EventRow = {
    id: number;
    title: string;
    slug: string;
    status: string;
    venue: string | null;
    starts_at: string;
    capacity: number | null;
    tickets_sold: number;
    is_past: boolean;
};

type Props = {
    events: EventRow[];
    stats: { total: number; published: number; tickets_sold: number };
};

const statusStyles: Record<string, string> = {
    published: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
    draft: 'bg-muted text-muted-foreground',
};

function when(iso: string): string {
    return new Date(iso).toLocaleString(undefined, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

export default function EventsIndex({ events, stats }: Props) {
    return (
        <>
            <Head title="Events" />

            <div className="mx-auto flex max-w-5xl flex-col gap-6">
                <div className="flex items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Events
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Sell tickets to galas, dinners and community events.
                        </p>
                    </div>
                    <Link
                        href={create()}
                        className="inline-flex h-10 shrink-0 items-center gap-2 rounded-full bg-primary px-5 text-sm font-semibold text-primary-foreground shadow-sm hover:opacity-90"
                    >
                        <Plus className="size-4" />
                        New event
                    </Link>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard
                        icon={<CalendarDays className="size-4.5" />}
                        value={String(stats.total)}
                        label="Events"
                    />
                    <StatCard
                        icon={<Users className="size-4.5" />}
                        value={String(stats.published)}
                        label="Published"
                    />
                    <StatCard
                        icon={<Ticket className="size-4.5" />}
                        value={stats.tickets_sold.toLocaleString()}
                        label="Tickets sold"
                    />
                </div>

                {events.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-border py-16 text-center text-muted-foreground">
                        No events yet — create your first one to start selling
                        tickets.
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs tracking-wide text-muted-foreground uppercase">
                                        <th className="px-4 py-3 font-medium">
                                            Event
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            When
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Sold
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Status
                                        </th>
                                        <th className="px-4 py-3" />
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {events.map((event) => (
                                        <tr
                                            key={event.id}
                                            className="hover:bg-muted/40"
                                        >
                                            <td className="px-4 py-3">
                                                <Link
                                                    href={edit(event.slug)}
                                                    className="font-medium hover:underline"
                                                >
                                                    {event.title}
                                                </Link>
                                                {event.venue && (
                                                    <div className="truncate text-xs text-muted-foreground">
                                                        {event.venue}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {when(event.starts_at)}
                                                {event.is_past && (
                                                    <span className="ml-2 text-xs">
                                                        (past)
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {event.tickets_sold}
                                                {event.capacity
                                                    ? ` / ${event.capacity}`
                                                    : ''}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={`inline-block rounded-full px-2 py-0.5 text-xs font-medium capitalize ${statusStyles[event.status] ?? 'bg-muted'}`}
                                                >
                                                    {event.status}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <Link
                                                    href={checkin(event.slug)}
                                                    className="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
                                                >
                                                    <QrCode className="size-3.5" />
                                                    Check in
                                                </Link>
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
