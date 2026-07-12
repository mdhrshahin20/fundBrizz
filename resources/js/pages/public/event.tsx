import { Head, Link, useForm } from '@inertiajs/react';
import { CalendarDays, Clock, MapPin, Ticket } from 'lucide-react';
import { useMemo } from 'react';
import InputError from '@/components/input-error';
import { BrandAssets, money, PublicFooter } from '@/components/public-ui';
import type { PublicBranding } from '@/components/public-ui';

type TicketType = {
    id: number;
    name: string;
    price: number;
    is_free: boolean;
    remaining: number | null;
    is_sold_out: boolean;
};

type EventData = {
    title: string;
    slug: string;
    description: string | null;
    venue: string | null;
    starts_at: string;
    ends_at: string | null;
    image_url: string | null;
    is_past: boolean;
    is_sold_out: boolean;
    ticket_types: TicketType[];
};

type Props = {
    tenant: { name: string; branding: PublicBranding };
    event: EventData;
    eventsUrl: string;
};

const cur = 'USD';
const controlClass =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus:outline-none focus:ring-2';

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

export default function PublicEvent({ tenant, event, eventsUrl }: Props) {
    const brand = tenant.branding.primary_color;
    const ring = { ['--tw-ring-color' as string]: brand };

    const available = event.ticket_types.filter((t) => !t.is_sold_out);
    const canBuy = !event.is_past && available.length > 0;

    const form = useForm({
        ticket_type_id: available[0]?.id ?? 0,
        quantity: 1,
        name: '',
        email: '',
    });
    const { data, setData, errors, processing } = form;

    const selected = useMemo(
        () =>
            event.ticket_types.find(
                (t) => t.id === Number(data.ticket_type_id),
            ),
        [event.ticket_types, data.ticket_type_id],
    );

    const maxQty = Math.min(10, selected?.remaining ?? 10);
    const total = (selected?.price ?? 0) * data.quantity;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(`/e/${event.slug}/tickets`, { preserveScroll: true });
    };

    return (
        <div
            className="flex min-h-screen flex-col bg-muted/30 text-foreground"
            style={{ fontFamily: tenant.branding.font_stack }}
        >
            <Head title={`${event.title} · ${tenant.name}`}>
                <meta
                    name="description"
                    content={event.description ?? event.title}
                />
            </Head>
            <BrandAssets branding={tenant.branding} />

            <header className="border-b border-border bg-background">
                <div className="mx-auto flex h-14 max-w-3xl items-center gap-2 px-4">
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

            <main className="mx-auto w-full max-w-3xl flex-1 px-4 py-8">
                <div className="overflow-hidden rounded-3xl border border-border bg-card shadow-sm">
                    <div
                        className="aspect-[16/7] bg-cover bg-center"
                        style={{
                            backgroundImage: event.image_url
                                ? `url(${event.image_url})`
                                : undefined,
                            backgroundColor: event.image_url
                                ? undefined
                                : `${brand}1a`,
                        }}
                    />
                    <div className="flex flex-col gap-5 p-6 sm:p-8">
                        <div>
                            {event.is_past && (
                                <span className="mb-2 inline-block rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium text-muted-foreground">
                                    Past event
                                </span>
                            )}
                            <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
                                {event.title}
                            </h1>
                        </div>

                        <div className="flex flex-col gap-2 text-sm text-muted-foreground">
                            <span className="flex items-center gap-2">
                                <CalendarDays
                                    className="size-4"
                                    style={{ color: brand }}
                                />
                                {longDate(event.starts_at)}
                            </span>
                            {event.ends_at && (
                                <span className="flex items-center gap-2">
                                    <Clock
                                        className="size-4"
                                        style={{ color: brand }}
                                    />
                                    Ends {longDate(event.ends_at)}
                                </span>
                            )}
                            {event.venue && (
                                <span className="flex items-center gap-2">
                                    <MapPin
                                        className="size-4"
                                        style={{ color: brand }}
                                    />
                                    {event.venue}
                                </span>
                            )}
                        </div>

                        {event.description && (
                            <p className="leading-relaxed whitespace-pre-line text-muted-foreground">
                                {event.description}
                            </p>
                        )}
                    </div>
                </div>

                {/* Tickets + checkout */}
                <div className="mt-6 rounded-3xl border border-border bg-card p-6 shadow-sm sm:p-8">
                    <h2 className="flex items-center gap-2 font-semibold">
                        <Ticket className="size-4.5" style={{ color: brand }} />
                        Tickets
                    </h2>

                    {event.ticket_types.length === 0 ? (
                        <p className="mt-3 text-sm text-muted-foreground">
                            Ticket details coming soon.
                        </p>
                    ) : (
                        <ul className="mt-4 divide-y divide-border">
                            {event.ticket_types.map((ticket) => (
                                <li
                                    key={ticket.id}
                                    className="flex items-center justify-between gap-4 py-3"
                                >
                                    <div>
                                        <div className="font-medium">
                                            {ticket.name}
                                        </div>
                                        {ticket.remaining != null &&
                                            !ticket.is_sold_out && (
                                                <div className="text-xs text-muted-foreground">
                                                    {ticket.remaining} left
                                                </div>
                                            )}
                                    </div>
                                    <div className="text-right">
                                        <div className="font-semibold tabular-nums">
                                            {ticket.is_free
                                                ? 'Free'
                                                : money(ticket.price, cur)}
                                        </div>
                                        {ticket.is_sold_out && (
                                            <div className="text-xs text-muted-foreground">
                                                Sold out
                                            </div>
                                        )}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}

                    {canBuy ? (
                        <form
                            onSubmit={submit}
                            className="mt-6 flex flex-col gap-4 border-t border-border pt-6"
                        >
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-1.5">
                                    <label className="text-sm font-medium">
                                        Ticket
                                    </label>
                                    <select
                                        className={controlClass}
                                        style={ring}
                                        value={data.ticket_type_id}
                                        onChange={(e) => {
                                            setData(
                                                'ticket_type_id',
                                                Number(e.target.value),
                                            );
                                            setData('quantity', 1);
                                        }}
                                    >
                                        {available.map((t) => (
                                            <option key={t.id} value={t.id}>
                                                {t.name} —{' '}
                                                {t.is_free
                                                    ? 'Free'
                                                    : money(t.price, cur)}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="grid gap-1.5">
                                    <label className="text-sm font-medium">
                                        Quantity
                                    </label>
                                    <select
                                        className={controlClass}
                                        style={ring}
                                        value={data.quantity}
                                        onChange={(e) =>
                                            setData(
                                                'quantity',
                                                Number(e.target.value),
                                            )
                                        }
                                    >
                                        {Array.from(
                                            { length: Math.max(1, maxQty) },
                                            (_, i) => i + 1,
                                        ).map((n) => (
                                            <option key={n} value={n}>
                                                {n}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.quantity} />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-1.5">
                                    <label className="text-sm font-medium">
                                        Your name
                                    </label>
                                    <input
                                        className={controlClass}
                                        style={ring}
                                        value={data.name}
                                        onChange={(e) =>
                                            setData('name', e.target.value)
                                        }
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-1.5">
                                    <label className="text-sm font-medium">
                                        Email
                                    </label>
                                    <input
                                        type="email"
                                        className={controlClass}
                                        style={ring}
                                        value={data.email}
                                        onChange={(e) =>
                                            setData('email', e.target.value)
                                        }
                                    />
                                    <InputError message={errors.email} />
                                </div>
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="inline-flex h-12 items-center justify-center gap-2 rounded-full px-6 text-sm font-semibold text-white shadow-sm transition-transform hover:scale-[1.01] disabled:opacity-60"
                                style={{
                                    backgroundImage: `linear-gradient(135deg, ${brand}, ${brand}cc)`,
                                }}
                            >
                                {total > 0
                                    ? `Get ${data.quantity} ticket${data.quantity > 1 ? 's' : ''} — ${money(total, cur)}`
                                    : `Register ${data.quantity} ${data.quantity > 1 ? 'people' : 'person'}`}
                            </button>
                        </form>
                    ) : (
                        !event.is_past &&
                        event.ticket_types.length > 0 && (
                            <p className="mt-6 border-t border-border pt-6 text-sm font-medium text-muted-foreground">
                                This event is sold out.
                            </p>
                        )
                    )}
                </div>

                <div className="mt-6 text-center">
                    <Link
                        href={eventsUrl}
                        className="text-sm text-muted-foreground hover:text-foreground"
                    >
                        ← All events
                    </Link>
                </div>
            </main>

            <PublicFooter tenant={tenant} />
        </div>
    );
}
