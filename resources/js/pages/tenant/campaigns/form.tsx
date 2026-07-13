import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    Check,
    ChevronDown,
    HeartHandshake,
    ImagePlus,
    Megaphone,
    Plus,
    Sparkles,
    Trash2,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { AiCampaignDrawer } from '@/components/ai-campaign-drawer';
import { AiCoachDrawer } from '@/components/ai-coach-drawer';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import {
    autosave,
    image as uploadImage,
    index,
    store,
    update,
} from '@/routes/tenant/campaigns';
import { destroy as removeImage } from '@/routes/tenant/campaigns/image';
import {
    destroy as destroyUpdate,
    store as storeUpdate,
} from '@/routes/tenant/campaigns/updates';

/** Red asterisk marking a required field. */
function Req() {
    return (
        <span className="text-destructive" aria-hidden="true">
            {' '}
            *
        </span>
    );
}

/** A collapsible optional section, so the page stays short by default. */
function Fold({
    title,
    description,
    defaultOpen = false,
    children,
}: {
    title: string;
    description?: string;
    defaultOpen?: boolean;
    children: React.ReactNode;
}) {
    return (
        <details
            open={defaultOpen}
            className="group rounded-2xl border border-border bg-card shadow-sm [&_summary::-webkit-details-marker]:hidden"
        >
            <summary className="flex cursor-pointer list-none items-center justify-between gap-3 p-6">
                <div>
                    <h2 className="font-medium">{title}</h2>
                    {description && (
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
                <ChevronDown className="size-4 shrink-0 text-muted-foreground transition-transform group-open:rotate-180" />
            </summary>
            <div className="flex flex-col gap-4 border-t border-border p-6">
                {children}
            </div>
        </details>
    );
}

const REQUIRED_LABELS: Record<string, string> = {
    title: 'Title',
    goal_amount: 'Goal amount',
    currency: 'Currency',
    status: 'Status',
};

const TEMPLATES = [
    {
        id: 'classic',
        label: 'Classic',
        hint: 'Title, then a wide cover image.',
    },
    {
        id: 'hero',
        label: 'Hero',
        hint: 'Full-bleed cover with overlaid title.',
    },
    { id: 'minimal', label: 'Minimal', hint: 'Clean, centered, text-forward.' },
    { id: 'story', label: 'Story', hint: 'Big image first, long-form story.' },
];

type FaqItem = { question: string; answer: string };

type ExistingCampaign = {
    id: number;
    title: string;
    slug: string;
    summary: string | null;
    story: string | null;
    goal_amount: number;
    currency: string;
    status: string;
    template: string;
    meta_title: string | null;
    meta_description: string | null;
    image_url: string | null;
    scheduled_for: string | null;
    faq: FaqItem[];
    deadline: string | null;
};

type CampaignUpdate = {
    id: number;
    title: string;
    body: string;
    posted_at: string;
};

type Props = {
    campaign: ExistingCampaign | null;
    updates?: CampaignUpdate[];
    aiAvailable?: boolean;
};

type SharedProps = {
    tenant: {
        name: string;
        branding: { primary_color: string; logo_url: string | null };
    } | null;
};

const controlClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring';

const STATUSES = [
    { value: 'draft', label: 'Draft' },
    { value: 'active', label: 'Active' },
    { value: 'paused', label: 'Paused' },
    { value: 'completed', label: 'Completed' },
];

const statusStyles: Record<string, string> = {
    active: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
    draft: 'bg-muted text-muted-foreground',
    paused: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
    completed: 'bg-blue-500/15 text-blue-600 dark:text-blue-400',
};

function money(dollars: number, currency: string): string {
    try {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency,
            maximumFractionDigits: 0,
        }).format(dollars);
    } catch {
        return `${currency} ${dollars}`;
    }
}

/** A tiny layout thumbnail for the template picker. */
function TemplateThumb({ id, brand }: { id: string; brand: string }) {
    const bar = (
        <div
            className="h-1 rounded-full"
            style={{ background: brand, width: '60%' }}
        />
    );
    const img = (
        <div className="rounded" style={{ background: `${brand}33` }} />
    );

    return (
        <div className="aspect-[16/9] w-full rounded-md border border-border bg-background p-1.5">
            {id === 'hero' && (
                <div className="relative size-full overflow-hidden rounded">
                    <div
                        className="size-full"
                        style={{ background: `${brand}55` }}
                    />
                    <div className="absolute bottom-1 left-1 h-1 w-1/2 rounded-full bg-white/90" />
                </div>
            )}
            {id === 'classic' && (
                <div className="flex size-full flex-col gap-1">
                    {bar}
                    <div
                        className="flex-1"
                        style={{ background: `${brand}33` }}
                    />
                </div>
            )}
            {id === 'minimal' && (
                <div className="flex size-full flex-col items-center justify-center gap-1">
                    <div
                        className="h-1 w-1/2 rounded-full"
                        style={{ background: brand }}
                    />
                    <div className="h-0.5 w-1/3 rounded-full bg-muted-foreground/40" />
                </div>
            )}
            {id === 'story' && (
                <div className="flex size-full flex-col gap-1">
                    <div
                        className="h-1/2 rounded"
                        style={{ background: `${brand}44` }}
                    />
                    {bar}
                    <div className="h-0.5 w-full rounded-full bg-muted-foreground/30" />
                </div>
            )}
            {!['hero', 'classic', 'minimal', 'story'].includes(id) && img}
        </div>
    );
}

export default function CampaignForm({
    campaign,
    updates = [],
    aiAvailable = false,
}: Props) {
    const [aiOpen, setAiOpen] = useState(false);
    const [coachOpen, setCoachOpen] = useState(false);
    const editing = campaign !== null;
    const { tenant } = usePage<SharedProps>().props;
    const brand = tenant?.branding.primary_color ?? '#10b981';

    const updateForm = useForm({ title: '', body: '' });
    const postUpdate = (e: React.FormEvent) => {
        e.preventDefault();

        if (!campaign) {
            return;
        }

        updateForm.post(storeUpdate(campaign.id).url, {
            preserveScroll: true,
            onSuccess: () => updateForm.reset(),
        });
    };
    const deleteUpdate = (id: number) => {
        if (!campaign) {
            return;
        }

        router.delete(destroyUpdate([campaign.id, id]).url, {
            preserveScroll: true,
        });
    };

    const form = useForm<{
        title: string;
        summary: string;
        story: string;
        goal_amount: string;
        currency: string;
        status: string;
        template: string;
        meta_title: string;
        meta_description: string;
        image: File | null;
        scheduled_for: string;
        faq: FaqItem[];
        deadline: string;
    }>({
        title: campaign?.title ?? '',
        summary: campaign?.summary ?? '',
        story: campaign?.story ?? '',
        goal_amount: campaign ? String(campaign.goal_amount) : '',
        currency: campaign?.currency ?? 'USD',
        status: campaign?.status ?? 'draft',
        template: campaign?.template ?? 'classic',
        meta_title: campaign?.meta_title ?? '',
        meta_description: campaign?.meta_description ?? '',
        image: null,
        scheduled_for: campaign?.scheduled_for ?? '',
        faq: campaign?.faq ?? [],
        deadline: campaign?.deadline ?? '',
    });

    // The cover image shown in the live preview (saved URL, or a locally chosen
    // file before upload).
    const [coverPreview, setCoverPreview] = useState<string | null>(
        campaign?.image_url ?? null,
    );

    // Handle a chosen cover image: upload immediately in edit mode; hold in the
    // form for the create submission otherwise.
    const onPickImage = (file: File | null) => {
        if (!file) {
            return;
        }

        setCoverPreview(URL.createObjectURL(file));

        if (editing && campaign) {
            const data = new FormData();
            data.append('image', file);
            router.post(uploadImage(campaign.id).url, data, {
                preserveScroll: true,
            });
        } else {
            form.setData('image', file);
        }
    };

    const clearImage = () => {
        setCoverPreview(null);
        form.setData('image', null);

        if (editing && campaign) {
            router.delete(removeImage(campaign.id).url, {
                preserveScroll: true,
            });
        }
    };

    const { data, setData, errors, processing } = form;
    const goal = Math.max(0, parseFloat(data.goal_amount || '0'));

    // Real-time client validation for the required fields.
    const [touched, setTouched] = useState<Record<string, boolean>>({});
    const [submitAttempted, setSubmitAttempted] = useState(false);
    const touch = (field: string) =>
        setTouched((t) => ({ ...t, [field]: true }));

    const goalNum = parseFloat(data.goal_amount);
    const clientErrors: Record<string, string | undefined> = {
        title:
            data.title.trim() === ''
                ? 'A campaign title is required.'
                : undefined,
        goal_amount:
            data.goal_amount.trim() === ''
                ? 'Set a fundraising goal.'
                : Number.isNaN(goalNum) || goalNum <= 0
                  ? 'Enter an amount greater than 0.'
                  : undefined,
        currency:
            data.currency.trim().length !== 3
                ? 'Use a 3-letter code, e.g. USD.'
                : undefined,
        status: data.status.trim() === '' ? 'Choose a status.' : undefined,
    };
    const missing = Object.keys(clientErrors).filter((k) => clientErrors[k]);
    const requiredValid = missing.length === 0;
    // Show a client error only once the field is touched or a save was attempted;
    // a server error always shows.
    const errFor = (field: string): string | undefined =>
        (touched[field] || submitAttempted ? clientErrors[field] : undefined) ??
        (errors as Record<string, string>)[field];

    // Autosave (edit mode): debounced PATCH that keeps the editor in place.
    const [saveState, setSaveState] = useState<'idle' | 'saving' | 'saved'>(
        'idle',
    );
    const skipFirst = useRef(true);
    useEffect(() => {
        if (!editing || !campaign) {
            return;
        }

        if (skipFirst.current) {
            skipFirst.current = false;

            return;
        }

        setSaveState('saving');
        const t = setTimeout(() => {
            router.patch(
                autosave(campaign.id).url,
                { ...data },
                {
                    preserveScroll: true,
                    preserveState: true,
                    onSuccess: () => setSaveState('saved'),
                    onError: () => setSaveState('idle'),
                },
            );
        }, 1200);

        return () => clearTimeout(t);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [
        data.title,
        data.summary,
        data.story,
        data.goal_amount,
        data.currency,
        data.status,
        data.template,
        data.meta_title,
        data.meta_description,
        data.scheduled_for,
        data.deadline,
        JSON.stringify(data.faq),
    ]);

    const addFaq = () =>
        setData('faq', [...data.faq, { question: '', answer: '' }]);
    const updateFaq = (i: number, key: keyof FaqItem, value: string) =>
        setData(
            'faq',
            data.faq.map((f, idx) => (idx === i ? { ...f, [key]: value } : f)),
        );
    const removeFaq = (i: number) =>
        setData(
            'faq',
            data.faq.filter((_, idx) => idx !== i),
        );

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        setSubmitAttempted(true);

        if (!requiredValid) {
            return;
        }

        if (editing && campaign) {
            form.put(update(campaign.id).url);
        } else {
            // forceFormData so an optional cover image is sent with the create.
            form.post(store().url, { forceFormData: true });
        }
    };

    return (
        <>
            <Head
                title={editing ? `Edit ${campaign?.title}` : 'New campaign'}
            />

            <div className="mx-auto flex max-w-6xl flex-col gap-6">
                <Link
                    href={index()}
                    className="flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    Back to campaigns
                </Link>

                <div className="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {editing ? 'Edit campaign' : 'New campaign'}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {editing
                                ? 'Update your campaign — the preview shows how donors will see it.'
                                : 'Set up a fundraising page. The preview updates as you type.'}{' '}
                            Fields marked{' '}
                            <span className="text-destructive">*</span> are
                            required.
                        </p>
                    </div>
                    {editing && saveState !== 'idle' && (
                        <span className="flex items-center gap-1.5 rounded-full bg-muted px-3 py-1 text-xs font-medium text-muted-foreground">
                            {saveState === 'saving' ? (
                                <>
                                    <span className="size-2 animate-pulse rounded-full bg-amber-500" />
                                    Saving…
                                </>
                            ) : (
                                <>
                                    <Check className="size-3.5 text-emerald-500" />
                                    Saved
                                </>
                            )}
                        </span>
                    )}
                </div>

                <div className="grid gap-8 lg:grid-cols-[1fr_380px]">
                    {/* Editor */}
                    <form onSubmit={submit} className="flex flex-col gap-8">
                        <section className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                            {aiAvailable && (
                                <div className="flex flex-wrap justify-end gap-2">
                                    {editing && (
                                        <button
                                            type="button"
                                            onClick={() => setCoachOpen(true)}
                                            className="inline-flex h-9 items-center gap-1.5 rounded-full border border-primary/30 bg-primary/5 px-4 text-sm font-medium text-primary hover:bg-primary/10"
                                        >
                                            <Sparkles className="size-4" />
                                            AI Coach
                                        </button>
                                    )}
                                    <button
                                        type="button"
                                        onClick={() => setAiOpen(true)}
                                        className="inline-flex h-9 items-center gap-1.5 rounded-full border border-primary/30 bg-primary/5 px-4 text-sm font-medium text-primary hover:bg-primary/10"
                                    >
                                        <Sparkles className="size-4" />
                                        Draft with AI
                                    </button>
                                </div>
                            )}
                            <div className="grid gap-2">
                                <Label htmlFor="title">
                                    Title
                                    <Req />
                                </Label>
                                <Input
                                    id="title"
                                    value={data.title}
                                    onChange={(e) =>
                                        setData('title', e.target.value)
                                    }
                                    onBlur={() => touch('title')}
                                    aria-invalid={!!errFor('title')}
                                    placeholder="Clean Water for Rural Schools"
                                />
                                <InputError message={errFor('title')} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="summary">Short summary</Label>
                                <Input
                                    id="summary"
                                    value={data.summary}
                                    onChange={(e) =>
                                        setData('summary', e.target.value)
                                    }
                                    placeholder="One line that appears on the campaign card."
                                />
                                <InputError message={errors.summary} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="story">Story</Label>
                                <textarea
                                    id="story"
                                    className={`${controlClass} h-40 py-2`}
                                    value={data.story}
                                    onChange={(e) =>
                                        setData('story', e.target.value)
                                    }
                                    placeholder="Tell donors why this campaign matters…"
                                />
                                <InputError message={errors.story} />
                            </div>
                        </section>

                        {/* Cover image + page template */}
                        <Fold
                            title="Cover image &amp; template"
                            description="Upload a hero image and choose how the public page looks."
                        >
                            {/* Image uploader */}
                            <div className="flex flex-wrap items-center gap-4">
                                <div className="flex h-24 w-40 items-center justify-center overflow-hidden rounded-xl border border-border bg-muted">
                                    {coverPreview ? (
                                        <img
                                            src={coverPreview}
                                            alt="Cover preview"
                                            className="size-full object-cover"
                                        />
                                    ) : (
                                        <ImagePlus className="size-6 text-muted-foreground" />
                                    )}
                                </div>
                                <div className="flex flex-col gap-2">
                                    <label
                                        className={cn(
                                            'inline-flex h-9 cursor-pointer items-center rounded-md border border-input px-3 text-sm font-medium hover:bg-muted',
                                        )}
                                    >
                                        {coverPreview
                                            ? 'Replace image'
                                            : 'Upload image'}
                                        <input
                                            type="file"
                                            accept="image/png,image/jpeg,image/webp"
                                            className="hidden"
                                            onChange={(e) =>
                                                onPickImage(
                                                    e.target.files?.[0] ?? null,
                                                )
                                            }
                                        />
                                    </label>
                                    {coverPreview && (
                                        <button
                                            type="button"
                                            onClick={clearImage}
                                            className="text-left text-xs text-muted-foreground hover:text-destructive"
                                        >
                                            Remove image
                                        </button>
                                    )}
                                    <span className="text-xs text-muted-foreground">
                                        JPG, PNG or WebP · up to 4 MB
                                    </span>
                                </div>
                            </div>
                            <InputError message={errors.image} />

                            {/* Template picker */}
                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                {TEMPLATES.map((t) => (
                                    <button
                                        key={t.id}
                                        type="button"
                                        onClick={() =>
                                            setData('template', t.id)
                                        }
                                        className={cn(
                                            'flex flex-col gap-2 rounded-xl border p-3 text-left transition',
                                            data.template === t.id
                                                ? 'border-emerald-500 ring-1 ring-emerald-500'
                                                : 'border-border hover:border-foreground/30',
                                        )}
                                    >
                                        <TemplateThumb
                                            id={t.id}
                                            brand={brand}
                                        />
                                        <div>
                                            <div className="text-sm font-medium">
                                                {t.label}
                                            </div>
                                            <div className="text-[11px] leading-tight text-muted-foreground">
                                                {t.hint}
                                            </div>
                                        </div>
                                    </button>
                                ))}
                            </div>
                        </Fold>

                        <section className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                            <h2 className="font-medium">Goal &amp; schedule</h2>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="goal_amount">
                                        Goal amount
                                        <Req />
                                    </Label>
                                    <div className="relative">
                                        <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-muted-foreground">
                                            $
                                        </span>
                                        <Input
                                            id="goal_amount"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            className="pl-7"
                                            value={data.goal_amount}
                                            onChange={(e) =>
                                                setData(
                                                    'goal_amount',
                                                    e.target.value,
                                                )
                                            }
                                            onBlur={() => touch('goal_amount')}
                                            aria-invalid={
                                                !!errFor('goal_amount')
                                            }
                                            placeholder="10000"
                                        />
                                    </div>
                                    <InputError
                                        message={errFor('goal_amount')}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="currency">
                                        Currency
                                        <Req />
                                    </Label>
                                    <Input
                                        id="currency"
                                        maxLength={3}
                                        className="uppercase"
                                        value={data.currency}
                                        onChange={(e) =>
                                            setData(
                                                'currency',
                                                e.target.value.toUpperCase(),
                                            )
                                        }
                                        onBlur={() => touch('currency')}
                                        aria-invalid={!!errFor('currency')}
                                    />
                                    <InputError message={errFor('currency')} />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="status">
                                        Status
                                        <Req />
                                    </Label>
                                    <select
                                        id="status"
                                        className={controlClass}
                                        value={data.status}
                                        onChange={(e) =>
                                            setData('status', e.target.value)
                                        }
                                        onBlur={() => touch('status')}
                                    >
                                        {STATUSES.map((s) => (
                                            <option
                                                key={s.value}
                                                value={s.value}
                                            >
                                                {s.label}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errFor('status')} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="deadline">
                                        Deadline{' '}
                                        <span className="text-muted-foreground">
                                            (optional)
                                        </span>
                                    </Label>
                                    <Input
                                        id="deadline"
                                        type="date"
                                        value={data.deadline}
                                        onChange={(e) =>
                                            setData('deadline', e.target.value)
                                        }
                                    />
                                    <InputError message={errors.deadline} />
                                </div>
                            </div>

                            {data.status === 'draft' && (
                                <div className="grid gap-2 rounded-xl border border-dashed border-border p-4">
                                    <Label htmlFor="scheduled_for">
                                        Schedule publish{' '}
                                        <span className="text-muted-foreground">
                                            (optional)
                                        </span>
                                    </Label>
                                    <Input
                                        id="scheduled_for"
                                        type="datetime-local"
                                        value={data.scheduled_for}
                                        onChange={(e) =>
                                            setData(
                                                'scheduled_for',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        This draft goes live automatically at
                                        the chosen time.
                                    </p>
                                    <InputError
                                        message={errors.scheduled_for}
                                    />
                                </div>
                            )}
                        </section>

                        {/* FAQ */}
                        <Fold
                            title="FAQ"
                            description="Answer common questions donors ask — shown as an accordion on your page."
                        >
                            <div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={addFaq}
                                >
                                    <Plus className="size-3.5" />
                                    Add question
                                </Button>
                            </div>
                            {data.faq.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No questions yet — add one above.
                                </p>
                            ) : (
                                <div className="flex flex-col gap-3">
                                    {data.faq.map((item, i) => (
                                        <div
                                            key={i}
                                            className="flex flex-col gap-2 rounded-xl border border-border p-4"
                                        >
                                            <div className="flex items-center gap-2">
                                                <Input
                                                    placeholder="Question"
                                                    value={item.question}
                                                    onChange={(e) =>
                                                        updateFaq(
                                                            i,
                                                            'question',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() => removeFaq(i)}
                                                    title="Remove"
                                                >
                                                    <Trash2 className="size-4 text-destructive" />
                                                </Button>
                                            </div>
                                            <textarea
                                                className={`${controlClass} h-16 py-2`}
                                                placeholder="Answer"
                                                value={item.answer}
                                                onChange={(e) =>
                                                    updateFaq(
                                                        i,
                                                        'answer',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                    ))}
                                </div>
                            )}
                        </Fold>

                        {/* SEO */}
                        <Fold
                            title="Search engine optimization"
                            description="Control how this campaign appears in search and social shares."
                        >
                            <div className="rounded-xl border border-border bg-muted/30 p-4">
                                <p className="truncate text-xs text-emerald-700 dark:text-emerald-400">
                                    {campaign
                                        ? `${window.location.host}/c/${campaign.slug}`
                                        : `${window.location.host}/c/your-campaign`}
                                </p>
                                <p className="truncate text-lg text-[#1a0dab] dark:text-[#8ab4f8]">
                                    {data.meta_title ||
                                        data.title ||
                                        'Campaign title'}
                                </p>
                                <p className="line-clamp-2 text-sm text-muted-foreground">
                                    {data.meta_description ||
                                        data.summary ||
                                        'Add a meta description to control the search snippet.'}
                                </p>
                            </div>

                            <div className="flex flex-col gap-2">
                                <div className="flex items-center justify-between">
                                    <Label htmlFor="meta_title">
                                        Meta title
                                    </Label>
                                    <span
                                        className={cn(
                                            'text-xs',
                                            data.meta_title.length > 60
                                                ? 'text-destructive'
                                                : 'text-muted-foreground',
                                        )}
                                    >
                                        {data.meta_title.length}/60
                                    </span>
                                </div>
                                <Input
                                    id="meta_title"
                                    className={controlClass}
                                    placeholder={
                                        data.title || 'Defaults to the title'
                                    }
                                    value={data.meta_title}
                                    onChange={(e) =>
                                        setData('meta_title', e.target.value)
                                    }
                                />
                            </div>

                            <div className="flex flex-col gap-2">
                                <div className="flex items-center justify-between">
                                    <Label htmlFor="meta_description">
                                        Meta description
                                    </Label>
                                    <span
                                        className={cn(
                                            'text-xs',
                                            data.meta_description.length > 160
                                                ? 'text-destructive'
                                                : 'text-muted-foreground',
                                        )}
                                    >
                                        {data.meta_description.length}/160
                                    </span>
                                </div>
                                <textarea
                                    id="meta_description"
                                    className={`${controlClass} h-16 py-2`}
                                    placeholder="Defaults to the summary"
                                    value={data.meta_description}
                                    onChange={(e) =>
                                        setData(
                                            'meta_description',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                        </Fold>

                        <div className="flex flex-col gap-2">
                            <div className="flex items-center gap-3">
                                <Button
                                    type="submit"
                                    disabled={processing || !requiredValid}
                                >
                                    {editing
                                        ? 'Save changes'
                                        : 'Create campaign'}
                                </Button>
                                <Link href={index()}>
                                    <Button type="button" variant="ghost">
                                        Cancel
                                    </Button>
                                </Link>
                            </div>
                            {!requiredValid && (
                                <p className="text-xs text-muted-foreground">
                                    Still needed:{' '}
                                    <span className="font-medium text-foreground">
                                        {missing
                                            .map((k) => REQUIRED_LABELS[k] ?? k)
                                            .join(', ')}
                                    </span>
                                </p>
                            )}
                        </div>
                    </form>

                    {/* Live preview */}
                    <div className="lg:sticky lg:top-8 lg:self-start">
                        <div className="mb-2 text-xs font-medium text-muted-foreground">
                            Donor page preview
                        </div>
                        <div className="overflow-hidden rounded-2xl border border-border bg-background shadow-sm">
                            <div className="flex items-center gap-2 border-b border-border px-4 py-3">
                                {tenant?.branding.logo_url ? (
                                    <img
                                        src={tenant.branding.logo_url}
                                        alt=""
                                        className="size-6 rounded object-cover"
                                    />
                                ) : (
                                    <span
                                        className="flex size-6 items-center justify-center rounded text-xs font-semibold text-white"
                                        style={{ background: brand }}
                                    >
                                        {(tenant?.name ?? 'W')
                                            .charAt(0)
                                            .toUpperCase()}
                                    </span>
                                )}
                                <span className="text-sm font-semibold">
                                    {tenant?.name}
                                </span>
                            </div>

                            <div className="relative aspect-[16/8] w-full overflow-hidden">
                                {coverPreview ? (
                                    <img
                                        src={coverPreview}
                                        alt=""
                                        className="size-full object-cover"
                                    />
                                ) : (
                                    <div
                                        className="size-full"
                                        style={{
                                            background: `linear-gradient(135deg, ${brand}33, ${brand}14)`,
                                        }}
                                    />
                                )}
                                {/* Hero template overlays the title on the cover. */}
                                {data.template === 'hero' && (
                                    <div className="absolute inset-0 flex items-end bg-gradient-to-t from-black/60 to-transparent p-4">
                                        <span className="text-sm font-bold text-white">
                                            {data.title ||
                                                'Your campaign title'}
                                        </span>
                                    </div>
                                )}
                                <span className="absolute top-2 right-2 rounded-full bg-black/50 px-2 py-0.5 text-[10px] font-medium text-white capitalize">
                                    {data.template}
                                </span>
                            </div>

                            <div className="flex flex-col gap-4 p-5">
                                <div className="flex items-start justify-between gap-2">
                                    <h3 className="text-lg leading-tight font-bold">
                                        {data.title || 'Your campaign title'}
                                    </h3>
                                    <span
                                        className={`shrink-0 rounded-full px-2 py-0.5 text-xs font-medium capitalize ${
                                            statusStyles[data.status] ??
                                            statusStyles.draft
                                        }`}
                                    >
                                        {data.status}
                                    </span>
                                </div>
                                {data.summary && (
                                    <p className="-mt-2 text-sm text-muted-foreground">
                                        {data.summary}
                                    </p>
                                )}

                                <div>
                                    <div className="flex items-baseline justify-between text-sm">
                                        <span className="font-bold">
                                            {money(0, data.currency)}
                                        </span>
                                        <span className="text-muted-foreground">
                                            of {money(goal, data.currency)}
                                        </span>
                                    </div>
                                    <div className="mt-2 h-2 w-full overflow-hidden rounded-full bg-muted">
                                        <div
                                            className="h-full rounded-full"
                                            style={{
                                                width: '2%',
                                                background: brand,
                                            }}
                                        />
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    className="inline-flex h-10 items-center justify-center gap-2 rounded-md text-sm font-medium text-white"
                                    style={{ background: brand }}
                                >
                                    <HeartHandshake className="size-4" />
                                    Donate
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {editing && (
                    <section className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                        <div className="flex items-center gap-2">
                            <Megaphone className="size-4" />
                            <h2 className="font-medium">Campaign updates</h2>
                        </div>
                        <p className="-mt-2 text-sm text-muted-foreground">
                            Post progress to keep supporters engaged — shown as
                            a timeline on your donor page.
                        </p>

                        <form
                            onSubmit={postUpdate}
                            className="flex flex-col gap-3 rounded-xl border border-border p-4"
                        >
                            <Input
                                placeholder="Update title"
                                value={updateForm.data.title}
                                onChange={(e) =>
                                    updateForm.setData('title', e.target.value)
                                }
                            />
                            <InputError message={updateForm.errors.title} />
                            <textarea
                                className={`${controlClass} h-20 py-2`}
                                placeholder="Share what’s happened so far…"
                                value={updateForm.data.body}
                                onChange={(e) =>
                                    updateForm.setData('body', e.target.value)
                                }
                            />
                            <InputError message={updateForm.errors.body} />
                            <Button
                                type="submit"
                                size="sm"
                                className="self-start"
                                disabled={updateForm.processing}
                            >
                                Post update
                            </Button>
                        </form>

                        {updates.length > 0 && (
                            <ul className="flex flex-col gap-3">
                                {updates.map((u) => (
                                    <li
                                        key={u.id}
                                        className="flex items-start justify-between gap-3 rounded-xl border border-border p-4"
                                    >
                                        <div>
                                            <div className="text-xs text-muted-foreground">
                                                {new Date(
                                                    u.posted_at,
                                                ).toLocaleDateString()}
                                            </div>
                                            <div className="font-medium">
                                                {u.title}
                                            </div>
                                            <p className="mt-1 text-sm whitespace-pre-line text-muted-foreground">
                                                {u.body}
                                            </p>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            onClick={() => deleteUpdate(u.id)}
                                            title="Delete update"
                                        >
                                            <Trash2 className="size-4 text-destructive" />
                                        </Button>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                )}
            </div>

            <AiCampaignDrawer
                open={aiOpen}
                onClose={() => setAiOpen(false)}
                currentTitle={data.title}
                onInsert={(payload) => {
                    if (payload.title !== undefined) {
                        setData('title', payload.title);
                    }

                    if (payload.summary !== undefined) {
                        setData('summary', payload.summary);
                    }

                    if (payload.story !== undefined) {
                        setData('story', payload.story);
                    }
                }}
            />

            {campaign && (
                <AiCoachDrawer
                    open={coachOpen}
                    onClose={() => setCoachOpen(false)}
                    campaignId={campaign.id}
                />
            )}
        </>
    );
}
