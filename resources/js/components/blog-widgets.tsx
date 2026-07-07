import { useForm } from '@inertiajs/react';
import {
    Check,
    Facebook,
    Link2,
    Linkedin,
    ListTree,
    MessageCircle,
    Twitter,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useClipboard } from '@/hooks/use-clipboard';
import { cn } from '@/lib/utils';
import { comment as commentRoute } from '@/routes/blog';

export type TocItem = { id: string; text: string; level: number };
export type Comment = {
    id: number;
    author_name: string;
    body: string;
    created_label: string | null;
    replies?: Omit<Comment, 'replies'>[];
};

/** A sticky table of contents that highlights the section in view. */
export function TableOfContents({ items }: { items: TocItem[] }) {
    const [active, setActive] = useState<string | null>(items[0]?.id ?? null);

    useEffect(() => {
        if (items.length === 0) {
            return;
        }
        const observer = new IntersectionObserver(
            (entries) => {
                const visible = entries
                    .filter((e) => e.isIntersecting)
                    .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
                if (visible[0]) {
                    setActive(visible[0].target.id);
                }
            },
            { rootMargin: '-80px 0px -70% 0px', threshold: 0 },
        );
        items.forEach((i) => {
            const el = document.getElementById(i.id);
            if (el) {
                observer.observe(el);
            }
        });
        return () => observer.disconnect();
    }, [items]);

    if (items.length < 2) {
        return null;
    }

    return (
        <nav aria-label="Table of contents" className="flex flex-col gap-2">
            <p className="flex items-center gap-1.5 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                <ListTree className="size-3.5" />
                On this page
            </p>
            <ul className="flex flex-col gap-1 border-l border-border">
                {items.map((item) => (
                    <li key={item.id}>
                        <a
                            href={`#${item.id}`}
                            className={cn(
                                '-ml-px block border-l-2 py-1 text-sm transition-colors',
                                item.level === 3 ? 'pl-6' : 'pl-3',
                                active === item.id
                                    ? 'border-emerald-500 font-medium text-foreground'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {item.text}
                        </a>
                    </li>
                ))}
            </ul>
        </nav>
    );
}

/** Social share buttons + copy link. */
export function ShareButtons({
    url,
    title,
    className,
}: {
    url: string;
    title: string;
    className?: string;
}) {
    const [copied, copy] = useClipboard();
    const enc = encodeURIComponent;
    const targets = [
        {
            label: 'Share on X',
            icon: Twitter,
            href: `https://twitter.com/intent/tweet?url=${enc(url)}&text=${enc(title)}`,
        },
        {
            label: 'Share on Facebook',
            icon: Facebook,
            href: `https://www.facebook.com/sharer/sharer.php?u=${enc(url)}`,
        },
        {
            label: 'Share on LinkedIn',
            icon: Linkedin,
            href: `https://www.linkedin.com/sharing/share-offsite/?url=${enc(url)}`,
        },
    ];

    return (
        <div className={cn('flex items-center gap-2', className)}>
            <span className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                Share
            </span>
            {targets.map((t) => (
                <a
                    key={t.label}
                    href={t.href}
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label={t.label}
                    title={t.label}
                    className="flex size-9 items-center justify-center rounded-full border border-border text-muted-foreground transition-colors hover:border-emerald-500/40 hover:bg-emerald-500/10 hover:text-emerald-600 dark:hover:text-emerald-400"
                >
                    <t.icon className="size-4" />
                </a>
            ))}
            <button
                type="button"
                onClick={() => copy(url)}
                aria-label="Copy link"
                title="Copy link"
                className="flex size-9 items-center justify-center rounded-full border border-border text-muted-foreground transition-colors hover:border-emerald-500/40 hover:bg-emerald-500/10 hover:text-emerald-600 dark:hover:text-emerald-400"
            >
                {copied ? (
                    <Check className="size-4 text-emerald-600 dark:text-emerald-400" />
                ) : (
                    <Link2 className="size-4" />
                )}
            </button>
        </div>
    );
}

/** Approved comment list + a moderated submission form. */
export function Comments({
    postSlug,
    comments,
}: {
    postSlug: string;
    comments: Comment[];
}) {
    const [replyTo, setReplyTo] = useState<Comment | null>(null);
    const form = useForm({
        author_name: '',
        author_email: '',
        body: '',
        parent_id: '' as string | number,
        website: '', // honeypot — must stay empty
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({ ...d, parent_id: replyTo?.id ?? '' }));
        form.post(commentRoute(postSlug).url, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setReplyTo(null);
            },
        });
    };

    const total = comments.reduce(
        (n, c) => n + 1 + (c.replies?.length ?? 0),
        0,
    );

    return (
        <section className="mt-14 border-t border-border pt-10">
            <h2 className="flex items-center gap-2 text-xl font-semibold tracking-tight">
                <MessageCircle className="size-5" />
                {total > 0 ? `${total} comments` : 'Comments'}
            </h2>

            {comments.length > 0 && (
                <ul className="mt-6 flex flex-col gap-6">
                    {comments.map((c) => (
                        <li key={c.id} className="flex flex-col gap-3">
                            <CommentItem
                                comment={c}
                                onReply={() => setReplyTo(c)}
                            />
                            {c.replies && c.replies.length > 0 && (
                                <ul className="ml-6 flex flex-col gap-4 border-l border-border pl-5">
                                    {c.replies.map((r) => (
                                        <li key={r.id}>
                                            <CommentItem comment={r} />
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </li>
                    ))}
                </ul>
            )}

            <form
                onSubmit={submit}
                className="mt-8 flex flex-col gap-4 rounded-2xl border border-border bg-card p-6"
            >
                {/* Honeypot: hidden from humans; bots that fill it are dropped. */}
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -left-[9999px] h-0 w-0 overflow-hidden"
                >
                    <label htmlFor="website">Website</label>
                    <input
                        id="website"
                        type="text"
                        name="website"
                        tabIndex={-1}
                        autoComplete="off"
                        value={form.data.website}
                        onChange={(e) => form.setData('website', e.target.value)}
                    />
                </div>
                <div className="flex items-center justify-between">
                    <h3 className="font-medium">
                        {replyTo
                            ? `Reply to ${replyTo.author_name}`
                            : 'Leave a comment'}
                    </h3>
                    {replyTo && (
                        <button
                            type="button"
                            onClick={() => setReplyTo(null)}
                            className="text-xs text-muted-foreground hover:text-foreground"
                        >
                            Cancel reply
                        </button>
                    )}
                </div>
                <div className="grid gap-4 sm:grid-cols-2">
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="author_name">Name</Label>
                        <Input
                            id="author_name"
                            value={form.data.author_name}
                            onChange={(e) =>
                                form.setData('author_name', e.target.value)
                            }
                            required
                        />
                        {form.errors.author_name && (
                            <p className="text-xs text-destructive">
                                {form.errors.author_name}
                            </p>
                        )}
                    </div>
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="author_email">
                            Email{' '}
                            <span className="font-normal text-muted-foreground">
                                (not published)
                            </span>
                        </Label>
                        <Input
                            id="author_email"
                            type="email"
                            value={form.data.author_email}
                            onChange={(e) =>
                                form.setData('author_email', e.target.value)
                            }
                            required
                        />
                        {form.errors.author_email && (
                            <p className="text-xs text-destructive">
                                {form.errors.author_email}
                            </p>
                        )}
                    </div>
                </div>
                <div className="flex flex-col gap-1.5">
                    <Label htmlFor="body">Comment</Label>
                    <textarea
                        id="body"
                        rows={4}
                        value={form.data.body}
                        onChange={(e) => form.setData('body', e.target.value)}
                        required
                        maxLength={2000}
                        className="w-full rounded-lg border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                    {form.errors.body && (
                        <p className="text-xs text-destructive">
                            {form.errors.body}
                        </p>
                    )}
                </div>
                <div className="flex items-center justify-between">
                    <p className="text-xs text-muted-foreground">
                        Comments are reviewed before they appear.
                    </p>
                    <Button type="submit" disabled={form.processing}>
                        Post comment
                    </Button>
                </div>
            </form>
        </section>
    );
}

function CommentItem({
    comment,
    onReply,
}: {
    comment: Comment | Omit<Comment, 'replies'>;
    onReply?: () => void;
}) {
    const initial = comment.author_name.charAt(0).toUpperCase();
    return (
        <div className="flex gap-3">
            <div className="flex size-9 shrink-0 items-center justify-center rounded-full bg-emerald-500/15 text-sm font-semibold text-emerald-700 dark:text-emerald-400">
                {initial}
            </div>
            <div className="min-w-0 flex-1">
                <div className="flex items-center gap-2">
                    <span className="text-sm font-medium">
                        {comment.author_name}
                    </span>
                    {comment.created_label && (
                        <span className="text-xs text-muted-foreground">
                            {comment.created_label}
                        </span>
                    )}
                </div>
                <p className="mt-1 text-sm whitespace-pre-line text-muted-foreground">
                    {comment.body}
                </p>
                {onReply && (
                    <button
                        type="button"
                        onClick={onReply}
                        className="mt-1 text-xs font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                    >
                        Reply
                    </button>
                )}
            </div>
        </div>
    );
}
