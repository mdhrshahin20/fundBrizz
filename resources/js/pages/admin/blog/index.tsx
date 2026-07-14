import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Copy,
    ExternalLink,
    Eye,
    EyeOff,
    FileText,
    Pencil,
    Plus,
    Star,
    Tag,
    Trash2,
    X,
} from 'lucide-react';
import { useState } from 'react';
import {
    PillGroup,
    SearchField,
    SelectField,
    
    useListFilters
} from '@/components/list-filters';
import type {SelectOption} from '@/components/list-filters';
import { Pagination  } from '@/components/pagination';
import type {Paginated} from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import {
    create,
    destroy,
    duplicate,
    edit,
    index as blogIndex,
    toggle,
} from '@/routes/admin/blog';
import {
    store as storeCategory,
    destroy as destroyCategory,
} from '@/routes/admin/blog-categories';

type Post = {
    id: number;
    title: string;
    slug: string;
    status: string;
    is_published: boolean;
    is_featured: boolean;
    category: string | null;
    author: string | null;
    cover_url: string | null;
    reading_minutes: number;
    views: number;
    published_at: string | null;
    updated_at: string | null;
};

type Category = {
    id: number;
    value: string;
    label: string;
    slug: string;
    description: string | null;
    posts_count: number;
};

type Props = {
    posts: Paginated<Post>;
    filters: { search: string; status: string; category: string };
    stats: {
        total: number;
        published: number;
        drafts: number;
        scheduled: number;
    };
    categories: Category[];
};

const STATUS_OPTIONS: SelectOption[] = [
    { value: 'published', label: 'Published' },
    { value: 'draft', label: 'Draft' },
    { value: 'scheduled', label: 'Scheduled' },
];

const statusStyles: Record<string, string> = {
    published: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
    draft: 'bg-muted text-muted-foreground',
    scheduled: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
};

function Stat({ label, value }: { label: string; value: number }) {
    return (
        <div className="rounded-2xl border border-border bg-card p-5">
            <p className="text-xs font-medium text-muted-foreground">{label}</p>
            <p className="mt-1 text-2xl font-semibold tracking-tight tabular-nums">
                {value.toLocaleString()}
            </p>
        </div>
    );
}

export default function AdminBlogIndex({
    posts,
    filters,
    stats,
    categories,
}: Props) {
    const { values, set, reset, activeCount } = useListFilters(
        blogIndex().url,
        filters,
    );
    const [managing, setManaging] = useState(false);
    const categoryForm = useForm({ name: '', description: '' });

    const remove = (post: Post) => {
        if (confirm(`Delete "${post.title}"? This cannot be undone.`)) {
            router.delete(destroy(post.id).url, { preserveScroll: true });
        }
    };

    const addCategory = (e: React.FormEvent) => {
        e.preventDefault();
        categoryForm.post(storeCategory().url, {
            preserveScroll: true,
            onSuccess: () => categoryForm.reset(),
        });
    };

    return (
        <>
            <Head title="Blog" />

            <div className="flex flex-col gap-6">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Blog
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Write, optimize, and publish posts to your marketing
                            site.
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <Button
                            variant="outline"
                            onClick={() => setManaging((v) => !v)}
                        >
                            <Tag className="size-4" />
                            Categories
                        </Button>
                        <Link href={create()}>
                            <Button>
                                <Plus className="size-4" />
                                New post
                            </Button>
                        </Link>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-4">
                    <Stat label="All posts" value={stats.total} />
                    <Stat label="Published" value={stats.published} />
                    <Stat label="Drafts" value={stats.drafts} />
                    <Stat label="Scheduled" value={stats.scheduled} />
                </div>

                {/* Category manager */}
                {managing && (
                    <div className="flex flex-col gap-4 rounded-2xl border border-border bg-muted/30 p-5">
                        <div className="flex items-center justify-between">
                            <h2 className="text-sm font-medium">Categories</h2>
                            <button
                                type="button"
                                onClick={() => setManaging(false)}
                                className="text-muted-foreground hover:text-foreground"
                            >
                                <X className="size-4" />
                            </button>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {categories.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    No categories yet.
                                </p>
                            )}
                            {categories.map((c) => (
                                <span
                                    key={c.id}
                                    className="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1 text-xs font-medium"
                                >
                                    {c.label}
                                    <span className="text-muted-foreground">
                                        {c.posts_count}
                                    </span>
                                    <button
                                        type="button"
                                        aria-label={`Delete ${c.label}`}
                                        onClick={() =>
                                            confirm(
                                                `Delete category "${c.label}"?`,
                                            ) &&
                                            router.delete(
                                                destroyCategory(c.id).url,
                                                { preserveScroll: true },
                                            )
                                        }
                                        className="text-muted-foreground hover:text-destructive"
                                    >
                                        <X className="size-3" />
                                    </button>
                                </span>
                            ))}
                        </div>
                        <form
                            onSubmit={addCategory}
                            className="flex flex-wrap items-center gap-2"
                        >
                            <Input
                                placeholder="New category name"
                                className="h-9 w-56"
                                value={categoryForm.data.name}
                                onChange={(e) =>
                                    categoryForm.setData('name', e.target.value)
                                }
                            />
                            <Input
                                placeholder="Description (optional)"
                                className="h-9 flex-1"
                                value={categoryForm.data.description}
                                onChange={(e) =>
                                    categoryForm.setData(
                                        'description',
                                        e.target.value,
                                    )
                                }
                            />
                            <Button
                                type="submit"
                                size="sm"
                                disabled={
                                    !categoryForm.data.name ||
                                    categoryForm.processing
                                }
                            >
                                Add
                            </Button>
                        </form>
                    </div>
                )}

                {/* Filters */}
                <div className="flex flex-col gap-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <SearchField
                            value={values.search ?? ''}
                            onChange={(v) =>
                                set('search', v, { debounce: true })
                            }
                            placeholder="Search posts…"
                        />
                        <SelectField
                            value={values.category ?? ''}
                            onChange={(v) => set('category', v)}
                            options={categories.map((c) => ({
                                value: c.value,
                                label: c.label,
                            }))}
                            placeholder="All categories"
                        />
                        {activeCount > 0 && (
                            <Button variant="ghost" onClick={reset}>
                                Clear all
                            </Button>
                        )}
                    </div>
                    <PillGroup
                        value={values.status ?? ''}
                        onChange={(v) => set('status', v)}
                        options={STATUS_OPTIONS}
                    />
                </div>

                {posts.total === 0 ? (
                    <div className="flex flex-col items-center justify-center gap-4 rounded-2xl border border-dashed border-border py-20 text-center">
                        <div className="flex size-12 items-center justify-center rounded-full bg-muted">
                            <FileText className="size-6 text-muted-foreground" />
                        </div>
                        <div>
                            <h2 className="font-medium">
                                {activeCount > 0
                                    ? 'No posts match your filters'
                                    : 'No posts yet'}
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {activeCount > 0
                                    ? 'Try a different search or status.'
                                    : 'Write your first post to start your blog.'}
                            </p>
                        </div>
                        {activeCount > 0 ? (
                            <Button variant="outline" onClick={reset}>
                                Clear filters
                            </Button>
                        ) : (
                            <Link href={create()}>
                                <Button variant="outline">
                                    <Plus className="size-4" />
                                    New post
                                </Button>
                            </Link>
                        )}
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border border-border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Post
                                    </th>
                                    <th className="hidden px-4 py-3 font-medium md:table-cell">
                                        Category
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Status
                                    </th>
                                    <th className="hidden px-4 py-3 text-right font-medium sm:table-cell">
                                        Views
                                    </th>
                                    <th className="px-4 py-3" />
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {posts.data.map((post) => (
                                    <tr
                                        key={post.id}
                                        className="hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3">
                                            <div className="flex items-center gap-3">
                                                {post.cover_url ? (
                                                    <img
                                                        src={post.cover_url}
                                                        alt=""
                                                        className="size-10 shrink-0 rounded-lg object-cover"
                                                    />
                                                ) : (
                                                    <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                                        <FileText className="size-4" />
                                                    </div>
                                                )}
                                                <div className="max-w-[18rem] min-w-0">
                                                    <div className="flex items-center gap-1.5">
                                                        <Link
                                                            href={edit(post.id)}
                                                            className="truncate font-medium hover:underline"
                                                        >
                                                            {post.title}
                                                        </Link>
                                                        {post.is_featured && (
                                                            <Star className="size-3.5 shrink-0 fill-amber-400 text-amber-400" />
                                                        )}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {post.reading_minutes}{' '}
                                                        min read
                                                        {post.author
                                                            ? ` · ${post.author}`
                                                            : ''}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td className="hidden px-4 py-3 text-muted-foreground md:table-cell">
                                            {post.category ?? '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={cn(
                                                    'inline-block rounded-full px-2 py-0.5 text-xs font-medium capitalize',
                                                    statusStyles[post.status] ??
                                                        statusStyles.draft,
                                                )}
                                            >
                                                {post.status}
                                            </span>
                                        </td>
                                        <td className="hidden px-4 py-3 text-right text-muted-foreground tabular-nums sm:table-cell">
                                            {post.views.toLocaleString()}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex items-center justify-end gap-1">
                                                {post.is_published && (
                                                    <a
                                                        href={`/blog/${post.slug}`}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        title="View public post"
                                                        className="flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground"
                                                    >
                                                        <ExternalLink className="size-4" />
                                                    </a>
                                                )}
                                                <button
                                                    type="button"
                                                    title={
                                                        post.is_published
                                                            ? 'Move to draft'
                                                            : 'Publish'
                                                    }
                                                    onClick={() =>
                                                        router.post(
                                                            toggle(post.id).url,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                    className="flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground"
                                                >
                                                    {post.is_published ? (
                                                        <EyeOff className="size-4" />
                                                    ) : (
                                                        <Eye className="size-4" />
                                                    )}
                                                </button>
                                                <Link
                                                    href={edit(post.id)}
                                                    title="Edit"
                                                    className="flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground"
                                                >
                                                    <Pencil className="size-4" />
                                                </Link>
                                                <button
                                                    type="button"
                                                    title="Duplicate"
                                                    onClick={() =>
                                                        router.post(
                                                            duplicate(post.id)
                                                                .url,
                                                        )
                                                    }
                                                    className="flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground"
                                                >
                                                    <Copy className="size-4" />
                                                </button>
                                                <button
                                                    type="button"
                                                    title="Delete"
                                                    onClick={() => remove(post)}
                                                    className="flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-muted"
                                                >
                                                    <Trash2 className="size-4 text-destructive" />
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {posts.total > 0 && <Pagination page={posts} />}
            </div>
        </>
    );
}
