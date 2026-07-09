import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    ChevronDown,
    HeartHandshake,
    Sparkles,
    Target,
    Users,
} from 'lucide-react';
import {
    BrandAssets,
    CampaignCard,
    CountUp,
    money,
    percentFunded,
    Progress,
    PublicFooter,
    PublicNav,
    Reveal,
} from '@/components/public-ui';
import type { PublicBranding, PublicCampaign } from '@/components/public-ui';

type Content = {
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

type Faq = { question: string; answer: string };

type Props = {
    tenant: { name: string; branding: PublicBranding };
    content: Content;
    faqs: Faq[];
    stats: {
        raised: number;
        campaigns: number;
        supporters: number;
        currency: string;
    };
    campaigns: PublicCampaign[];
    campaignsUrl: string;
    seo: {
        title: string;
        description: string;
        keywords: string | null;
        image: string | null;
        canonical: string;
        url: string;
        indexable: boolean;
    };
    structuredData: Record<string, unknown>;
};

export default function Home({
    tenant,
    content,
    faqs,
    stats,
    campaigns,
    campaignsUrl,
    seo,
    structuredData,
}: Props) {
    const brand = tenant.branding.primary_color;
    const { banner_url } = tenant.branding;
    const featured = campaigns[0];
    const rest = campaigns.slice(1);
    const showFaq = content.show_faq && faqs.length > 0;

    return (
        <div
            className="min-h-screen bg-background text-foreground"
            style={{ fontFamily: tenant.branding.font_stack }}
        >
            <Head title={seo.title}>
                <meta name="description" content={seo.description} />
                {seo.keywords && (
                    <meta name="keywords" content={seo.keywords} />
                )}
                {!seo.indexable && (
                    <meta name="robots" content="noindex, nofollow" />
                )}
                <link rel="canonical" href={seo.canonical} />
                <meta property="og:type" content="website" />
                <meta property="og:title" content={seo.title} />
                <meta property="og:description" content={seo.description} />
                <meta property="og:url" content={seo.url} />
                {seo.image && <meta property="og:image" content={seo.image} />}
                <meta
                    name="twitter:card"
                    content={seo.image ? 'summary_large_image' : 'summary'}
                />
                <meta name="twitter:title" content={seo.title} />
                <meta name="twitter:description" content={seo.description} />
                {seo.image && <meta name="twitter:image" content={seo.image} />}
                <script
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{
                        __html: JSON.stringify(structuredData),
                    }}
                />
            </Head>
            <BrandAssets branding={tenant.branding} />

            <PublicNav
                tenant={tenant}
                campaignsUrl={campaignsUrl}
                active="home"
            />

            {/* Hero */}
            <section className="relative overflow-hidden">
                {banner_url ? (
                    <>
                        <img
                            src={banner_url}
                            alt=""
                            className="absolute inset-0 size-full object-cover"
                        />
                        <div className="absolute inset-0 bg-gradient-to-b from-black/60 via-black/40 to-black/70" />
                    </>
                ) : (
                    <div
                        className="absolute inset-0"
                        style={{
                            backgroundImage: `radial-gradient(60rem 40rem at 15% -10%, ${brand}26, transparent 60%), radial-gradient(50rem 40rem at 100% 10%, ${brand}18, transparent 55%)`,
                        }}
                    />
                )}

                <div
                    className={`relative mx-auto max-w-3xl px-4 py-24 text-center sm:py-32 ${banner_url ? 'text-white' : ''}`}
                >
                    <Reveal>
                        <span
                            className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ${banner_url ? 'bg-white/15 text-white backdrop-blur' : ''}`}
                            style={
                                banner_url
                                    ? undefined
                                    : { background: `${brand}1a`, color: brand }
                            }
                        >
                            <Sparkles className="size-3.5" />
                            Support {tenant.name}
                        </span>
                    </Reveal>
                    <Reveal delay={80}>
                        <h1 className="mt-5 text-4xl font-extrabold tracking-tight sm:text-6xl">
                            {content.headline}
                        </h1>
                    </Reveal>
                    <Reveal delay={160}>
                        <p
                            className={`mx-auto mt-5 max-w-xl text-lg ${banner_url ? 'text-white/90' : 'text-muted-foreground'}`}
                        >
                            {content.subheadline ??
                                `Join ${stats.supporters.toLocaleString()} supporters backing ${tenant.name}. Every contribution brings us closer to our goal.`}
                        </p>
                    </Reveal>
                    <Reveal delay={240}>
                        <div className="mt-9 flex flex-wrap items-center justify-center gap-3">
                            <Link
                                href={campaignsUrl}
                                className="inline-flex h-12 items-center gap-2 rounded-full px-7 text-sm font-semibold text-white shadow-lg transition-transform hover:scale-[1.03]"
                                style={{
                                    backgroundImage: `linear-gradient(135deg, ${brand}, ${brand}cc)`,
                                }}
                            >
                                <HeartHandshake className="size-4" />
                                {content.cta_label}
                            </Link>
                            {featured && (
                                <Link
                                    href={`/c/${featured.slug}`}
                                    className={`inline-flex h-12 items-center gap-2 rounded-full border px-6 text-sm font-semibold transition-colors ${banner_url ? 'border-white/40 text-white hover:bg-white/10' : 'border-border hover:bg-muted'}`}
                                >
                                    See our campaigns
                                    <ArrowRight className="size-4" />
                                </Link>
                            )}
                        </div>
                    </Reveal>
                </div>
            </section>

            {/* Stats */}
            {content.show_stats && (
                <section className="border-y border-border/60 bg-muted/30">
                    <div className="mx-auto grid max-w-4xl grid-cols-1 gap-px sm:grid-cols-3">
                        <StatTile
                            icon={<HeartHandshake className="size-5" />}
                            brand={brand}
                            value={
                                <CountUp
                                    value={stats.raised}
                                    format={(n) =>
                                        money(n, stats.currency, true)
                                    }
                                />
                            }
                            label="Raised"
                        />
                        <StatTile
                            icon={<Target className="size-5" />}
                            brand={brand}
                            value={<CountUp value={stats.campaigns} />}
                            label="Campaigns"
                        />
                        <StatTile
                            icon={<Users className="size-5" />}
                            brand={brand}
                            value={<CountUp value={stats.supporters} />}
                            label="Supporters"
                        />
                    </div>
                </section>
            )}

            {/* About / mission */}
            {content.about_body && (
                <section className="mx-auto max-w-3xl px-4 py-16 text-center">
                    <Reveal>
                        <h2 className="text-2xl font-bold tracking-tight sm:text-3xl">
                            {content.about_title ?? `About ${tenant.name}`}
                        </h2>
                        <p className="mt-4 text-lg leading-relaxed whitespace-pre-line text-muted-foreground">
                            {content.about_body}
                        </p>
                    </Reveal>
                </section>
            )}

            {/* Featured campaign */}
            {content.show_featured && featured && (
                <section className="mx-auto max-w-6xl px-4 py-16">
                    <Reveal>
                        <FeaturedCampaign campaign={featured} brand={brand} />
                    </Reveal>
                </section>
            )}

            {/* Campaign grid */}
            <section className="mx-auto max-w-6xl px-4 pb-20">
                <div className="mb-8 flex items-end justify-between">
                    <div>
                        <h2 className="text-2xl font-bold tracking-tight sm:text-3xl">
                            {rest.length > 0
                                ? 'More ways to help'
                                : 'Our campaigns'}
                        </h2>
                        <p className="mt-1 text-muted-foreground">
                            Pick a cause that speaks to you.
                        </p>
                    </div>
                    <Link
                        href={campaignsUrl}
                        className="hidden items-center gap-1 text-sm font-semibold hover:underline sm:inline-flex"
                        style={{ color: brand }}
                    >
                        View all
                        <ArrowRight className="size-4" />
                    </Link>
                </div>

                {campaigns.length === 0 ? (
                    <div className="rounded-3xl border border-dashed border-border py-20 text-center text-muted-foreground">
                        No active campaigns right now — check back soon.
                    </div>
                ) : (
                    <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {(rest.length > 0 ? rest : campaigns).map((c, i) => (
                            <Reveal key={c.slug} delay={i * 60}>
                                <CampaignCard campaign={c} brand={brand} />
                            </Reveal>
                        ))}
                    </div>
                )}
            </section>

            {/* CTA band */}
            <section className="px-4 pb-20">
                <div
                    className="mx-auto flex max-w-5xl flex-col items-center gap-4 rounded-3xl px-6 py-14 text-center text-white"
                    style={{
                        backgroundImage: `linear-gradient(135deg, ${brand}, ${brand}bb)`,
                    }}
                >
                    <h2 className="text-2xl font-bold sm:text-3xl">
                        Your support changes lives
                    </h2>
                    <p className="max-w-md text-white/90">
                        Make a donation today and become part of our story.
                    </p>
                    <Link
                        href={campaignsUrl}
                        className="mt-2 inline-flex h-12 items-center gap-2 rounded-full bg-white px-7 text-sm font-semibold shadow-lg transition-transform hover:scale-[1.03]"
                        style={{ color: brand }}
                    >
                        <HeartHandshake className="size-4" />
                        Donate now
                    </Link>
                </div>
            </section>

            {/* FAQ (also emitted as FAQPage JSON-LD for search + answer engines) */}
            {showFaq && (
                <section className="mx-auto max-w-3xl px-4 pb-20">
                    <Reveal>
                        <h2 className="mb-6 text-center text-2xl font-bold tracking-tight sm:text-3xl">
                            Frequently asked questions
                        </h2>
                        <div className="flex flex-col gap-3">
                            {faqs.map((f, i) => (
                                <details
                                    key={i}
                                    className="group rounded-2xl border border-border bg-card p-5 shadow-sm"
                                >
                                    <summary className="flex cursor-pointer list-none items-center justify-between gap-4 font-medium">
                                        {f.question}
                                        <ChevronDown className="size-5 shrink-0 text-muted-foreground transition-transform group-open:rotate-180" />
                                    </summary>
                                    <p className="mt-3 text-sm leading-relaxed whitespace-pre-line text-muted-foreground">
                                        {f.answer}
                                    </p>
                                </details>
                            ))}
                        </div>
                    </Reveal>
                </section>
            )}

            <PublicFooter tenant={tenant} />
        </div>
    );
}

function StatTile({
    icon,
    value,
    label,
    brand,
}: {
    icon: React.ReactNode;
    value: React.ReactNode;
    label: string;
    brand: string;
}) {
    return (
        <div className="flex flex-col items-center gap-1 bg-background/60 px-4 py-8 text-center">
            <span
                className="mb-1 flex size-10 items-center justify-center rounded-xl"
                style={{ background: `${brand}1a`, color: brand }}
            >
                {icon}
            </span>
            <div className="text-3xl font-extrabold tracking-tight tabular-nums">
                {value}
            </div>
            <div className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {label}
            </div>
        </div>
    );
}

function FeaturedCampaign({
    campaign,
    brand,
}: {
    campaign: PublicCampaign;
    brand: string;
}) {
    const pct = percentFunded(campaign);

    return (
        <Link
            href={`/c/${campaign.slug}`}
            className="group grid overflow-hidden rounded-3xl border border-border/70 bg-card shadow-sm transition-all duration-300 hover:shadow-2xl md:grid-cols-2"
        >
            <div className="relative aspect-[16/10] overflow-hidden md:aspect-auto">
                {campaign.image_url ? (
                    <img
                        src={campaign.image_url}
                        alt=""
                        className="size-full object-cover transition-transform duration-500 group-hover:scale-105"
                    />
                ) : (
                    <div
                        className="size-full"
                        style={{
                            backgroundImage: `linear-gradient(135deg, ${brand}, ${brand}22)`,
                        }}
                    />
                )}
                <span
                    className="absolute top-4 left-4 rounded-full bg-white/90 px-3 py-1 text-xs font-bold tracking-wide uppercase shadow-sm backdrop-blur"
                    style={{ color: brand }}
                >
                    Featured
                </span>
            </div>
            <div className="flex flex-col justify-center gap-4 p-8">
                <h3 className="text-2xl font-bold tracking-tight">
                    {campaign.title}
                </h3>
                {campaign.summary && (
                    <p className="line-clamp-3 text-muted-foreground">
                        {campaign.summary}
                    </p>
                )}
                <Progress value={pct} brand={brand} className="h-2.5" />
                <div className="flex items-baseline justify-between">
                    <span className="text-xl font-bold tabular-nums">
                        {money(campaign.raised, campaign.currency)}
                    </span>
                    <span className="text-sm text-muted-foreground">
                        of {money(campaign.goal_amount, campaign.currency)} ·{' '}
                        {pct}%
                    </span>
                </div>
                <span
                    className="inline-flex items-center gap-1.5 text-sm font-semibold transition-all group-hover:gap-2.5"
                    style={{ color: brand }}
                >
                    <HeartHandshake className="size-4" />
                    Support this campaign
                    <ArrowRight className="size-4" />
                </span>
            </div>
        </Link>
    );
}
