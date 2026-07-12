import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Send, Trash2, Users } from 'lucide-react';
import { destroy, index, send } from '@/routes/tenant/broadcasts';

type Message = {
    name: string | null;
    to_address: string;
    status: string;
    sent_at: string | null;
};

type Campaign = {
    id: number;
    name: string;
    subject: string;
    body: string;
    status: string;
    segment: string | null;
    recipients_count: number;
    sent_count: number;
    estimated_recipients: number;
    scheduled_at: string | null;
    sent_at: string | null;
    is_sendable: boolean;
};

type Props = {
    campaign: Campaign;
    messages: Message[];
};

const statusStyles: Record<string, string> = {
    draft: 'bg-muted text-muted-foreground',
    scheduled: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
    sending: 'bg-sky-500/15 text-sky-600 dark:text-sky-400',
    sent: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
};

function when(iso: string | null): string {
    return iso ? new Date(iso).toLocaleString() : '—';
}

export default function BroadcastsShow({ campaign, messages }: Props) {
    const { flash } = usePage<{ flash: { status: string | null } }>().props;

    const sendNow = () => {
        if (
            confirm(
                `Send "${campaign.name}" to ${campaign.estimated_recipients} donors now?`,
            )
        ) {
            router.post(send(campaign.id).url);
        }
    };

    const remove = () => {
        if (confirm('Delete this broadcast?')) {
            router.delete(destroy(campaign.id).url);
        }
    };

    return (
        <>
            <Head title={campaign.name} />

            <div className="mx-auto flex max-w-3xl flex-col gap-6">
                <div>
                    <Link
                        href={index()}
                        className="mb-2 inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to broadcasts
                    </Link>
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {campaign.name}
                        </h1>
                        <span
                            className={`inline-block rounded-full px-2.5 py-0.5 text-xs font-medium capitalize ${statusStyles[campaign.status] ?? 'bg-muted'}`}
                        >
                            {campaign.status}
                        </span>
                    </div>
                </div>

                {flash.status && (
                    <div className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                        {flash.status}
                    </div>
                )}

                {/* Summary + actions */}
                <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <div className="grid gap-4 sm:grid-cols-3">
                        <Stat
                            label="Audience"
                            value={campaign.segment ?? 'All donors'}
                        />
                        <Stat
                            label={
                                campaign.status === 'sent'
                                    ? 'Delivered'
                                    : 'Recipients'
                            }
                            value={String(
                                campaign.status === 'sent'
                                    ? campaign.sent_count
                                    : campaign.estimated_recipients,
                            )}
                        />
                        <Stat
                            label={
                                campaign.status === 'scheduled'
                                    ? 'Scheduled'
                                    : campaign.status === 'sent'
                                      ? 'Sent'
                                      : 'Created'
                            }
                            value={when(
                                campaign.sent_at ?? campaign.scheduled_at,
                            )}
                        />
                    </div>

                    {campaign.is_sendable && (
                        <div className="flex flex-wrap gap-3 border-t border-border pt-4">
                            <button
                                type="button"
                                onClick={sendNow}
                                className="inline-flex h-10 items-center gap-2 rounded-full bg-primary px-6 text-sm font-semibold text-primary-foreground hover:opacity-90"
                            >
                                <Send className="size-4" />
                                {campaign.status === 'scheduled'
                                    ? 'Send now'
                                    : 'Send broadcast'}
                            </button>
                            <button
                                type="button"
                                onClick={remove}
                                className="inline-flex h-10 items-center gap-2 rounded-full border border-input px-5 text-sm font-medium text-muted-foreground hover:bg-muted"
                            >
                                <Trash2 className="size-4" />
                                Delete
                            </button>
                        </div>
                    )}
                </div>

                {/* Content */}
                <div className="rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <div className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                        Subject
                    </div>
                    <p className="mt-1 font-medium">{campaign.subject}</p>
                    <div className="mt-4 text-xs font-medium tracking-wide text-muted-foreground uppercase">
                        Message
                    </div>
                    <p className="mt-1 leading-relaxed whitespace-pre-line text-muted-foreground">
                        {campaign.body}
                    </p>
                </div>

                {/* Message log */}
                {messages.length > 0 && (
                    <div className="rounded-2xl border border-border bg-card p-6 shadow-sm">
                        <h2 className="mb-3 flex items-center gap-2 text-sm font-medium">
                            <Users className="size-4" />
                            Delivery log ({messages.length})
                        </h2>
                        <ul className="divide-y divide-border">
                            {messages.map((m, i) => (
                                <li
                                    key={i}
                                    className="flex items-center justify-between gap-3 py-2.5 text-sm"
                                >
                                    <span className="min-w-0">
                                        <span className="font-medium">
                                            {m.name ?? m.to_address}
                                        </span>
                                        <span className="ml-2 truncate text-xs text-muted-foreground">
                                            {m.to_address}
                                        </span>
                                    </span>
                                    <span
                                        className={`shrink-0 rounded-full px-2 py-0.5 text-xs font-medium capitalize ${m.status === 'sent' ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-red-500/15 text-red-600 dark:text-red-400'}`}
                                    >
                                        {m.status}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </div>
        </>
    );
}

function Stat({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <div className="text-xs text-muted-foreground">{label}</div>
            <div className="mt-0.5 font-semibold">{value}</div>
        </div>
    );
}
