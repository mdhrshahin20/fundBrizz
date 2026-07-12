import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Check, Copy, Plus, RefreshCw, Trash2, Webhook } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { destroy, replay, store, update } from '@/routes/tenant/webhooks';

type Endpoint = {
    id: number;
    url: string;
    events: string[];
    format: string;
    secret: string;
    is_active: boolean;
    deliveries_count: number;
    last_delivery_at: string | null;
};

type Delivery = {
    id: number;
    event: string;
    status: string;
    response_code: number | null;
    attempts: number;
    endpoint_url: string | null;
    created_at: string | null;
};

type Props = {
    endpoints: Endpoint[];
    deliveries: Delivery[];
    availableEvents: string[];
};

const controlClass =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-ring';

const statusStyles: Record<string, string> = {
    delivered: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
    pending: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
    failed: 'bg-red-500/15 text-red-600 dark:text-red-400',
};

function host(url: string | null): string {
    if (!url) {
        return '—';
    }

    try {
        return new URL(url).host;
    } catch {
        return url;
    }
}

export default function Webhooks({
    endpoints,
    deliveries,
    availableEvents,
}: Props) {
    const { flash } = usePage<{ flash: { status: string | null } }>().props;
    const [copiedId, setCopiedId] = useState<number | null>(null);

    const form = useForm<{ url: string; events: string[]; format: string }>({
        url: '',
        events: ['donation.completed'],
        format: 'json',
    });
    const { data, setData, errors, processing } = form;

    const toggleEvent = (event: string) => {
        setData(
            'events',
            data.events.includes(event)
                ? data.events.filter((e) => e !== event)
                : [...data.events, event],
        );
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(store().url, {
            preserveScroll: true,
            onSuccess: () => form.reset('url'),
        });
    };

    const toggleActive = (endpoint: Endpoint) => {
        router.patch(
            update(endpoint.id).url,
            {
                url: endpoint.url,
                events: endpoint.events,
                format: endpoint.format,
                is_active: !endpoint.is_active,
            },
            { preserveScroll: true },
        );
    };

    const remove = (endpoint: Endpoint) => {
        if (confirm(`Delete the webhook to ${host(endpoint.url)}?`)) {
            router.delete(destroy(endpoint.id).url, { preserveScroll: true });
        }
    };

    const copySecret = (endpoint: Endpoint) => {
        navigator.clipboard?.writeText(endpoint.secret).then(() => {
            setCopiedId(endpoint.id);
            setTimeout(() => setCopiedId(null), 1600);
        });
    };

    const doReplay = (delivery: Delivery) => {
        router.post(replay(delivery.id).url, {}, { preserveScroll: true });
    };

    return (
        <>
            <Head title="Webhooks" />

            <div className="mx-auto flex max-w-4xl flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Webhooks
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Get a signed POST to your server (or a Slack channel)
                        the moment something happens.
                    </p>
                </div>

                {flash.status && (
                    <div className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                        {flash.status}
                    </div>
                )}

                {/* Add endpoint */}
                <form
                    onSubmit={submit}
                    className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm"
                >
                    <h2 className="text-sm font-medium">Add an endpoint</h2>
                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">
                            Payload URL
                        </label>
                        <input
                            className={controlClass}
                            placeholder="https://example.com/webhooks/fundraise"
                            value={data.url}
                            onChange={(e) => setData('url', e.target.value)}
                        />
                        <InputError message={errors.url} />
                    </div>

                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">Format</label>
                        <div className="flex gap-2">
                            {[
                                ['json', 'JSON (signed)'],
                                ['slack', 'Slack message'],
                            ].map(([value, label]) => (
                                <button
                                    key={value}
                                    type="button"
                                    onClick={() => setData('format', value)}
                                    className={`rounded-lg border px-4 py-2 text-sm transition ${
                                        data.format === value
                                            ? 'border-foreground/20 bg-muted font-medium'
                                            : 'border-border hover:bg-muted/50'
                                    }`}
                                >
                                    {label}
                                </button>
                            ))}
                        </div>
                        {data.format === 'slack' && (
                            <p className="text-xs text-muted-foreground">
                                Paste a Slack “Incoming Webhook” URL — events
                                arrive as readable messages.
                            </p>
                        )}
                    </div>

                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">Events</label>
                        <div className="flex flex-wrap gap-2">
                            {availableEvents.map((event) => (
                                <label
                                    key={event}
                                    className="flex cursor-pointer items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        checked={data.events.includes(event)}
                                        onChange={() => toggleEvent(event)}
                                        className="size-4 accent-primary"
                                    />
                                    <code className="text-xs">{event}</code>
                                </label>
                            ))}
                        </div>
                        <InputError message={errors.events} />
                    </div>

                    <div>
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex h-10 items-center gap-2 rounded-full bg-primary px-6 text-sm font-semibold text-primary-foreground hover:opacity-90 disabled:opacity-60"
                        >
                            <Plus className="size-4" />
                            Add endpoint
                        </button>
                    </div>
                </form>

                {/* Endpoints */}
                <div className="rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <h2 className="mb-3 text-sm font-medium">Endpoints</h2>
                    {endpoints.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 py-8 text-center text-muted-foreground">
                            <Webhook className="size-6" />
                            <p className="text-sm">No endpoints yet.</p>
                        </div>
                    ) : (
                        <ul className="divide-y divide-border">
                            {endpoints.map((endpoint) => (
                                <li
                                    key={endpoint.id}
                                    className="flex items-start justify-between gap-4 py-3"
                                >
                                    <div className="min-w-0">
                                        <div className="flex items-center gap-2">
                                            <span className="truncate font-medium">
                                                {endpoint.url}
                                            </span>
                                            <span className="shrink-0 rounded-full bg-muted px-2 py-0.5 text-[11px] text-muted-foreground uppercase">
                                                {endpoint.format}
                                            </span>
                                        </div>
                                        <div className="mt-1 flex flex-wrap gap-1">
                                            {endpoint.events.map((ev) => (
                                                <span
                                                    key={ev}
                                                    className="rounded-full bg-muted px-2 py-0.5 text-[11px] text-muted-foreground"
                                                >
                                                    {ev}
                                                </span>
                                            ))}
                                        </div>
                                        {endpoint.format === 'json' && (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    copySecret(endpoint)
                                                }
                                                className="mt-1.5 inline-flex items-center gap-1.5 text-xs text-muted-foreground hover:text-foreground"
                                            >
                                                {copiedId === endpoint.id ? (
                                                    <Check className="size-3" />
                                                ) : (
                                                    <Copy className="size-3" />
                                                )}
                                                Signing secret
                                            </button>
                                        )}
                                    </div>
                                    <div className="flex shrink-0 items-center gap-3">
                                        <label className="flex cursor-pointer items-center gap-1.5 text-xs text-muted-foreground">
                                            <input
                                                type="checkbox"
                                                checked={endpoint.is_active}
                                                onChange={() =>
                                                    toggleActive(endpoint)
                                                }
                                                className="size-4 accent-primary"
                                            />
                                            Active
                                        </label>
                                        <button
                                            type="button"
                                            onClick={() => remove(endpoint)}
                                            className="inline-flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-red-600"
                                            aria-label="Delete endpoint"
                                        >
                                            <Trash2 className="size-4" />
                                        </button>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                {/* Delivery log */}
                {deliveries.length > 0 && (
                    <div className="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
                        <h2 className="border-b border-border px-6 py-3 text-sm font-medium">
                            Recent deliveries
                        </h2>
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <tbody className="divide-y divide-border">
                                    {deliveries.map((d) => (
                                        <tr
                                            key={d.id}
                                            className="hover:bg-muted/40"
                                        >
                                            <td className="px-6 py-2.5">
                                                <code className="text-xs">
                                                    {d.event}
                                                </code>
                                            </td>
                                            <td className="px-4 py-2.5 text-xs text-muted-foreground">
                                                {host(d.endpoint_url)}
                                            </td>
                                            <td className="px-4 py-2.5">
                                                <span
                                                    className={`rounded-full px-2 py-0.5 text-xs font-medium capitalize ${statusStyles[d.status] ?? 'bg-muted'}`}
                                                >
                                                    {d.status}
                                                    {d.response_code
                                                        ? ` · ${d.response_code}`
                                                        : ''}
                                                </span>
                                            </td>
                                            <td className="px-4 py-2.5 text-right">
                                                <button
                                                    type="button"
                                                    onClick={() => doReplay(d)}
                                                    className="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
                                                >
                                                    <RefreshCw className="size-3" />
                                                    Replay
                                                </button>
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
