import { Head, Link } from '@inertiajs/react';
import { ArrowRight, CalendarDays, HeartHandshake } from 'lucide-react';

type Branding = {
    primary_color: string;
    logo_url: string | null;
    favicon_url: string | null;
    font_stack: string;
    font_google: string | null;
};

type CampaignCard = {
    title: string;
    slug: string;
    summary: string | null;
    goal_amount: number;
    currency: string;
    status: string;
    image_url: string | null;
    raised: number;
    donations_count: number;
    deadline: string | null;
};

type Props = {
    tenant: { name: string; branding: Branding };
    seo: {
        title: string;
        description: string | null;
        canonical: string;
        url: string;
    };
    campaigns: CampaignCard[];
    stats: { total_raised: number; campaigns: number };
};

function money(cents: number, currency = 'USD'): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
        maximumFractionDigits: 0,
    }).format(cents / 100);
}

function Card({ campaign, brand }: { campaign: CampaignCard; brand: string }) {
    const pct =
        campaign.goal_amount > 0
            ? Math.min(
                  100,
                  Math.round((campaign.raised / campaign.goal_amount) * 100),
              )
            : 0;
    const done = campaign.status === 'completed';

    return (
        <Link
            href={`/c/${campaign.slug}`}
            className="group flex flex-col overflow-hidden rounded-2xl border border-border bg-card shadow-sm transition-all duration-200 hover:-translate-y-1 hover:shadow-xl"
        >
            {campaign.image_url ? (
                <img
                    src={campaign.image_url}
                    alt=""
                    className="aspect-[16/9] w-full object-cover"
                />
            ) : (
                <div
                    className="aspect-[16/9] w-full"
                    style={{
                        background: `linear-gradient(135deg, ${brand}, ${brand}22)`,
                    }}
                />
            )}
            <div className="flex flex-1 flex-col gap-3 p-5">
                <div className="flex items-center justify-between">
                    <h3 className="font-semibold tracking-tight">
                        {campaign.title}
                    </h3>
                    {done && (
                        <span className="rounded-full bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground">
                            Completed
                        </span>
                    )}
                </div>
                {campaign.summary && (
                    <p className="line-clamp-2 text-sm text-muted-foreground">
                        {campaign.summary}
                    </p>
                )}
                <div className="mt-auto flex flex-col gap-2">
                    <div className="flex items-baseline justify-between">
                        <span className="text-lg font-semibold tabular-nums">
                            {money(campaign.raised, campaign.currency)}
                        </span>
                        <span className="text-xs text-muted-foreground">
                            of {money(campaign.goal_amount, campaign.currency)}
                        </span>
                    </div>
                    <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                        <div
                            className="h-full rounded-full transition-all"
                            style={{ width: `${pct}%`, background: brand }}
                        />
                    </div>
                    <div className="flex items-center justify-between text-xs text-muted-foreground">
                        <span className="flex items-center gap-1">
                            <HeartHandshake className="size-3.5" />
                            {campaign.donations_count}{' '}
                            {campaign.donations_count === 1 ? 'gift' : 'gifts'}
                        </span>
                        {campaign.deadline && (
                            <span className="flex items-center gap-1">
                                <CalendarDays className="size-3.5" />
                                {new Date(campaign.deadline).toLocaleDateString()}
                            </span>
                        )}
                    </div>
                    <span
                        className="mt-1 inline-flex items-center gap-1 text-sm font-semibold transition-all group-hover:gap-2"
                        style={{ color: brand }}
                    >
                        {done ? 'View campaign' : 'Donate'}
                        <ArrowRight className="size-4" />
                    </span>
                </div>
            </div>
        </Link>
    );
}

export default function PublicCampaigns({
    tenant,
    seo,
    campaigns,
    stats,
}: Props) {
    const brand = tenant.branding.primary_color;

    return (
        <div
            className="min-h-screen bg-muted/30 text-foreground"
            style={{ fontFamily: tenant.branding.font_stack }}
        >
            <Head title={seo.title}>
                {seo.description && (
                    <meta name="description" content={seo.description} />
                )}
                <link rel="canonical" href={seo.canonical} />
                {tenant.branding.favicon_url && (
                    <link rel="icon" href={tenant.branding.favicon_url} />
                )}
                {tenant.branding.font_google && (
                    <link
                        rel="stylesheet"
                        href={`https://fonts.googleapis.com/css2?family=${tenant.branding.font_google}&display=swap`}
                    />
                )}
                <meta property="og:type" content="website" />
                <meta property="og:title" content={seo.title} />
                {seo.description && (
                    <meta property="og:description" content={seo.description} />
                )}
                <meta property="og:url" content={seo.url} />
            </Head>

            <header className="border-b border-border bg-background">
                <div className="mx-auto flex h-14 max-w-5xl items-center gap-2 px-4">
                    {tenant.branding.logo_url ? (
                        <img
                            src={tenant.branding.logo_url}
                            alt={tenant.name}
                            className="h-8 w-auto"
                        />
                    ) : (
                        <span
                            className="flex size-8 items-center justify-center rounded-lg text-sm font-bold text-white"
                            style={{ background: brand }}
                        >
                            {tenant.name.charAt(0)}
                        </span>
                    )}
                    <span className="font-semibold">{tenant.name}</span>
                </div>
            </header>

            <main className="mx-auto max-w-5xl px-4 py-12">
                <div className="flex flex-col gap-2">
                    <h1 className="text-3xl font-semibold tracking-tight sm:text-4xl">
                        Our campaigns
                    </h1>
                    <p className="text-muted-foreground">
                        {stats.campaigns}{' '}
                        {stats.campaigns === 1 ? 'campaign' : 'campaigns'} ·{' '}
                        {money(stats.total_raised)} raised so far. Thank you for
                        your support.
                    </p>
                </div>

                {campaigns.length === 0 ? (
                    <div className="mt-10 rounded-2xl border border-dashed border-border py-20 text-center text-muted-foreground">
                        No campaigns are live right now — check back soon.
                    </div>
                ) : (
                    <div className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {campaigns.map((campaign) => (
                            <Card
                                key={campaign.slug}
                                campaign={campaign}
                                brand={brand}
                            />
                        ))}
                    </div>
                )}
            </main>

            <footer className="border-t border-border py-8 text-center text-sm text-muted-foreground">
                Powered by {tenant.name}
            </footer>
        </div>
    );
}
