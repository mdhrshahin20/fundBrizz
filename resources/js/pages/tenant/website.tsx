import { Head, useForm } from '@inertiajs/react';
import {
    Home as HomeIcon,
    MessageCircleQuestion,
    Plus,
    Search,
    Share2,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { update as websiteUpdate } from '@/routes/tenant/website';

type Faq = { question: string; answer: string };
type SocialLink = { platform: string; url: string };

type Props = {
    canManage: boolean;
    content: {
        headline: string;
        subheadline: string | null;
        cta_label: string;
        about_title: string | null;
        about_body: string | null;
        show_stats: boolean;
        show_featured: boolean;
        show_faq: boolean;
        featured_slug: string | null;
    };
    seo: {
        title: string;
        description: string;
        keywords: string;
        indexable: boolean;
        image: string | null;
    };
    faqs: Faq[];
    socialLinks: SocialLink[];
    platforms: string[];
    campaignOptions: { slug: string; title: string }[];
    homeUrl: string | null;
};

const controlClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring';
const areaClass =
    'w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring';

const TABS = [
    { key: 'content', label: 'Home page', icon: HomeIcon },
    { key: 'seo', label: 'SEO', icon: Search },
    { key: 'faq', label: 'FAQ & AEO', icon: MessageCircleQuestion },
    { key: 'social', label: 'Social', icon: Share2 },
] as const;

type TabKey = (typeof TABS)[number]['key'];

export default function Website({
    canManage,
    content,
    seo,
    faqs,
    socialLinks,
    platforms,
    campaignOptions,
    homeUrl,
}: Props) {
    const [tab, setTab] = useState<TabKey>('content');

    const form = useForm({
        home_headline: content.headline,
        home_subheadline: content.subheadline ?? '',
        home_cta_label: content.cta_label,
        home_about_title: content.about_title ?? '',
        home_about_body: content.about_body ?? '',
        home_show_stats: content.show_stats,
        home_show_featured: content.show_featured,
        home_show_faq: content.show_faq,
        home_featured_slug: content.featured_slug ?? '',
        seo_title: seo.title,
        seo_description: seo.description,
        seo_keywords: seo.keywords,
        seo_indexable: seo.indexable,
        faqs: faqs.length ? faqs : ([] as Faq[]),
        social_links: socialLinks.length ? socialLinks : ([] as SocialLink[]),
    });
    const { data, setData, errors, processing } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch(websiteUpdate().url, { preserveScroll: true });
    };

    const addFaq = () =>
        setData('faqs', [...data.faqs, { question: '', answer: '' }]);
    const setFaq = (i: number, patch: Partial<Faq>) =>
        setData(
            'faqs',
            data.faqs.map((f, j) => (i === j ? { ...f, ...patch } : f)),
        );
    const removeFaq = (i: number) =>
        setData(
            'faqs',
            data.faqs.filter((_, j) => j !== i),
        );

    const addSocial = () =>
        setData('social_links', [
            ...data.social_links,
            { platform: platforms[0], url: '' },
        ]);
    const setSocial = (i: number, patch: Partial<SocialLink>) =>
        setData(
            'social_links',
            data.social_links.map((s, j) => (i === j ? { ...s, ...patch } : s)),
        );
    const removeSocial = (i: number) =>
        setData(
            'social_links',
            data.social_links.filter((_, j) => j !== i),
        );

    return (
        <>
            <Head title="Website" />

            <div className="mx-auto flex max-w-4xl flex-col gap-6">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Website
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Customize your public home page, SEO, and
                            answer-engine content.
                        </p>
                    </div>
                    {homeUrl && (
                        <a
                            href={homeUrl}
                            target="_blank"
                            rel="noreferrer"
                            className="text-sm font-medium text-muted-foreground hover:text-foreground"
                        >
                            View site ↗
                        </a>
                    )}
                </div>

                <form onSubmit={submit} className="flex flex-col gap-6">
                    {/* Tabs */}
                    <nav className="flex flex-wrap gap-1 rounded-xl border border-border p-1">
                        {TABS.map((t) => (
                            <button
                                key={t.key}
                                type="button"
                                onClick={() => setTab(t.key)}
                                className={cn(
                                    'flex flex-1 items-center justify-center gap-2 rounded-lg px-3 py-2 text-sm transition-colors',
                                    tab === t.key
                                        ? 'bg-muted font-medium text-foreground'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                <t.icon className="size-4" />
                                {t.label}
                            </button>
                        ))}
                    </nav>

                    {tab === 'content' && (
                        <Card>
                            <Field
                                label="Hero headline"
                                error={errors.home_headline}
                            >
                                <input
                                    className={controlClass}
                                    value={data.home_headline}
                                    onChange={(e) =>
                                        setData('home_headline', e.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Hero subheadline"
                                error={errors.home_subheadline}
                            >
                                <textarea
                                    rows={2}
                                    className={areaClass}
                                    value={data.home_subheadline}
                                    onChange={(e) =>
                                        setData(
                                            'home_subheadline',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Donate button label"
                                error={errors.home_cta_label}
                            >
                                <input
                                    className={controlClass}
                                    value={data.home_cta_label}
                                    onChange={(e) =>
                                        setData(
                                            'home_cta_label',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="About title"
                                error={errors.home_about_title}
                            >
                                <input
                                    className={controlClass}
                                    value={data.home_about_title}
                                    onChange={(e) =>
                                        setData(
                                            'home_about_title',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="About us"
                                />
                            </Field>
                            <Field
                                label="About text"
                                error={errors.home_about_body}
                                hint="Shown as a section on your home page. Leave blank to hide."
                            >
                                <textarea
                                    rows={4}
                                    className={areaClass}
                                    value={data.home_about_body}
                                    onChange={(e) =>
                                        setData(
                                            'home_about_body',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Featured campaign"
                                error={errors.home_featured_slug}
                            >
                                <select
                                    className={controlClass}
                                    value={data.home_featured_slug}
                                    onChange={(e) =>
                                        setData(
                                            'home_featured_slug',
                                            e.target.value,
                                        )
                                    }
                                >
                                    <option value="">Automatic (latest)</option>
                                    {campaignOptions.map((c) => (
                                        <option key={c.slug} value={c.slug}>
                                            {c.title}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                            <div className="flex flex-col gap-2 pt-1">
                                <Toggle
                                    label="Show impact stats"
                                    checked={data.home_show_stats}
                                    onChange={(v) =>
                                        setData('home_show_stats', v)
                                    }
                                />
                                <Toggle
                                    label="Show featured campaign"
                                    checked={data.home_show_featured}
                                    onChange={(v) =>
                                        setData('home_show_featured', v)
                                    }
                                />
                                <Toggle
                                    label="Show FAQ section"
                                    checked={data.home_show_faq}
                                    onChange={(v) =>
                                        setData('home_show_faq', v)
                                    }
                                />
                            </div>
                        </Card>
                    )}

                    {tab === 'seo' && (
                        <Card>
                            <Field
                                label="Meta title"
                                error={errors.seo_title}
                                hint="~60 characters. Falls back to your org name."
                            >
                                <input
                                    className={controlClass}
                                    value={data.seo_title}
                                    onChange={(e) =>
                                        setData('seo_title', e.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Meta description"
                                error={errors.seo_description}
                                hint="~155 characters. Shown in search results."
                            >
                                <textarea
                                    rows={3}
                                    className={areaClass}
                                    value={data.seo_description}
                                    onChange={(e) =>
                                        setData(
                                            'seo_description',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Keywords"
                                error={errors.seo_keywords}
                                hint="Comma-separated."
                            >
                                <input
                                    className={controlClass}
                                    value={data.seo_keywords}
                                    onChange={(e) =>
                                        setData('seo_keywords', e.target.value)
                                    }
                                    placeholder="charity, donations, …"
                                />
                            </Field>
                            <div className="flex items-center gap-3 rounded-lg border border-border p-3">
                                {seo.image ? (
                                    <img
                                        src={seo.image}
                                        alt=""
                                        className="h-12 w-20 rounded object-cover"
                                    />
                                ) : (
                                    <div className="flex h-12 w-20 items-center justify-center rounded bg-muted text-xs text-muted-foreground">
                                        None
                                    </div>
                                )}
                                <p className="text-xs text-muted-foreground">
                                    Social share image comes from your Branding
                                    (Social preview / logo).
                                </p>
                            </div>
                            <Toggle
                                label="Allow search engines to index this site"
                                checked={data.seo_indexable}
                                onChange={(v) => setData('seo_indexable', v)}
                            />
                        </Card>
                    )}

                    {tab === 'faq' && (
                        <Card>
                            <p className="text-sm text-muted-foreground">
                                FAQs appear on your home page and are published
                                as{' '}
                                <code className="rounded bg-muted px-1">
                                    FAQPage
                                </code>{' '}
                                structured data — helping search and AI answer
                                engines understand your organization.
                            </p>
                            <div className="flex flex-col gap-4">
                                {data.faqs.map((f, i) => (
                                    <div
                                        key={i}
                                        className="flex flex-col gap-2 rounded-xl border border-border p-4"
                                    >
                                        <div className="flex items-center justify-between">
                                            <span className="text-xs font-medium text-muted-foreground">
                                                Question {i + 1}
                                            </span>
                                            <button
                                                type="button"
                                                onClick={() => removeFaq(i)}
                                                className="text-muted-foreground hover:text-destructive"
                                            >
                                                <Trash2 className="size-4" />
                                            </button>
                                        </div>
                                        <input
                                            className={controlClass}
                                            placeholder="Question"
                                            value={f.question}
                                            onChange={(e) =>
                                                setFaq(i, {
                                                    question: e.target.value,
                                                })
                                            }
                                        />
                                        <textarea
                                            rows={2}
                                            className={areaClass}
                                            placeholder="Answer"
                                            value={f.answer}
                                            onChange={(e) =>
                                                setFaq(i, {
                                                    answer: e.target.value,
                                                })
                                            }
                                        />
                                    </div>
                                ))}
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={addFaq}
                                className="self-start"
                            >
                                <Plus className="size-4" />
                                Add question
                            </Button>
                        </Card>
                    )}

                    {tab === 'social' && (
                        <Card>
                            <p className="text-sm text-muted-foreground">
                                Linked profiles are published as{' '}
                                <code className="rounded bg-muted px-1">
                                    sameAs
                                </code>{' '}
                                Organization data for search engines.
                            </p>
                            <div className="flex flex-col gap-3">
                                {data.social_links.map((s, i) => (
                                    <div
                                        key={i}
                                        className="flex items-center gap-2"
                                    >
                                        <select
                                            className={cn(controlClass, 'w-36')}
                                            value={s.platform}
                                            onChange={(e) =>
                                                setSocial(i, {
                                                    platform: e.target.value,
                                                })
                                            }
                                        >
                                            {platforms.map((p) => (
                                                <option key={p} value={p}>
                                                    {p}
                                                </option>
                                            ))}
                                        </select>
                                        <input
                                            className={controlClass}
                                            placeholder="https://…"
                                            value={s.url}
                                            onChange={(e) =>
                                                setSocial(i, {
                                                    url: e.target.value,
                                                })
                                            }
                                        />
                                        <button
                                            type="button"
                                            onClick={() => removeSocial(i)}
                                            className="text-muted-foreground hover:text-destructive"
                                        >
                                            <Trash2 className="size-4" />
                                        </button>
                                    </div>
                                ))}
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={addSocial}
                                className="self-start"
                            >
                                <Plus className="size-4" />
                                Add link
                            </Button>
                        </Card>
                    )}

                    {canManage && (
                        <div className="flex items-center gap-3">
                            <Button type="submit" disabled={processing}>
                                {processing ? 'Saving…' : 'Save changes'}
                            </Button>
                            {form.recentlySuccessful && (
                                <span className="text-sm text-muted-foreground">
                                    Saved.
                                </span>
                            )}
                        </div>
                    )}
                </form>
            </div>
        </>
    );
}

function Card({ children }: { children: React.ReactNode }) {
    return (
        <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
            {children}
        </div>
    );
}

function Field({
    label,
    hint,
    error,
    children,
}: {
    label: string;
    hint?: string;
    error?: string;
    children: React.ReactNode;
}) {
    return (
        <div className="grid gap-1.5">
            <Label>{label}</Label>
            {children}
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}

function Toggle({
    label,
    checked,
    onChange,
}: {
    label: string;
    checked: boolean;
    onChange: (v: boolean) => void;
}) {
    return (
        <label className="flex items-center gap-2 text-sm">
            <input
                type="checkbox"
                className="size-4"
                checked={checked}
                onChange={(e) => onChange(e.target.checked)}
            />
            {label}
        </label>
    );
}
