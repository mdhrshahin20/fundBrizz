import { Head, router, useForm } from '@inertiajs/react';
import { Send, Trash2, Webhook } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, ping, store } from '@/routes/admin/webhooks';

type Endpoint = {
    id: number;
    url: string;
    events: string[];
    is_active: boolean;
    last_delivery_at: string | null;
};

type Delivery = {
    id: number;
    event: string;
    status: string;
    response_code: number | null;
    at: string | null;
};

type Props = {
    endpoints: Endpoint[];
    availableEvents: string[];
    recentDeliveries: Delivery[];
};

export default function AdminWebhooks({
    endpoints,
    availableEvents,
    recentDeliveries,
}: Props) {
    const form = useForm<{ url: string; events: string[] }>({
        url: '',
        events: [],
    });

    const toggleEvent = (ev: string) => {
        form.setData(
            'events',
            form.data.events.includes(ev)
                ? form.data.events.filter((e) => e !== ev)
                : [...form.data.events, ev],
        );
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(store().url, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <>
            <Head title="Webhooks" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Webhooks
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Deliver platform events to your systems. Payloads are
                        signed and delivery is logged.
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-5 shadow-sm"
                >
                    <div className="grid gap-1.5">
                        <Label htmlFor="url">Endpoint URL</Label>
                        <Input
                            id="url"
                            placeholder="https://example.com/webhooks/bloom"
                            value={form.data.url}
                            onChange={(e) =>
                                form.setData('url', e.target.value)
                            }
                        />
                        <InputError message={form.errors.url} />
                    </div>
                    <div>
                        <Label>Events</Label>
                        <div className="mt-2 flex flex-wrap gap-2">
                            {availableEvents.map((ev) => (
                                <button
                                    key={ev}
                                    type="button"
                                    onClick={() => toggleEvent(ev)}
                                    className={`rounded-full px-3 py-1 font-mono text-xs transition ${
                                        form.data.events.includes(ev)
                                            ? 'bg-emerald-600 text-white'
                                            : 'bg-muted text-muted-foreground hover:text-foreground'
                                    }`}
                                >
                                    {ev}
                                </button>
                            ))}
                        </div>
                        <InputError message={form.errors.events} />
                    </div>
                    <div>
                        <Button type="submit" disabled={form.processing}>
                            Add endpoint
                        </Button>
                    </div>
                </form>

                {endpoints.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-border py-12 text-center">
                        <Webhook className="size-6 text-muted-foreground" />
                        <p className="text-sm text-muted-foreground">
                            No endpoints yet.
                        </p>
                    </div>
                ) : (
                    <div className="flex flex-col gap-3">
                        {endpoints.map((e) => (
                            <div
                                key={e.id}
                                className="flex items-center justify-between gap-4 rounded-2xl border border-border bg-card p-4 shadow-sm"
                            >
                                <div className="min-w-0">
                                    <div className="truncate font-mono text-sm font-medium">
                                        {e.url}
                                    </div>
                                    <div className="mt-1 flex flex-wrap gap-1">
                                        {e.events.map((ev) => (
                                            <span
                                                key={ev}
                                                className="rounded bg-muted px-1.5 py-0.5 text-[10px] text-muted-foreground"
                                            >
                                                {ev}
                                            </span>
                                        ))}
                                    </div>
                                </div>
                                <div className="flex shrink-0 items-center gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            router.post(
                                                ping(e.id).url,
                                                {},
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        <Send className="size-3.5" />
                                        Ping
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        onClick={() =>
                                            router.delete(destroy(e.id).url, {
                                                preserveScroll: true,
                                            })
                                        }
                                    >
                                        <Trash2 className="size-4 text-destructive" />
                                    </Button>
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                {recentDeliveries.length > 0 && (
                    <div>
                        <h2 className="mb-3 text-sm font-medium">
                            Recent deliveries
                        </h2>
                        <div className="overflow-hidden rounded-2xl border border-border bg-card">
                            <table className="w-full text-sm">
                                <tbody className="divide-y divide-border">
                                    {recentDeliveries.map((d) => (
                                        <tr key={d.id}>
                                            <td className="px-4 py-2.5 font-mono">
                                                {d.event}
                                            </td>
                                            <td className="px-4 py-2.5">
                                                <span
                                                    className={`rounded-full px-2 py-0.5 text-xs font-medium ${
                                                        d.status === 'delivered'
                                                            ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'
                                                            : 'bg-red-500/15 text-red-600 dark:text-red-400'
                                                    }`}
                                                >
                                                    {d.status}
                                                    {d.response_code
                                                        ? ` · ${d.response_code}`
                                                        : ''}
                                                </span>
                                            </td>
                                            <td className="px-4 py-2.5 text-right text-muted-foreground">
                                                {d.at}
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
