import { Head, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, Clock, Save, Send, Sparkles } from 'lucide-react';
import { useMemo, useState } from 'react';
import { AiCopyDrawer } from '@/components/ai-copy-drawer';
import InputError from '@/components/input-error';
import { index, store } from '@/routes/tenant/broadcasts';

type BroadcastAction = 'send' | 'schedule' | 'draft';

type Segment = { id: number | null; name: string; count: number };

type CampaignOption = { id: number; title: string };

type Props = {
    segments: Segment[];
    mergeTags: string[];
    aiAvailable?: boolean;
    campaigns?: CampaignOption[];
};

type SharedProps = {
    tenant: {
        name: string;
        branding: { primary_color: string; logo_url: string | null };
    };
};

const controlClass =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-ring';

/** Local preview of the {{ tag }} substitution the server performs per donor. */
function renderPreview(text: string, org: string): string {
    return text
        .replace(/\{\{\s*first_name\s*\}\}/g, 'Alex')
        .replace(/\{\{\s*donor_name\s*\}\}/g, 'Alex Rivera')
        .replace(/\{\{\s*organization\s*\}\}/g, org);
}

export default function BroadcastsCreate({
    segments,
    mergeTags,
    aiAvailable = false,
    campaigns = [],
}: Props) {
    const { tenant } = usePage<SharedProps>().props;
    const brand = tenant.branding.primary_color;
    const [aiOpen, setAiOpen] = useState(false);

    const form = useForm({
        name: '',
        subject: '',
        body: '',
        segment_id: '' as string,
        action: 'send' as BroadcastAction,
        scheduled_at: '',
    });
    const { data, setData, errors, processing } = form;

    const audience = useMemo(
        () =>
            segments.find(
                (s) => String(s.id ?? '') === String(data.segment_id),
            ) ?? segments[0],
        [segments, data.segment_id],
    );

    const submit = (e: React.FormEvent, chosen: BroadcastAction) => {
        e.preventDefault();
        form.transform((d) => ({ ...d, action: chosen }));
        form.post(store().url);
    };

    return (
        <>
            <Head title="New broadcast" />

            <div className="flex flex-col gap-6">
                <div>
                    <a
                        href={index().url}
                        className="mb-2 inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to broadcasts
                    </a>
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h1 className="text-2xl font-semibold tracking-tight">
                            New broadcast
                        </h1>
                        {aiAvailable && (
                            <button
                                type="button"
                                onClick={() => setAiOpen(true)}
                                className="inline-flex h-9 items-center gap-2 rounded-full border border-input px-4 text-sm font-medium hover:bg-muted"
                            >
                                <Sparkles className="size-4 text-primary" />
                                Write with AI
                            </button>
                        )}
                    </div>
                </div>

                <div className="grid gap-6 lg:grid-cols-[1fr_380px]">
                    {/* Composer */}
                    <form className="flex flex-col gap-5 rounded-2xl border border-border bg-card p-6 shadow-sm">
                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Internal name
                            </label>
                            <input
                                className={controlClass}
                                placeholder="e.g. March newsletter"
                                value={data.name}
                                onChange={(e) =>
                                    setData('name', e.target.value)
                                }
                            />
                            <InputError message={errors.name} />
                        </div>

                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Audience
                            </label>
                            <select
                                className={controlClass}
                                value={data.segment_id}
                                onChange={(e) =>
                                    setData('segment_id', e.target.value)
                                }
                            >
                                {segments.map((s) => (
                                    <option
                                        key={s.id ?? 'all'}
                                        value={s.id ?? ''}
                                    >
                                        {s.name} ({s.count})
                                    </option>
                                ))}
                            </select>
                            <p className="text-xs text-muted-foreground">
                                {audience?.count ?? 0} contactable donor
                                {audience?.count === 1 ? '' : 's'} · opted-out
                                donors are always excluded.
                            </p>
                        </div>

                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Subject
                            </label>
                            <input
                                className={controlClass}
                                placeholder="A subject your donors will open"
                                value={data.subject}
                                onChange={(e) =>
                                    setData('subject', e.target.value)
                                }
                            />
                            <InputError message={errors.subject} />
                        </div>

                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Message
                            </label>
                            <textarea
                                rows={10}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                                placeholder="Hi {{ first_name }}, …"
                                value={data.body}
                                onChange={(e) =>
                                    setData('body', e.target.value)
                                }
                            />
                            <InputError message={errors.body} />
                            <p className="text-xs text-muted-foreground">
                                Merge tags:{' '}
                                {mergeTags.map((t) => (
                                    <code
                                        key={t}
                                        className="mr-1 rounded bg-muted px-1 py-0.5 text-[11px]"
                                    >{`{{ ${t} }}`}</code>
                                ))}
                            </p>
                        </div>

                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Schedule for later{' '}
                                <span className="text-muted-foreground">
                                    (optional)
                                </span>
                            </label>
                            <input
                                type="datetime-local"
                                className={controlClass}
                                value={data.scheduled_at}
                                onChange={(e) => {
                                    setData('scheduled_at', e.target.value);
                                }}
                            />
                            <InputError message={errors.scheduled_at} />
                        </div>

                        <div className="flex flex-wrap gap-3 border-t border-border pt-4">
                            <button
                                type="submit"
                                disabled={processing}
                                onClick={(e) =>
                                    submit(
                                        e,
                                        data.scheduled_at ? 'schedule' : 'send',
                                    )
                                }
                                className="inline-flex h-10 items-center gap-2 rounded-full px-6 text-sm font-semibold text-white shadow-sm disabled:opacity-60"
                                style={{ background: brand }}
                            >
                                {data.scheduled_at ? (
                                    <>
                                        <Clock className="size-4" />
                                        Schedule
                                    </>
                                ) : (
                                    <>
                                        <Send className="size-4" />
                                        Send now
                                    </>
                                )}
                            </button>
                            <button
                                type="submit"
                                disabled={processing}
                                onClick={(e) => submit(e, 'draft')}
                                className="inline-flex h-10 items-center gap-2 rounded-full border border-input px-5 text-sm font-medium hover:bg-muted disabled:opacity-60"
                            >
                                <Save className="size-4" />
                                Save draft
                            </button>
                        </div>
                    </form>

                    {/* Live preview */}
                    <div className="lg:sticky lg:top-6 lg:self-start">
                        <p className="mb-2 text-xs font-medium tracking-wide text-muted-foreground uppercase">
                            Preview
                        </p>
                        <div className="overflow-hidden rounded-2xl border border-border bg-white shadow-sm dark:bg-neutral-900">
                            <div
                                className="flex items-center px-5 py-4"
                                style={{ background: brand }}
                            >
                                {tenant.branding.logo_url ? (
                                    <img
                                        src={tenant.branding.logo_url}
                                        alt=""
                                        className="max-h-8"
                                    />
                                ) : (
                                    <span className="font-bold text-white">
                                        {tenant.name}
                                    </span>
                                )}
                            </div>
                            <div className="px-5 py-4">
                                <p className="text-sm font-semibold text-neutral-900 dark:text-neutral-100">
                                    {renderPreview(data.subject, tenant.name) ||
                                        'Your subject line'}
                                </p>
                                <div className="mt-3 text-sm whitespace-pre-line text-neutral-700 dark:text-neutral-300">
                                    {renderPreview(data.body, tenant.name) ||
                                        'Your message will appear here.'}
                                </div>
                            </div>
                            <div className="border-t border-neutral-200 px-5 py-3 text-[11px] text-neutral-400 dark:border-neutral-800">
                                Sent by {tenant.name} · Unsubscribe
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <AiCopyDrawer
                open={aiOpen}
                onClose={() => setAiOpen(false)}
                campaigns={campaigns}
                onInsert={({ subject, body }) => {
                    if (subject) {
                        setData('subject', subject);
                    }

                    if (body) {
                        setData('body', body);
                    }
                }}
            />
        </>
    );
}
