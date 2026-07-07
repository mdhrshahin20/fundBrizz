import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, CalendarDays, Clock } from 'lucide-react';
import {
    Comments,
    ShareButtons,
    TableOfContents,
    type Comment,
    type TocItem,
} from '@/components/blog-widgets';
import { CTABand, Container } from '@/components/marketing';
import { register } from '@/routes';

type RelatedCard = {
    title: string;
    slug: string;
    excerpt: string | null;
    cover_url: string | null;
    category: { name: string; slug: string } | null;
    reading_minutes: number;
    published_label: string | null;
};

type Props = {
    post: {
        title: string;
        slug: string;
        excerpt: string | null;
        body: string | null;
        toc: TocItem[];
        cover_url: string | null;
        category: { name: string; slug: string } | null;
        author: string | null;
        tags: string[];
        reading_minutes: number;
        published_at: string | null;
        published_label: string | null;
        updated_at: string | null;
    };
    seo: {
        title: string;
        description: string | null;
        canonical: string;
        og_image: string | null;
        noindex: boolean;
        url: string;
        published_time: string | null;
        modified_time: string | null;
        author: string | null;
        section: string | null;
        tags: string[];
    };
    related: RelatedCard[];
    comments: Comment[];
    shareUrl: string;
};

export default function BlogShow({ post, seo, related, comments, shareUrl }: Props) {
    const jsonLd = {
        '@context': 'https://schema.org',
        '@type': 'BlogPosting',
        headline: post.title,
        description: seo.description ?? undefined,
        image: seo.og_image ? [seo.og_image] : undefined,
        datePublished: seo.published_time ?? undefined,
        dateModified: seo.modified_time ?? undefined,
        author: seo.author
            ? { '@type': 'Person', name: seo.author }
            : { '@type': 'Organization', name: 'Bloom' },
        publisher: {
            '@type': 'Organization',
            name: 'Bloom',
        },
        mainEntityOfPage: { '@type': 'WebPage', '@id': seo.url },
        keywords: seo.tags.length ? seo.tags.join(', ') : undefined,
    };

    return (
        <>
            <Head title={seo.title}>
                {seo.description && (
                    <meta name="description" content={seo.description} />
                )}
                <link rel="canonical" href={seo.canonical} />
                {seo.noindex && <meta name="robots" content="noindex, nofollow" />}

                {/* Open Graph */}
                <meta property="og:type" content="article" />
                <meta property="og:title" content={seo.title} />
                {seo.description && (
                    <meta property="og:description" content={seo.description} />
                )}
                <meta property="og:url" content={seo.url} />
                {seo.og_image && (
                    <meta property="og:image" content={seo.og_image} />
                )}
                {seo.published_time && (
                    <meta
                        property="article:published_time"
                        content={seo.published_time}
                    />
                )}
                {seo.modified_time && (
                    <meta
                        property="article:modified_time"
                        content={seo.modified_time}
                    />
                )}
                {seo.author && (
                    <meta property="article:author" content={seo.author} />
                )}
                {seo.section && (
                    <meta property="article:section" content={seo.section} />
                )}

                {/* Twitter */}
                <meta
                    name="twitter:card"
                    content={seo.og_image ? 'summary_large_image' : 'summary'}
                />
                <meta name="twitter:title" content={seo.title} />
                {seo.description && (
                    <meta name="twitter:description" content={seo.description} />
                )}
                {seo.og_image && (
                    <meta name="twitter:image" content={seo.og_image} />
                )}

                <script
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd) }}
                />
            </Head>

            <article>
                <Container className="max-w-5xl py-12 sm:py-16">
                    <Link
                        href="/blog"
                        className="mb-8 inline-flex items-center gap-1.5 text-sm text-muted-foreground transition-colors hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        All articles
                    </Link>

                    <div className="lg:grid lg:grid-cols-[minmax(0,1fr)_13rem] lg:gap-12">
                      <div className="min-w-0">
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
                        {post.category && (
                            <Link
                                href={`/blog?category=${post.category.slug}`}
                                className="rounded-full bg-emerald-500/10 px-2.5 py-0.5 text-xs font-medium text-emerald-700 hover:bg-emerald-500/20 dark:text-emerald-400"
                            >
                                {post.category.name}
                            </Link>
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

                    <h1 className="mt-4 text-4xl font-semibold tracking-tight text-balance sm:text-5xl">
                        {post.title}
                    </h1>
                    {post.excerpt && (
                        <p className="mt-4 text-lg text-muted-foreground">
                            {post.excerpt}
                        </p>
                    )}
                    {post.author && (
                        <p className="mt-4 text-sm text-muted-foreground">
                            By{' '}
                            <span className="font-medium text-foreground">
                                {post.author}
                            </span>
                        </p>
                    )}

                    {post.cover_url && (
                        <img
                            src={post.cover_url}
                            alt=""
                            className="mt-8 aspect-[16/9] w-full rounded-2xl border border-border object-cover"
                        />
                    )}

                    <div
                        className="blog-content mt-10"
                        // Body is sanitized server-side on save.
                        dangerouslySetInnerHTML={{ __html: post.body ?? '' }}
                    />

                    <div className="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-border pt-6">
                        {post.tags.length > 0 ? (
                            <div className="flex flex-wrap gap-2">
                                {post.tags.map((t) => (
                                    <span
                                        key={t}
                                        className="rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium text-muted-foreground"
                                    >
                                        #{t}
                                    </span>
                                ))}
                            </div>
                        ) : (
                            <span />
                        )}
                        <ShareButtons url={shareUrl} title={post.title} />
                    </div>

                    <Comments postSlug={post.slug} comments={comments} />
                      </div>

                      {/* Sticky sidebar: table of contents */}
                      <aside className="hidden lg:block">
                          <div className="sticky top-24">
                              <TableOfContents items={post.toc} />
                          </div>
                      </aside>
                    </div>
                </Container>

                {related.length > 0 && (
                    <Container className="border-t border-border py-14">
                        <h2 className="mb-6 text-xl font-semibold tracking-tight">
                            Keep reading
                        </h2>
                        <div className="grid gap-6 sm:grid-cols-3">
                            {related.map((r) => (
                                <Link
                                    key={r.slug}
                                    href={`/blog/${r.slug}`}
                                    className="group flex flex-col overflow-hidden rounded-2xl border border-border bg-card shadow-sm transition-all duration-200 hover:-translate-y-1 hover:border-emerald-500/30 hover:shadow-xl hover:shadow-emerald-600/5"
                                >
                                    {r.cover_url ? (
                                        <img
                                            src={r.cover_url}
                                            alt=""
                                            className="aspect-[16/9] w-full object-cover"
                                        />
                                    ) : (
                                        <div className="aspect-[16/9] w-full bg-gradient-to-br from-emerald-500/20 to-teal-500/10" />
                                    )}
                                    <div className="flex flex-1 flex-col gap-2 p-5">
                                        <h3 className="font-semibold tracking-tight transition-colors group-hover:text-emerald-700 dark:group-hover:text-emerald-400">
                                            {r.title}
                                        </h3>
                                        {r.excerpt && (
                                            <p className="line-clamp-2 text-sm text-muted-foreground">
                                                {r.excerpt}
                                            </p>
                                        )}
                                        <span className="mt-auto inline-flex items-center gap-1 pt-1 text-sm font-semibold text-emerald-700 transition-all group-hover:gap-2 dark:text-emerald-400">
                                            Read
                                            <ArrowRight className="size-4" />
                                        </span>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </Container>
                )}
            </article>

            <CTABand
                headline="Ready to raise more?"
                subhead="Start free and publish your first campaign in minutes."
                primaryLabel="Start free"
                primaryHref={register().url}
                secondaryLabel="See pricing"
                secondaryHref="/pricing"
            />
        </>
    );
}
