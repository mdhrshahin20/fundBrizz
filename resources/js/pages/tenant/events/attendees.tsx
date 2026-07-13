import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarDays,
    Download,
    ExternalLink,
    MapPin,
    QrCode,
    Ticket,
    Users,
} from 'lucide-react';
import { checkin, index } from '@/routes/tenant/events';
import { exportMethod as exportAttendees } from '@/routes/tenant/events/attendees';
import { paid } from '@/routes/tenant/events/tickets';

type Registration = {
    id: number;
    name: string;
    email: string | null;
    type: string | null;
    amount: number;
    status: string;
    checked_in: boolean;
    created_at: string | null;
};

type Props = {
    event: {
        id: number;
        title: string;
        slug: string;
        venue: string | null;
        starts_at: string;
        public_url: string;
    };
    registrations: Registration[];
    stats: {
        registrations: number;
        confirmed: number;
        checked_in: number;
        revenue: number;
        currency: string;
    };
};

function money(cents: number, currency: string): string {
    const code = /^[A-Za-z]{3}$/.test(currency) ? currency : 'USD';

    try {
        return new Intl.NumberFormat(undefined, {
            style: 'currency',
            currency: code,
            maximumFractionDigits: 0,
        }).format(cents / 100);
    } catch {
        return `${code} ${Math.round(cents / 100).toLocaleString()}`;
    }
}

function when(iso: string): string {
    return new Date(iso).toLocaleString(undefined, {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

const statusStyles: Record<string, string> = {
    confirmed: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
    reserved: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
};

export default function EventAttendees({ event, registrations, stats }: Props) {
    const markPaid = (ticketId: number) => {
        router.patch(
            paid({ event: event.slug, ticket: ticketId }).url,
            {},
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title={`Attendees — ${event.title}`} />

            <div className="mx-auto flex max-w-4xl flex-col gap-6">
                <div>
                    <Link
                        href={index()}
                        className="mb-2 inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to events
                    </Link>
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h1 className="text-2xl font-semibold tracking-tight">
                                Attendees — {event.title}
                            </h1>
                            <div className="mt-1 flex flex-wrap gap-3 text-sm text-muted-foreground">
                                <span className="flex items-center gap-1.5">
                                    <CalendarDays className="size-3.5" />
                                    {when(event.starts_at)}
                                </span>
                                {event.venue && (
                                    <span className="flex items-center gap-1.5">
                                        <MapPin className="size-3.5" />
                                        {event.venue}
                                    </span>
                                )}
                            </div>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <a
                                href={event.public_url}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex h-9 items-center gap-1.5 rounded-full border border-input px-3 text-sm font-medium hover:bg-muted"
                            >
                                <ExternalLink className="size-3.5" />
                                Event page
                            </a>
                            <Link
                                href={checkin(event.slug)}
                                className="inline-flex h-9 items-center gap-1.5 rounded-full border border-input px-3 text-sm font-medium hover:bg-muted"
                            >
                                <QrCode className="size-3.5" />
                                Check-in
                            </Link>
                            {registrations.length > 0 && (
                                <a
                                    href={exportAttendees(event.slug).url}
                                    className="inline-flex h-9 items-center gap-1.5 rounded-full bg-primary px-4 text-sm font-semibold text-primary-foreground hover:opacity-90"
                                >
                                    <Download className="size-3.5" />
                                    Export CSV
                                </a>
                            )}
                        </div>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard
                        icon={<Users className="size-4.5" />}
                        value={String(stats.registrations)}
                        label="Registered"
                    />
                    <StatCard
                        icon={<Ticket className="size-4.5" />}
                        value={money(stats.revenue, stats.currency)}
                        label="Revenue"
                    />
                    <StatCard
                        icon={<QrCode className="size-4.5" />}
                        value={`${stats.checked_in} / ${stats.confirmed}`}
                        label="Checked in"
                    />
                </div>

                {registrations.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-border py-16 text-center text-muted-foreground">
                        No registrations yet — share the event page to start
                        selling tickets.
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs tracking-wide text-muted-foreground uppercase">
                                        <th className="px-4 py-3 font-medium">
                                            Attendee
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Ticket
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Paid
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Purchased
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Status
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {registrations.map((r) => (
                                        <tr
                                            key={r.id}
                                            className="hover:bg-muted/40"
                                        >
                                            <td className="px-4 py-3">
                                                <div className="font-medium">
                                                    {r.name}
                                                </div>
                                                {r.email && (
                                                    <div className="truncate text-xs text-muted-foreground">
                                                        {r.email}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {r.type}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {r.amount > 0
                                                    ? money(
                                                          r.amount,
                                                          stats.currency,
                                                      )
                                                    : 'Free'}
                                            </td>
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {r.created_at}
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex items-center gap-2">
                                                    <span
                                                        className={`inline-block rounded-full px-2 py-0.5 text-xs font-medium capitalize ${statusStyles[r.status] ?? 'bg-muted'}`}
                                                    >
                                                        {r.checked_in
                                                            ? 'Checked in'
                                                            : r.status}
                                                    </span>
                                                    {r.status ===
                                                        'reserved' && (
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                markPaid(r.id)
                                                            }
                                                            className="text-xs font-medium text-primary hover:underline"
                                                        >
                                                            Mark paid
                                                        </button>
                                                    )}
                                                </div>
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
