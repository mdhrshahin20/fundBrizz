import { Head, Link } from '@inertiajs/react';
import { CalendarDays, MapPin } from 'lucide-react';
import {
    BrandAssets,
    money,
    PublicFooter,
} from '@/components/public-ui';
import type { PublicBranding } from '@/components/public-ui';

type EventCard = {
    title: string;
    slug: string;
    venue: string | null;
    starts_at: string;
    image_url: string | null;
    is_past: boolean;
    is_sold_out: boolean;
    price_from: number | null;
    currency: string;
};

type Props = {
    tenant: { name: string; branding: PublicBranding };
    events: EventCard[];
};

function when(iso: string): string {
    return new Date(iso).toLocaleDateString(undefined, {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
}

export default function PublicEvents({ tenant, events }: Props) {
    const brand = tenant.branding.primary_color;

    return (
        <div
            className="flex min-h-screen flex-col bg-muted/30 text-foreground"
            style={{ fontFamily: tenant.branding.font_stack }}
        >
            <Head title={`Events · ${tenant.name}`} />
            <BrandAssets branding={tenant.branding} />

            <header className="border-b border-border bg-background">
                <div className="mx-auto flex h-14 max-w-5xl items-center gap-2 px-4">
                    <Link href="/" className="flex items-center gap-2">
                        {tenant.branding.logo_url ? (
                            <img
                                src={tenant.branding.logo_url}
                                alt=""
                                className="size-7 rounded-md object-cover"
                            />
                        ) : (
                            <span
                                className="flex size-7 items-center justify-center rounded-md text-sm font-semibold text-white"
                                style={{ background: brand }}
                            >
                                {tenant.name.charAt(0).toUpperCase()}
                            </span>
                        )}
                        <span className="font-semibold">{tenant.name}</span>
                    </Link>
                </div>
            </header>

            <main className="mx-auto w-full max-w-5xl flex-1 px-4 py-10">
                <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
                    Upcoming events
                </h1>

                {events.length === 0 ? (
                    <div className="mt-8 rounded-2xl border border-dashed border-border py-16 text-center text-muted-foreground">
                        No events scheduled right now — check back soon.
                    </div>
                ) : (
                    <div className="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {events.map((event) => (
                            <Link
                                key={event.slug}
                                href={`/e/${event.slug}`}
                                className="group flex flex-col overflow-hidden rounded-2xl border border-border bg-card shadow-sm transition hover:shadow-md"
                            >
                                <div
                                    className="aspect-[16/9] bg-cover bg-center"
                                    style={{
                                        backgroundImage: event.image_url
                                            ? `url(${event.image_url})`
                                            : undefined,
                                        backgroundColor: event.image_url
                                            ? undefined
                                            : `${brand}1a`,
                                    }}
                                />
                                <div className="flex flex-1 flex-col gap-2 p-5">
                                    <span className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                        <CalendarDays className="size-3.5" />
                                        {when(event.starts_at)}
                                    </span>
                                    <h2 className="font-semibold group-hover:underline">
                                        {event.title}
                                    </h2>
                                    {event.venue && (
                                        <span className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                            <MapPin className="size-3.5" />
                                            {event.venue}
                                        </span>
                                    )}
                                    <div className="mt-auto pt-2 text-sm font-medium">
                                        {event.is_sold_out ? (
                                            <span className="text-muted-foreground">
                                                Sold out
                                            </span>
                                        ) : event.price_from != null &&
                                          event.price_from > 0 ? (
                                            <span style={{ color: brand }}>
                                                From{' '}
                                                {money(
                                                    event.price_from,
                                                    event.currency,
                                                )}
                                            </span>
                                        ) : (
                                            <span style={{ color: brand }}>
                                                Free
                                            </span>
                                        )}
                                    </div>
                                </div>
                            </Link>
                        ))}
                    </div>
                )}
            </main>

            <PublicFooter tenant={tenant} />
        </div>
    );
}
