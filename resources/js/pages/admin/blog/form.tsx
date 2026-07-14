import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, ImagePlus, Search, Star, X } from 'lucide-react';
import { useMemo, useState } from 'react';
import RichTextEditor from '@/components/rich-text-editor';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { index as blogIndex, store, update } from '@/routes/admin/blog';

type Category = { id: number; value: string; label: string };

type ExistingPost = {
    id: number;
    title: string;
    slug: string;
    blog_category_id: number | null;
    excerpt: string | null;
    body: string | null;
    status: string;
    published_at: string | null;
    is_featured: boolean;
    tags: string[];
    cover_url: string | null;
    og_image_url: string | null;
    meta_title: string | null;
    meta_description: string | null;
    canonical_url: string | null;
    noindex: boolean;
    reading_minutes: number;
    views: number;
    public_url: string;
};

type Props = {
    post: ExistingPost | null;
    categories: Category[];
    allTags: string[];
};

const controlClass =
    'h-10 w-full rounded-lg border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

function slugify(v: string): string {
    return v
        .toLowerCase()
        .replace(/[^a-z0-9-]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 80);
}

function Card({
    title,
    children,
    action,
}: {
    title: string;
    children: React.ReactNode;
    action?: React.ReactNode;
}) {
    return (
        <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-5 shadow-sm">
            <div className="flex items-center justify-between">
                <h2 className="text-sm font-medium">{title}</h2>
                {action}
            </div>
            {children}
        </div>
    );
}

export default function BlogForm({ post, categories, allTags }: Props) {
    const isEdit = post !== null;
    const [slugTouched, setSlugTouched] = useState(isEdit);
    const [tagDraft, setTagDraft] = useState('');

    const form = useForm({
        title: post?.title ?? '',
        slug: post?.slug ?? '',
        blog_category_id: post?.blog_category_id
            ? String(post.blog_category_id)
            : '',
        excerpt: post?.excerpt ?? '',
        body: post?.body ?? '',
        status: post?.status ?? 'draft',
        published_at: post?.published_at ?? '',
        is_featured: post?.is_featured ?? false,
        tags: post?.tags ?? [],
        meta_title: post?.meta_title ?? '',
        meta_description: post?.meta_description ?? '',
        canonical_url: post?.canonical_url ?? '',
        noindex: post?.noindex ?? false,
        cover: null as File | null,
        og_image: null as File | null,
    });
    const { data, setData, errors, processing } = form;

    const [coverPreview, setCoverPreview] = useState<string | null>(
        post?.cover_url ?? null,
    );

    const onTitle = (v: string) => {
        setData('title', v);

        if (!slugTouched) {
            setData('slug', slugify(v));
        }
    };

    const addTag = (raw: string) => {
        const t = raw.trim().replace(/,$/, '');

        if (t && !data.tags.includes(t)) {
            setData('tags', [...data.tags, t]);
        }

        setTagDraft('');
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        const url = isEdit ? update(post!.id).url : store().url;
        form.post(url, { forceFormData: true, preserveScroll: true });
    };

    const seo = useMemo(() => {
        const host =
            typeof window !== 'undefined'
                ? window.location.host
                : 'example.com';

        return {
            title: data.meta_title || data.title || 'Untitled post',
            url: `${host}/blog/${data.slug || 'your-post'}`,
            description:
                data.meta_description ||
                data.excerpt ||
                'Add a meta description to control how this post appears in search results.',
        };
    }, [
        data.meta_title,
        data.title,
        data.slug,
        data.meta_description,
        data.excerpt,
    ]);

    return (
        <>
            <Head title={isEdit ? `Edit — ${post!.title}` : 'New post'} />

            <form onSubmit={submit} className="flex flex-col gap-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <Link
                            href={blogIndex()}
                            className="flex size-9 items-center justify-center rounded-lg border border-border text-muted-foreground hover:bg-muted"
                        >
                            <ArrowLeft className="size-4" />
                        </Link>
                        <div>
                            <h1 className="text-xl font-semibold tracking-tight">
                                {isEdit ? 'Edit post' : 'New post'}
                            </h1>
                            {isEdit && (
                                <p className="text-xs text-muted-foreground">
                                    {post!.reading_minutes} min read ·{' '}
                                    {post!.views.toLocaleString()} views
                                </p>
                            )}
                        </div>
                    </div>
                    <div className="flex items-center gap-2">
                        {isEdit && post!.status === 'published' && (
                            <a
                                href={post!.public_url}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <Button type="button" variant="outline">
                                    View
                                </Button>
                            </a>
                        )}
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            {isEdit ? 'Save changes' : 'Create post'}
                        </Button>
                    </div>
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    {/* Main column */}
                    <div className="flex flex-col gap-6 lg:col-span-2">
                        <Card title="Content">
                            <div className="flex flex-col gap-2">
                                <Label htmlFor="title">Title</Label>
                                <Input
                                    id="title"
                                    value={data.title}
                                    onChange={(e) => onTitle(e.target.value)}
                                    placeholder="A compelling headline"
                                    className="h-11 rounded-lg text-base"
                                    autoFocus={!isEdit}
                                />
                                {errors.title && (
                                    <p className="text-xs text-destructive">
                                        {errors.title}
                                    </p>
                                )}
                            </div>

                            <div className="flex flex-col gap-2">
                                <Label htmlFor="slug">Permalink</Label>
                                <div className="flex items-center gap-1 text-sm text-muted-foreground">
                                    <span>/blog/</span>
                                    <input
                                        id="slug"
                                        value={data.slug}
                                        onChange={(e) => {
                                            setSlugTouched(true);
                                            setData(
                                                'slug',
                                                slugify(e.target.value),
                                            );
                                        }}
                                        className="flex-1 rounded-md border border-input bg-transparent px-2 py-1 text-foreground outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    />
                                </div>
                                {errors.slug && (
                                    <p className="text-xs text-destructive">
                                        {errors.slug}
                                    </p>
                                )}
                            </div>

                            <div className="flex flex-col gap-2">
                                <Label htmlFor="excerpt">
                                    Excerpt{' '}
                                    <span className="font-normal text-muted-foreground">
                                        — shown in listings & search
                                    </span>
                                </Label>
                                <textarea
                                    id="excerpt"
                                    value={data.excerpt}
                                    onChange={(e) =>
                                        setData('excerpt', e.target.value)
                                    }
                                    rows={2}
                                    maxLength={500}
                                    placeholder="A one or two sentence summary."
                                    className={cn(controlClass, 'h-auto py-2')}
                                />
                            </div>

                            <div className="flex flex-col gap-2">
                                <Label>Body</Label>
                                <RichTextEditor
                                    value={data.body}
                                    onChange={(html) => setData('body', html)}
                                />
                            </div>
                        </Card>

                        {/* SEO */}
                        <Card title="Search engine optimization">
                            <div className="rounded-xl border border-border bg-muted/30 p-4">
                                <p className="mb-2 flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                                    <Search className="size-3.5" />
                                    Google preview
                                </p>
                                <p className="truncate text-xs text-emerald-700 dark:text-emerald-400">
                                    {seo.url}
                                </p>
                                <p className="truncate text-lg text-[#1a0dab] dark:text-[#8ab4f8]">
                                    {seo.title}
                                </p>
                                <p className="line-clamp-2 text-sm text-muted-foreground">
                                    {seo.description}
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
                                    value={data.meta_title}
                                    onChange={(e) =>
                                        setData('meta_title', e.target.value)
                                    }
                                    placeholder={
                                        data.title || 'Defaults to the title'
                                    }
                                    className="h-10 rounded-lg"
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
                                    value={data.meta_description}
                                    onChange={(e) =>
                                        setData(
                                            'meta_description',
                                            e.target.value,
                                        )
                                    }
                                    rows={2}
                                    placeholder="Defaults to the excerpt"
                                    className={cn(controlClass, 'h-auto py-2')}
                                />
                            </div>

                            <div className="flex flex-col gap-2">
                                <Label htmlFor="canonical_url">
                                    Canonical URL{' '}
                                    <span className="font-normal text-muted-foreground">
                                        (optional)
                                    </span>
                                </Label>
                                <Input
                                    id="canonical_url"
                                    value={data.canonical_url}
                                    onChange={(e) =>
                                        setData('canonical_url', e.target.value)
                                    }
                                    placeholder="https://…"
                                    className="h-10 rounded-lg"
                                />
                                {errors.canonical_url && (
                                    <p className="text-xs text-destructive">
                                        {errors.canonical_url}
                                    </p>
                                )}
                            </div>

                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={data.noindex}
                                    onChange={(e) =>
                                        setData('noindex', e.target.checked)
                                    }
                                    className="size-4 rounded border-input"
                                />
                                Hide from search engines (noindex)
                            </label>
                        </Card>
                    </div>

                    {/* Sidebar */}
                    <div className="flex flex-col gap-6">
                        <Card title="Publish">
                            <div className="flex flex-col gap-2">
                                <Label htmlFor="status">Status</Label>
                                <select
                                    id="status"
                                    value={data.status}
                                    onChange={(e) =>
                                        setData('status', e.target.value)
                                    }
                                    className={controlClass}
                                >
                                    <option value="draft">Draft</option>
                                    <option value="scheduled">Scheduled</option>
                                    <option value="published">Published</option>
                                </select>
                            </div>

                            {(data.status === 'scheduled' ||
                                data.status === 'published') && (
                                <div className="flex flex-col gap-2">
                                    <Label htmlFor="published_at">
                                        {data.status === 'scheduled'
                                            ? 'Publish at'
                                            : 'Published at'}
                                    </Label>
                                    <Input
                                        id="published_at"
                                        type="datetime-local"
                                        value={data.published_at}
                                        onChange={(e) =>
                                            setData(
                                                'published_at',
                                                e.target.value,
                                            )
                                        }
                                        className="h-10 rounded-lg"
                                    />
                                </div>
                            )}

                            <button
                                type="button"
                                onClick={() =>
                                    setData('is_featured', !data.is_featured)
                                }
                                className={cn(
                                    'flex items-center justify-between rounded-lg border px-3 py-2.5 text-sm transition-colors',
                                    data.is_featured
                                        ? 'border-amber-400/50 bg-amber-400/10'
                                        : 'border-border hover:bg-muted',
                                )}
                            >
                                <span className="flex items-center gap-2 font-medium">
                                    <Star
                                        className={cn(
                                            'size-4',
                                            data.is_featured &&
                                                'fill-amber-400 text-amber-400',
                                        )}
                                    />
                                    Featured post
                                </span>
                                <span className="text-xs text-muted-foreground">
                                    {data.is_featured ? 'On' : 'Off'}
                                </span>
                            </button>
                        </Card>

                        <Card title="Organize">
                            <div className="flex flex-col gap-2">
                                <Label htmlFor="category">Category</Label>
                                <select
                                    id="category"
                                    value={data.blog_category_id}
                                    onChange={(e) =>
                                        setData(
                                            'blog_category_id',
                                            e.target.value,
                                        )
                                    }
                                    className={controlClass}
                                >
                                    <option value="">Uncategorized</option>
                                    {categories.map((c) => (
                                        <option key={c.id} value={c.value}>
                                            {c.label}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="flex flex-col gap-2">
                                <Label htmlFor="tags">Tags</Label>
                                {data.tags.length > 0 && (
                                    <div className="flex flex-wrap gap-1.5">
                                        {data.tags.map((t) => (
                                            <span
                                                key={t}
                                                className="inline-flex items-center gap-1 rounded-full bg-muted px-2 py-0.5 text-xs font-medium"
                                            >
                                                {t}
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setData(
                                                            'tags',
                                                            data.tags.filter(
                                                                (x) => x !== t,
                                                            ),
                                                        )
                                                    }
                                                    className="text-muted-foreground hover:text-destructive"
                                                >
                                                    <X className="size-3" />
                                                </button>
                                            </span>
                                        ))}
                                    </div>
                                )}
                                <Input
                                    id="tags"
                                    list="tag-suggestions"
                                    value={tagDraft}
                                    onChange={(e) =>
                                        setTagDraft(e.target.value)
                                    }
                                    onKeyDown={(e) => {
                                        if (
                                            e.key === 'Enter' ||
                                            e.key === ','
                                        ) {
                                            e.preventDefault();
                                            addTag(tagDraft);
                                        }
                                    }}
                                    onBlur={() => tagDraft && addTag(tagDraft)}
                                    placeholder="Add a tag, press Enter"
                                    className="h-10 rounded-lg"
                                />
                                <datalist id="tag-suggestions">
                                    {allTags.map((t) => (
                                        <option key={t} value={t} />
                                    ))}
                                </datalist>
                            </div>
                        </Card>

                        <Card title="Cover image">
                            <div className="overflow-hidden rounded-xl border border-border bg-card">
                                {coverPreview ? (
                                    <img
                                        src={coverPreview}
                                        alt=""
                                        className="aspect-[16/9] w-full object-cover"
                                    />
                                ) : (
                                    <div className="flex aspect-[16/9] w-full items-center justify-center bg-muted text-muted-foreground">
                                        <ImagePlus className="size-6" />
                                    </div>
                                )}
                            </div>
                            <div className="flex items-center gap-2">
                                <label className="flex-1">
                                    <span className="flex h-9 cursor-pointer items-center justify-center rounded-lg border border-border text-sm font-medium hover:bg-muted">
                                        {coverPreview ? 'Replace' : 'Upload'}
                                    </span>
                                    <input
                                        type="file"
                                        accept="image/*"
                                        className="hidden"
                                        onChange={(e) => {
                                            const file =
                                                e.target.files?.[0] ?? null;
                                            setData('cover', file);
                                            setCoverPreview(
                                                file
                                                    ? URL.createObjectURL(file)
                                                    : (post?.cover_url ?? null),
                                            );
                                        }}
                                    />
                                </label>
                                {coverPreview && (
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setData('cover', null);
                                            setCoverPreview(null);
                                        }}
                                        className="flex size-9 items-center justify-center rounded-lg border border-border text-muted-foreground hover:bg-muted"
                                    >
                                        <X className="size-4" />
                                    </button>
                                )}
                            </div>
                            <p className="text-xs text-muted-foreground">
                                JPG, PNG or WebP · used as the social share
                                image too.
                            </p>
                        </Card>
                    </div>
                </div>

                {isEdit && (
                    <div className="flex justify-between border-t border-border pt-4">
                        <button
                            type="button"
                            onClick={() => {
                                if (
                                    confirm(
                                        'Delete this post? This cannot be undone.',
                                    )
                                ) {
                                    router.delete(`/admin/blog/${post!.id}`);
                                }
                            }}
                            className="text-sm font-medium text-destructive hover:underline"
                        >
                            Delete post
                        </button>
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            Save changes
                        </Button>
                    </div>
                )}
            </form>
        </>
    );
}
