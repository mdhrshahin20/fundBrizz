import { Head } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import {
    BrandAssets,
    CampaignCard,
    CountUp,
    money,
    percentFunded,
    PublicFooter,
    PublicNav,
    Reveal,
} from '@/components/public-ui';
import type { PublicBranding, PublicCampaign } from '@/components/public-ui';

type Props = {
    tenant: { name: string; branding: PublicBranding };
    seo: {
        title: string;
        description: string | null;
        canonical: string;
        url: string;
    };
    campaigns: PublicCampaign[];
    stats: { total_raised: number; campaigns: number };
};

type SortKey = 'funded' | 'raised' | 'gifts';

const SORTS: { key: SortKey; label: string }[] = [
    { key: 'funded', label: 'Most funded' },
    { key: 'raised', label: 'Most raised' },
    { key: 'gifts', label: 'Most supporters' },
];

export default function PublicCampaigns({
    tenant,
    seo,
    campaigns,
    stats,
}: Props) {
    const brand = tenant.branding.primary_color;
    const [query, setQuery] = useState('');
    const [sort, setSort] = useState<SortKey>('funded');

    const visible = useMemo(() => {
        const q = query.trim().toLowerCase();
        const filtered = q
            ? campaigns.filter(
                  (c) =>
                      c.title.toLowerCase().includes(q) ||
                      (c.summary ?? '').toLowerCase().includes(q),
              )
            : campaigns.slice();

        return filtered.sort((a, b) => {
            if (sort === 'raised') {
                return b.raised - a.raised;
            }

            if (sort === 'gifts') {
                return b.donations_count - a.donations_count;
            }

            return percentFunded(b) - percentFunded(a);
        });
    }, [campaigns, query, sort]);

    return (
        <div
            className="min-h-screen bg-background text-foreground"
            style={{ fontFamily: tenant.branding.font_stack }}
        >
            <Head title={seo.title}>
                {seo.description && (
                    <meta name="description" content={seo.description} />
                )}
                <link rel="canonical" href={seo.canonical} />
                <meta property="og:type" content="website" />
                <meta property="og:title" content={seo.title} />
                {seo.description && (
                    <meta property="og:description" content={seo.description} />
                )}
                <meta property="og:url" content={seo.url} />
            </Head>
            <BrandAssets branding={tenant.branding} />

            <PublicNav
                tenant={tenant}
                campaignsUrl={seo.url}
                active="campaigns"
            />

            {/* Header band */}
            <section
                className="border-b border-border/60"
                style={{
                    backgroundImage: `radial-gradient(48rem 24rem at 100% -20%, ${brand}1f, transparent 60%)`,
                }}
            >
                <div className="mx-auto max-w-6xl px-4 py-14">
                    <h1 className="text-3xl font-extrabold tracking-tight sm:text-4xl">
                        Our campaigns
                    </h1>
                    <p className="mt-2 max-w-xl text-muted-foreground">
                        Browse every cause and support what matters to you.
                    </p>
                    <div className="mt-6 flex flex-wrap gap-6 text-sm">
                        <span>
                            <CountUp
                                value={stats.total_raised}
                                format={(n) => money(n)}
                                className="text-2xl font-extrabold tabular-nums"
                            />
                            <span className="ml-1.5 text-muted-foreground">
                                raised
                            </span>
                        </span>
                        <span>
                            <CountUp
                                value={stats.campaigns}
                                className="text-2xl font-extrabold tabular-nums"
                            />
                            <span className="ml-1.5 text-muted-foreground">
                                {stats.campaigns === 1
                                    ? 'campaign'
                                    : 'campaigns'}
                            </span>
                        </span>
                    </div>
                </div>
            </section>

            <main className="mx-auto max-w-6xl px-4 py-10">
                {/* Search + sort toolbar */}
                {campaigns.length > 0 && (
                    <div className="mb-8 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div className="relative w-full sm:max-w-xs">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <input
                                type="search"
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                placeholder="Search campaigns…"
                                className="h-10 w-full rounded-full border border-input bg-background pr-4 pl-9 text-sm shadow-sm focus:ring-2 focus:outline-none"
                                style={{ ['--tw-ring-color' as string]: brand }}
                            />
                        </div>
                        <div className="flex gap-1.5">
                            {SORTS.map((s) => (
                                <button
                                    key={s.key}
                                    type="button"
                                    onClick={() => setSort(s.key)}
                                    className="rounded-full border px-3.5 py-1.5 text-sm font-medium transition-colors"
                                    style={
                                        sort === s.key
                                            ? {
                                                  background: brand,
                                                  borderColor: brand,
                                                  color: '#fff',
                                              }
                                            : undefined
                                    }
                                >
                                    {s.label}
                                </button>
                            ))}
                        </div>
                    </div>
                )}

                {visible.length === 0 ? (
                    <div className="rounded-3xl border border-dashed border-border py-20 text-center text-muted-foreground">
                        {campaigns.length === 0
                            ? 'No campaigns are live right now — check back soon.'
                            : 'No campaigns match your search.'}
                    </div>
                ) : (
                    <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {visible.map((campaign, i) => (
                            <Reveal key={campaign.slug} delay={i * 50}>
                                <CampaignCard
                                    campaign={campaign}
                                    brand={brand}
                                />
                            </Reveal>
                        ))}
                    </div>
                )}
            </main>

            <PublicFooter tenant={tenant} />
        </div>
    );
}
