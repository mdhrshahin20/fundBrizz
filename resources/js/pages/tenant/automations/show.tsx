import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, Clock, Plus, Trash2, Zap } from 'lucide-react';
import InputError from '@/components/input-error';
import { destroy, index, update } from '@/routes/tenant/automations';

type Step = {
    delay_hours: number;
    channel: string;
    subject: string;
    body: string;
};

type Automation = {
    id: number;
    name: string;
    trigger: string;
    trigger_label: string;
    enabled: boolean;
    conditions: Record<string, unknown> | null;
    steps: Step[];
};

type Message = {
    name: string | null;
    to_address: string;
    status: string;
    sent_at: string | null;
};

type Props = {
    automation: Automation;
    mergeTags: string[];
    messages: Message[];
    sentCount: number;
};

const controlClass =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-ring';

function delayLabel(hours: number): string {
    if (hours === 0) {
        return 'Immediately';
    }

    if (hours % 24 === 0) {
        const days = hours / 24;

        return `${days} day${days === 1 ? '' : 's'} later`;
    }

    return `${hours} hour${hours === 1 ? '' : 's'} later`;
}

export default function AutomationShow({
    automation,
    mergeTags,
    messages,
}: Props) {
    const { flash } = usePage<{ flash: { status: string | null } }>().props;

    const form = useForm({
        name: automation.name,
        enabled: automation.enabled,
        steps: automation.steps.map((s) => ({ ...s })),
    });
    const { data, setData, errors, processing } = form;

    const setStep = (i: number, patch: Partial<Step>) => {
        setData(
            'steps',
            data.steps.map((s, idx) => (idx === i ? { ...s, ...patch } : s)),
        );
    };

    const addStep = () => {
        setData('steps', [
            ...data.steps,
            { delay_hours: 72, channel: 'email', subject: '', body: '' },
        ]);
    };

    const removeStep = (i: number) => {
        setData(
            'steps',
            data.steps.filter((_, idx) => idx !== i),
        );
    };

    const save = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch(update(automation.id).url, { preserveScroll: true });
    };

    const remove = () => {
        if (confirm('Delete this automation?')) {
            router.delete(destroy(automation.id).url);
        }
    };

    // Field-level errors arrive dot-keyed, e.g. "steps.0.subject".
    const stepError = (i: number, field: keyof Step): string | undefined =>
        (errors as Record<string, string>)[`steps.${i}.${field}`];

    return (
        <>
            <Head title={automation.name} />

            <form
                onSubmit={save}
                className="mx-auto flex max-w-3xl flex-col gap-6"
            >
                <div>
                    <Link
                        href={index()}
                        className="mb-2 inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to automations
                    </Link>
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-2.5 py-1 text-xs font-medium text-primary">
                            <Zap className="size-3.5" />
                            {automation.trigger_label}
                        </span>
                    </div>
                </div>

                {flash.status && (
                    <div className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                        {flash.status}
                    </div>
                )}

                {/* Name + enable */}
                <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">Name</label>
                        <input
                            className={controlClass}
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                        />
                        <InputError message={errors.name} />
                    </div>

                    <label className="flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-border p-4">
                        <span>
                            <span className="text-sm font-medium">
                                {data.enabled
                                    ? 'Active'
                                    : 'Off — donors won’t be enrolled'}
                            </span>
                            <span className="block text-xs text-muted-foreground">
                                Turn on to start enrolling donors on this
                                trigger.
                            </span>
                        </span>
                        <input
                            type="checkbox"
                            checked={data.enabled}
                            onChange={(e) =>
                                setData('enabled', e.target.checked)
                            }
                            className="size-5 accent-primary"
                        />
                    </label>
                </div>

                {/* Steps */}
                <div className="flex flex-col gap-4">
                    <div className="flex items-center justify-between">
                        <h2 className="text-sm font-medium">Steps</h2>
                        <span className="text-xs text-muted-foreground">
                            Merge tags:{' '}
                            {mergeTags.map((t) => (
                                <code
                                    key={t}
                                    className="mr-1 rounded bg-muted px-1 py-0.5 text-[11px]"
                                >{`{{ ${t} }}`}</code>
                            ))}
                        </span>
                    </div>

                    {data.steps.map((step, i) => (
                        <div
                            key={i}
                            className="relative flex flex-col gap-3 rounded-2xl border border-border bg-card p-5 shadow-sm"
                        >
                            <div className="flex items-center justify-between">
                                <span className="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                                    <Clock className="size-3.5" />
                                    {delayLabel(step.delay_hours)}
                                </span>
                                {data.steps.length > 1 && (
                                    <button
                                        type="button"
                                        onClick={() => removeStep(i)}
                                        className="text-muted-foreground hover:text-red-600"
                                        aria-label="Remove step"
                                    >
                                        <Trash2 className="size-4" />
                                    </button>
                                )}
                            </div>

                            <div className="grid gap-1.5">
                                <label className="text-xs font-medium text-muted-foreground">
                                    Wait (hours after{' '}
                                    {i === 0 ? 'trigger' : 'previous step'})
                                </label>
                                <input
                                    type="number"
                                    min="0"
                                    className={`${controlClass} max-w-40`}
                                    value={step.delay_hours}
                                    onChange={(e) =>
                                        setStep(i, {
                                            delay_hours:
                                                parseInt(e.target.value, 10) ||
                                                0,
                                        })
                                    }
                                />
                                <InputError
                                    message={stepError(i, 'delay_hours')}
                                />
                            </div>

                            <div className="grid gap-1.5">
                                <label className="text-xs font-medium text-muted-foreground">
                                    Subject
                                </label>
                                <input
                                    className={controlClass}
                                    value={step.subject}
                                    onChange={(e) =>
                                        setStep(i, { subject: e.target.value })
                                    }
                                />
                                <InputError message={stepError(i, 'subject')} />
                            </div>

                            <div className="grid gap-1.5">
                                <label className="text-xs font-medium text-muted-foreground">
                                    Message
                                </label>
                                <textarea
                                    rows={5}
                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                                    value={step.body}
                                    onChange={(e) =>
                                        setStep(i, { body: e.target.value })
                                    }
                                />
                                <InputError message={stepError(i, 'body')} />
                            </div>
                        </div>
                    ))}

                    <button
                        type="button"
                        onClick={addStep}
                        className="inline-flex h-10 items-center justify-center gap-1.5 self-start rounded-full border border-dashed border-border px-4 text-sm font-medium text-muted-foreground hover:bg-muted"
                    >
                        <Plus className="size-4" />
                        Add step
                    </button>
                </div>

                <div className="flex flex-wrap gap-3 border-t border-border pt-4">
                    <button
                        type="submit"
                        disabled={processing}
                        className="inline-flex h-10 items-center rounded-full bg-primary px-6 text-sm font-semibold text-primary-foreground hover:opacity-90 disabled:opacity-60"
                    >
                        Save automation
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

                {/* Delivery log */}
                {messages.length > 0 && (
                    <div className="rounded-2xl border border-border bg-card p-6 shadow-sm">
                        <h2 className="mb-3 text-sm font-medium">
                            Recent sends ({messages.length})
                        </h2>
                        <ul className="divide-y divide-border">
                            {messages.map((m, i) => (
                                <li
                                    key={i}
                                    className="flex items-center justify-between gap-3 py-2.5 text-sm"
                                >
                                    <span className="min-w-0 truncate">
                                        <span className="font-medium">
                                            {m.name ?? m.to_address}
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
            </form>
        </>
    );
}
