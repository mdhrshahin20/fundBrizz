import { Head, Link, usePage } from '@inertiajs/react';
import { CalendarDays, MapPin, Printer } from 'lucide-react';
import { BrandAssets, PublicFooter } from '@/components/public-ui';
import type { PublicBranding } from '@/components/public-ui';

type TicketItem = {
    code: string;
    holder_name: string;
    type: string;
    status: string;
    qr: string;
};

type Props = {
    tenant: { name: string; branding: PublicBranding };
    event: {
        title: string;
        slug: string;
        venue: string | null;
        starts_at: string;
    };
    tickets: TicketItem[];
};

function longDate(iso: string): string {
    return new Date(iso).toLocaleString(undefined, {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

export default function Tickets({ tenant, event, tickets }: Props) {
    const { flash } = usePage<{ flash: { status: string | null } }>().props;
    const brand = tenant.branding.primary_color;
    const reserved = tickets.some((t) => t.status === 'reserved');

    return (
        <div
            className="flex min-h-screen flex-col bg-muted/30 text-foreground"
            style={{ fontFamily: tenant.branding.font_stack }}
        >
            <Head title={`Your tickets · ${event.title}`}>
                <meta name="robots" content="noindex" />
            </Head>
            <BrandAssets branding={tenant.branding} />

            <main className="mx-auto w-full max-w-2xl flex-1 px-4 py-10">
                <div className="print:hidden">
                    {flash.status && (
                        <div className="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                            {flash.status}
                        </div>
                    )}
                    <div className="flex items-center justify-between gap-4">
                        <h1 className="text-2xl font-bold tracking-tight">
                            Your tickets
                        </h1>
                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="inline-flex h-10 items-center gap-2 rounded-full border border-input px-4 text-sm font-medium hover:bg-muted"
                        >
                            <Printer className="size-4" />
                            Print
                        </button>
                    </div>
                </div>

                <div className="mt-5 flex flex-col gap-2 rounded-2xl border border-border bg-card p-5 shadow-sm">
                    <h2 className="text-lg font-semibold">{event.title}</h2>
                    <span className="flex items-center gap-2 text-sm text-muted-foreground">
                        <CalendarDays
                            className="size-4"
                            style={{ color: brand }}
                        />
                        {longDate(event.starts_at)}
                    </span>
                    {event.venue && (
                        <span className="flex items-center gap-2 text-sm text-muted-foreground">
                            <MapPin
                                className="size-4"
                                style={{ color: brand }}
                            />
                            {event.venue}
                        </span>
                    )}
                    {reserved && (
                        <p className="mt-1 text-sm text-amber-600 dark:text-amber-400">
                            Payment is pending — {tenant.name} will follow up
                            with details. Bring these tickets to the event.
                        </p>
                    )}
                </div>

                <div className="mt-5 grid gap-4 sm:grid-cols-2">
                    {tickets.map((ticket) => (
                        <div
                            key={ticket.code}
                            className="flex flex-col items-center gap-3 rounded-2xl border border-border bg-card p-5 text-center shadow-sm"
                        >
                            <div
                                className="w-40 rounded-xl border border-border p-2"
                                dangerouslySetInnerHTML={{ __html: ticket.qr }}
                            />
                            <div>
                                <div className="font-semibold">
                                    {ticket.holder_name}
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    {ticket.type}
                                </div>
                                <div className="mt-1 font-mono text-xs text-muted-foreground">
                                    {ticket.code}
                                </div>
                            </div>
                        </div>
                    ))}
                </div>

                <div className="mt-6 text-center print:hidden">
                    <Link
                        href={`/e/${event.slug}`}
                        className="text-sm text-muted-foreground hover:text-foreground"
                    >
                        ← Back to event
                    </Link>
                </div>
            </main>

            <div className="print:hidden">
                <PublicFooter tenant={tenant} />
            </div>
        </div>
    );
}
