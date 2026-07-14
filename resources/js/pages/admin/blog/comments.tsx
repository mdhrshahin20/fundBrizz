import { Head, router } from '@inertiajs/react';
import {
    Check,
    ExternalLink,
    MessageCircle,
    ShieldAlert,
    Trash2,
} from 'lucide-react';
import { Pagination  } from '@/components/pagination';
import type {Paginated} from '@/components/pagination';
import { cn } from '@/lib/utils';
import {
    approve,
    destroy,
    index as commentsIndex,
    spam,
} from '@/routes/admin/blog-comments';

type Comment = {
    id: number;
    author_name: string;
    author_email: string;
    body: string;
    status: string;
    post: { title: string; slug: string } | null;
    created_label: string | null;
};

type Props = {
    comments: Paginated<Comment>;
    filters: { status: string };
    counts: { pending: number; approved: number; spam: number };
};

const TABS = [
    { value: 'pending', label: 'Pending' },
    { value: 'approved', label: 'Approved' },
    { value: 'spam', label: 'Spam' },
];

const statusStyles: Record<string, string> = {
    pending: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
    approved: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
    spam: 'bg-red-500/15 text-red-600 dark:text-red-400',
};

export default function BlogComments({ comments, filters, counts }: Props) {
    const filter = (status: string) =>
        router.get(
            commentsIndex().url,
            { status },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    const act = (url: string) => router.post(url, {}, { preserveScroll: true });

    return (
        <>
            <Head title="Comments" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Comments
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Moderate reader comments before they appear on the blog.
                    </p>
                </div>

                <div className="flex flex-wrap gap-2">
                    {TABS.map((t) => (
                        <button
                            key={t.value}
                            type="button"
                            onClick={() => filter(t.value)}
                            className={cn(
                                'inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-medium transition-colors',
                                filters.status === t.value
                                    ? 'border-transparent bg-foreground text-background'
                                    : 'border-border text-muted-foreground hover:bg-muted',
                            )}
                        >
                            {t.label}
                            <span
                                className={cn(
                                    'rounded-full px-1.5 text-xs',
                                    filters.status === t.value
                                        ? 'bg-background/20'
                                        : 'bg-muted',
                                )}
                            >
                                {counts[t.value as keyof typeof counts]}
                            </span>
                        </button>
                    ))}
                </div>

                {comments.total === 0 ? (
                    <div className="flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-border py-20 text-center">
                        <MessageCircle className="size-6 text-muted-foreground" />
                        <p className="text-sm text-muted-foreground">
                            No {filters.status} comments.
                        </p>
                    </div>
                ) : (
                    <div className="flex flex-col gap-3">
                        {comments.data.map((c) => (
                            <div
                                key={c.id}
                                className="flex flex-col gap-3 rounded-2xl border border-border bg-card p-5"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="font-medium">
                                                {c.author_name}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {c.author_email}
                                            </span>
                                            <span
                                                className={cn(
                                                    'rounded-full px-2 py-0.5 text-xs font-medium capitalize',
                                                    statusStyles[c.status],
                                                )}
                                            >
                                                {c.status}
                                            </span>
                                        </div>
                                        <p className="mt-0.5 text-xs text-muted-foreground">
                                            {c.created_label}
                                            {c.post && (
                                                <>
                                                    {' · on '}
                                                    <a
                                                        href={`/blog/${c.post.slug}`}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="inline-flex items-center gap-0.5 hover:text-foreground"
                                                    >
                                                        {c.post.title}
                                                        <ExternalLink className="size-3" />
                                                    </a>
                                                </>
                                            )}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-1">
                                        {c.status !== 'approved' && (
                                            <button
                                                type="button"
                                                title="Approve"
                                                onClick={() =>
                                                    act(approve(c.id).url)
                                                }
                                                className="flex size-8 items-center justify-center rounded-md text-emerald-600 hover:bg-emerald-500/10 dark:text-emerald-400"
                                            >
                                                <Check className="size-4" />
                                            </button>
                                        )}
                                        {c.status !== 'spam' && (
                                            <button
                                                type="button"
                                                title="Mark as spam"
                                                onClick={() =>
                                                    act(spam(c.id).url)
                                                }
                                                className="flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-muted"
                                            >
                                                <ShieldAlert className="size-4" />
                                            </button>
                                        )}
                                        <button
                                            type="button"
                                            title="Delete"
                                            onClick={() => {
                                                if (
                                                    confirm(
                                                        'Delete this comment?',
                                                    )
                                                ) {
                                                    router.delete(
                                                        destroy(c.id).url,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    );
                                                }
                                            }}
                                            className="flex size-8 items-center justify-center rounded-md hover:bg-muted"
                                        >
                                            <Trash2 className="size-4 text-destructive" />
                                        </button>
                                    </div>
                                </div>
                                <p className="text-sm whitespace-pre-line text-muted-foreground">
                                    {c.body}
                                </p>
                            </div>
                        ))}
                    </div>
                )}

                {comments.total > 0 && <Pagination page={comments} />}
            </div>
        </>
    );
}
