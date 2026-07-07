import { Head, Link } from '@inertiajs/react';
import { ArrowRight, CalendarDays, Clock } from 'lucide-react';
import {
    Container,
    GlowField,
    GridPattern,
    Eyebrow,
} from '@/components/marketing';
import { Pagination, type Paginated } from '@/components/pagination';
import { cn } from '@/lib/utils';

type Card = {
    title: string;
    slug: string;
    excerpt: string | null;
    cover_url: string | null;
    category: { name: string; slug: string } | null;
    author: string | null;
    reading_minutes: number;
    published_at: string | null;
    published_label: string | null;
};

type Props = {
    posts: Paginated<Card>;
    featured: Card | null;
    categories: { name: string; slug: string }[];
    activeCategory: string | null;
};

function Meta({ post }: { post: Card }) {
    return (
        <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
            {post.category && (
                <span className="rounded-full bg-emerald-500/10 px-2 py-0.5 font-medium text-emerald-700 dark:text-emerald-400">
                    {post.category.name}
                </span>
            )}
            {post.published_label && (
                <span className="inline-flex items-center gap-1">
                    <CalendarDays className="size-3.5" />
                    {post.published_label}
                </span>
            )}
            <span className="inline-flex items-center gap-1">
                <Clock className="size-3.5" />
                {post.reading_minutes} min read
            </span>
        </div>
    );
}

function PostCard({ post }: { post: Card }) {
    return (
        <Link
            href={`/blog/${post.slug}`}
            className="group flex flex-col overflow-hidden rounded-2xl border border-border bg-card shadow-sm transition-all duration-200 hover:-translate-y-1 hover:border-emerald-500/30 hover:shadow-xl hover:shadow-emerald-600/5"
        >
            {post.cover_url ? (
                <img
                    src={post.cover_url}
                    alt=""
                    className="aspect-[16/9] w-full object-cover"
                />
            ) : (
                <div className="aspect-[16/9] w-full bg-gradient-to-br from-emerald-500/20 to-teal-500/10" />
            )}
            <div className="flex flex-1 flex-col gap-3 p-5">
                <Meta post={post} />
                <h3 className="font-semibold tracking-tight transition-colors group-hover:text-emerald-700 dark:group-hover:text-emerald-400">
                    {post.title}
                </h3>
                {post.excerpt && (
                    <p className="line-clamp-2 text-sm text-muted-foreground">
                        {post.excerpt}
                    </p>
                )}
                {post.author && (
                    <p className="mt-auto pt-1 text-xs text-muted-foreground">
                        By {post.author}
                    </p>
                )}
            </div>
        </Link>
    );
}

export default function BlogIndex({
    posts,
    featured,
    categories,
    activeCategory,
}: Props) {
    return (
        <>
            <Head title="Blog — Bloom">
                <meta
                    name="description"
                    content="Fundraising playbooks, product updates, and stories from the Bloom team."
                />
            </Head>

            <section className="relative overflow-hidden border-b border-border/60">
                <GlowField variant="top" />
                <GridPattern className="opacity-40" />
                <Container className="relative flex flex-col items-center gap-5 py-16 text-center sm:py-20">
                    <Eyebrow>The Bloom blog</Eyebrow>
                    <h1 className="max-w-3xl text-4xl font-semibold tracking-tight text-balance sm:text-5xl">
                        Ideas to help you{' '}
                        <span className="text-gradient-brand">raise more.</span>
                    </h1>
                    <p className="max-w-2xl text-lg text-muted-foreground">
                        Fundraising playbooks, product updates, and stories from
                        the Bloom team.
                    </p>
                </Container>
            </section>

            <Container className="flex flex-col gap-10 py-14">
                {/* Category filter */}
                {categories.length > 0 && (
                    <div className="flex flex-wrap items-center justify-center gap-2">
                        <Link
                            href="/blog"
                            className={cn(
                                'rounded-full border px-3 py-1 text-sm font-medium transition-colors',
                                activeCategory === null
                                    ? 'border-transparent bg-foreground text-background'
                                    : 'border-border text-muted-foreground hover:bg-muted',
                            )}
                        >
                            All
                        </Link>
                        {categories.map((c) => (
                            <Link
                                key={c.slug}
                                href={`/blog?category=${c.slug}`}
                                className={cn(
                                    'rounded-full border px-3 py-1 text-sm font-medium transition-colors',
                                    activeCategory === c.slug
                                        ? 'border-transparent bg-foreground text-background'
                                        : 'border-border text-muted-foreground hover:bg-muted',
                                )}
                            >
                                {c.name}
                            </Link>
                        ))}
                    </div>
                )}

                {/* Featured */}
                {featured && (
                    <Link
                        href={`/blog/${featured.slug}`}
                        className="group grid gap-6 overflow-hidden rounded-3xl border border-border bg-card shadow-sm transition-all duration-200 hover:border-emerald-500/30 hover:shadow-xl hover:shadow-emerald-600/5 lg:grid-cols-2"
                    >
                        {featured.cover_url ? (
                            <img
                                src={featured.cover_url}
                                alt=""
                                className="h-full max-h-80 w-full object-cover"
                            />
                        ) : (
                            <div className="min-h-56 w-full bg-gradient-to-br from-emerald-500/20 to-teal-500/10" />
                        )}
                        <div className="flex flex-col justify-center gap-4 p-8">
                            <span className="inline-flex w-fit items-center gap-1.5 rounded-full bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                                Featured
                            </span>
                            <Meta post={featured} />
                            <h2 className="text-2xl font-semibold tracking-tight">
                                {featured.title}
                            </h2>
                            {featured.excerpt && (
                                <p className="text-muted-foreground">
                                    {featured.excerpt}
                                </p>
                            )}
                            <span className="inline-flex items-center gap-1 text-sm font-semibold text-emerald-700 transition-all group-hover:gap-2 dark:text-emerald-400">
                                Read article
                                <ArrowRight className="size-4" />
                            </span>
                        </div>
                    </Link>
                )}

                {posts.total === 0 ? (
                    <div className="rounded-2xl border border-dashed border-border py-20 text-center text-muted-foreground">
                        No posts published yet — check back soon.
                    </div>
                ) : (
                    <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {posts.data.map((post) => (
                            <PostCard key={post.slug} post={post} />
                        ))}
                    </div>
                )}

                {posts.total > 0 && <Pagination page={posts} />}
            </Container>
        </>
    );
}
