import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ExternalLink,
    Plus,
    QrCode,
    Ticket,
    Trash2,
    Users,
} from 'lucide-react';
import InputError from '@/components/input-error';
import {
    attendees,
    checkin,
    index,
    store,
    update,
} from '@/routes/tenant/events';

type TicketRow = {
    id?: number;
    name: string;
    price: string;
    quantity: string;
    sold?: number;
};

type EventStats = {
    registrations: number;
    confirmed: number;
    checked_in: number;
    revenue: number;
    currency: string;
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

type EventData = {
    id: number;
    title: string;
    slug: string;
    description: string | null;
    venue: string | null;
    starts_at: string;
    ends_at: string | null;
    capacity: number | null;
    status: string;
    image_url: string | null;
    public_url: string;
    ticket_types: {
        id: number;
        name: string;
        price: number;
        quantity: number | null;
        sold: number;
    }[];
};

type Props = {
    event: EventData | null;
    stats?: EventStats;
};

const controlClass =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-ring';

export default function EventForm({ event, stats }: Props) {
    const isEdit = event !== null;

    const form = useForm<{
        title: string;
        description: string;
        venue: string;
        starts_at: string;
        ends_at: string;
        capacity: string;
        status: string;
        image: File | null;
        ticket_types: TicketRow[];
    }>({
        title: event?.title ?? '',
        description: event?.description ?? '',
        venue: event?.venue ?? '',
        starts_at: event?.starts_at ?? '',
        ends_at: event?.ends_at ?? '',
        capacity: event?.capacity != null ? String(event.capacity) : '',
        status: event?.status ?? 'draft',
        image: null,
        ticket_types:
            event?.ticket_types.map((t) => ({
                id: t.id,
                name: t.name,
                price: String(t.price / 100),
                quantity: t.quantity != null ? String(t.quantity) : '',
                sold: t.sold,
            })) ?? [],
    });
    const { data, setData, errors, processing } = form;

    const setTicket = (i: number, patch: Partial<TicketRow>) => {
        setData(
            'ticket_types',
            data.ticket_types.map((t, idx) =>
                idx === i ? { ...t, ...patch } : t,
            ),
        );
    };

    const addTicket = () => {
        setData('ticket_types', [
            ...data.ticket_types,
            { name: '', price: '0', quantity: '' },
        ]);
    };

    const removeTicket = (i: number) => {
        setData(
            'ticket_types',
            data.ticket_types.filter((_, idx) => idx !== i),
        );
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(isEdit ? update(event.slug).url : store().url, {
            forceFormData: true,
        });
    };

    const ticketError = (i: number, field: string): string | undefined =>
        (errors as Record<string, string>)[`ticket_types.${i}.${field}`];

    return (
        <>
            <Head title={isEdit ? event.title : 'New event'} />

            <form
                onSubmit={submit}
                className="mx-auto flex max-w-3xl flex-col gap-6"
            >
                <div>
                    <Link
                        href={index()}
                        className="mb-2 inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to events
                    </Link>
                    <div className="flex items-center justify-between gap-3">
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {isEdit ? event.title : 'New event'}
                        </h1>
                        {isEdit && (
                            <a
                                href={event.public_url}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                            >
                                View page
                                <ExternalLink className="size-3.5" />
                            </a>
                        )}
                    </div>
                </div>

                {/* Registrations summary — full list lives on the Attendees page */}
                {isEdit && stats && (
                    <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-border bg-card p-5 shadow-sm">
                        <div className="flex flex-wrap gap-6 text-sm">
                            <span className="flex items-center gap-2">
                                <Users className="size-4 text-muted-foreground" />
                                <span className="font-semibold tabular-nums">
                                    {stats.registrations}
                                </span>
                                <span className="text-muted-foreground">
                                    registered
                                </span>
                            </span>
                            <span className="flex items-center gap-2">
                                <Ticket className="size-4 text-muted-foreground" />
                                <span className="font-semibold tabular-nums">
                                    {money(stats.revenue, stats.currency)}
                                </span>
                                <span className="text-muted-foreground">
                                    revenue
                                </span>
                            </span>
                            <span className="flex items-center gap-2">
                                <QrCode className="size-4 text-muted-foreground" />
                                <span className="font-semibold tabular-nums">
                                    {stats.checked_in}/{stats.confirmed}
                                </span>
                                <span className="text-muted-foreground">
                                    checked in
                                </span>
                            </span>
                        </div>
                        <div className="flex items-center gap-3">
                            <Link
                                href={attendees(event.slug)}
                                className="inline-flex h-9 items-center gap-1.5 rounded-full border border-input px-4 text-sm font-medium hover:bg-muted"
                            >
                                <Users className="size-4" />
                                View attendees
                            </Link>
                            <Link
                                href={checkin(event.slug)}
                                className="inline-flex items-center gap-1.5 text-xs text-muted-foreground hover:text-foreground"
                            >
                                <QrCode className="size-3.5" />
                                Check-in
                            </Link>
                        </div>
                    </div>
                )}

                {/* Details */}
                <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">Title</label>
                        <input
                            className={controlClass}
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                        />
                        <InputError message={errors.title} />
                    </div>

                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">
                            Description
                        </label>
                        <textarea
                            rows={4}
                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                            value={data.description}
                            onChange={(e) =>
                                setData('description', e.target.value)
                            }
                        />
                        <InputError message={errors.description} />
                    </div>

                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">Venue</label>
                        <input
                            className={controlClass}
                            placeholder="e.g. The Grand Hall"
                            value={data.venue}
                            onChange={(e) => setData('venue', e.target.value)}
                        />
                        <InputError message={errors.venue} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Starts at
                            </label>
                            <input
                                type="datetime-local"
                                className={controlClass}
                                value={data.starts_at}
                                onChange={(e) =>
                                    setData('starts_at', e.target.value)
                                }
                            />
                            <InputError message={errors.starts_at} />
                        </div>
                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Ends at{' '}
                                <span className="text-muted-foreground">
                                    (optional)
                                </span>
                            </label>
                            <input
                                type="datetime-local"
                                className={controlClass}
                                value={data.ends_at}
                                onChange={(e) =>
                                    setData('ends_at', e.target.value)
                                }
                            />
                            <InputError message={errors.ends_at} />
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Capacity{' '}
                                <span className="text-muted-foreground">
                                    (blank = unlimited)
                                </span>
                            </label>
                            <input
                                type="number"
                                min="0"
                                className={controlClass}
                                value={data.capacity}
                                onChange={(e) =>
                                    setData('capacity', e.target.value)
                                }
                            />
                            <InputError message={errors.capacity} />
                        </div>
                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Status
                            </label>
                            <select
                                className={controlClass}
                                value={data.status}
                                onChange={(e) =>
                                    setData('status', e.target.value)
                                }
                            >
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                            </select>
                        </div>
                    </div>

                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">
                            Cover image
                        </label>
                        {event?.image_url && !data.image && (
                            <img
                                src={event.image_url}
                                alt=""
                                className="mb-1 h-32 w-full rounded-lg object-cover"
                            />
                        )}
                        <input
                            type="file"
                            accept="image/*"
                            onChange={(e) =>
                                setData('image', e.target.files?.[0] ?? null)
                            }
                            className="text-sm"
                        />
                        <InputError message={errors.image} />
                    </div>
                </div>

                {/* Ticket types */}
                <div className="flex flex-col gap-4">
                    <div className="flex items-center justify-between">
                        <h2 className="text-sm font-medium">Ticket types</h2>
                    </div>

                    {data.ticket_types.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            Add at least one ticket type so people can register.
                        </p>
                    )}

                    {data.ticket_types.map((ticket, i) => (
                        <div
                            key={i}
                            className="grid gap-3 rounded-2xl border border-border bg-card p-5 shadow-sm sm:grid-cols-[1fr_130px_130px_auto] sm:items-end"
                        >
                            <div className="grid gap-1.5">
                                <label className="text-xs font-medium text-muted-foreground">
                                    Name
                                </label>
                                <input
                                    className={controlClass}
                                    placeholder="General admission"
                                    value={ticket.name}
                                    onChange={(e) =>
                                        setTicket(i, { name: e.target.value })
                                    }
                                />
                                <InputError message={ticketError(i, 'name')} />
                            </div>
                            <div className="grid gap-1.5">
                                <label className="text-xs font-medium text-muted-foreground">
                                    Price ($)
                                </label>
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    className={controlClass}
                                    value={ticket.price}
                                    onChange={(e) =>
                                        setTicket(i, { price: e.target.value })
                                    }
                                />
                                <InputError message={ticketError(i, 'price')} />
                            </div>
                            <div className="grid gap-1.5">
                                <label className="text-xs font-medium text-muted-foreground">
                                    Qty
                                </label>
                                <input
                                    type="number"
                                    min="1"
                                    placeholder="∞"
                                    className={controlClass}
                                    value={ticket.quantity}
                                    onChange={(e) =>
                                        setTicket(i, {
                                            quantity: e.target.value,
                                        })
                                    }
                                />
                            </div>
                            <button
                                type="button"
                                onClick={() => removeTicket(i)}
                                disabled={!!ticket.sold}
                                title={
                                    ticket.sold
                                        ? 'Has sold tickets — cannot remove'
                                        : 'Remove'
                                }
                                className="mb-1 inline-flex size-9 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                <Trash2 className="size-4" />
                            </button>
                        </div>
                    ))}

                    <button
                        type="button"
                        onClick={addTicket}
                        className="inline-flex h-10 items-center justify-center gap-1.5 self-start rounded-full border border-dashed border-border px-4 text-sm font-medium text-muted-foreground hover:bg-muted"
                    >
                        <Plus className="size-4" />
                        Add ticket type
                    </button>
                </div>

                <div className="flex gap-3 border-t border-border pt-4">
                    <button
                        type="submit"
                        disabled={processing}
                        className="inline-flex h-10 items-center rounded-full bg-primary px-6 text-sm font-semibold text-primary-foreground hover:opacity-90 disabled:opacity-60"
                    >
                        {isEdit ? 'Save event' : 'Create event'}
                    </button>
                </div>
            </form>
        </>
    );
}
