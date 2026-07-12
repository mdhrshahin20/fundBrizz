import { Head, Link } from '@inertiajs/react';
import { ArrowRight, HeartHandshake, Link2, Users } from 'lucide-react';
import { useState } from 'react';
import {
    BrandAssets,
    money,
    Progress,
    PublicFooter,
} from '@/components/public-ui';
import type { PublicBranding } from '@/components/public-ui';

type Props = {
    tenant: { name: string; branding: PublicBranding };
    page: {
        title: string;
        fundraiser_name: string;
        story: string | null;
        goal_amount: number;
        raised: number;
        image_url: string | null;
        donations_count: number;
        currency: string;
    };
    campaign: { title: string; slug: string };
    donateUrl: string;
    campaignsUrl: string;
};

export default function P2PPage({
    tenant,
    page,
    campaign,
    donateUrl,
    campaignsUrl,
}: Props) {
    const brand = tenant.branding.primary_color;
    const pct =
        page.goal_amount > 0
            ? Math.min(100, Math.round((page.raised / page.goal_amount) * 100))
            : 0;
    const [copied, setCopied] = useState(false);

    const copyLink = () => {
        navigator.clipboard?.writeText(window.location.href).then(() => {
            setCopied(true);
            setTimeout(() => setCopied(false), 1500);
        });
    };

    return (
        <div
            className="min-h-screen bg-muted/30 text-foreground"
            style={{ fontFamily: tenant.branding.font_stack }}
        >
            <Head title={`${page.title} · ${tenant.name}`}>
                <meta
                    name="description"
                    content={`${page.fundraiser_name} is fundraising for ${campaign.title}.`}
                />
            </Head>
            <BrandAssets branding={tenant.branding} />

            <header className="border-b border-border bg-background">
                <div className="mx-auto flex h-14 max-w-3xl items-center gap-2 px-4">
                    <Link href="/" className="flex items-center gap-2">
                        {tenant.branding.logo_url ? (
                            <img
                                src={tenant.branding.logo_url}
                                alt=""
                                className="size-7 rounded-md object-cover"
                            />
                        ) : (
                            <span
                                className="flex size-7 items-center justify-center rounded-md text-sm font-semibold text-white"
                                style={{ background: brand }}
                            >
                                {tenant.name.charAt(0).toUpperCase()}
                            </span>
                        )}
                        <span className="font-semibold">{tenant.name}</span>
                    </Link>
                </div>
            </header>

            <main className="mx-auto max-w-3xl px-4 py-8">
                {/* Cover */}
                <div className="overflow-hidden rounded-3xl border border-border bg-card shadow-sm">
                    <div
                        className="aspect-[16/7] bg-cover bg-center"
                        style={{
                            backgroundImage: page.image_url
                                ? `url(${page.image_url})`
                                : undefined,
                            backgroundColor: page.image_url
                                ? undefined
                                : `${brand}1a`,
                        }}
                    />
                    <div className="flex flex-col gap-5 p-6 sm:p-8">
                        <div className="flex items-center gap-3">
                            <span
                                className="flex size-11 items-center justify-center rounded-full text-lg font-bold text-white"
                                style={{ background: brand }}
                            >
                                {page.fundraiser_name.charAt(0).toUpperCase()}
                            </span>
                            <div>
                                <p className="text-xs text-muted-foreground">
                                    {page.fundraiser_name} is fundraising for
                                </p>
                                <Link
                                    href={`/c/${campaign.slug}`}
                                    className="inline-flex items-center gap-1 text-sm font-semibold hover:underline"
                                    style={{ color: brand }}
                                >
                                    {campaign.title}
                                    <ArrowRight className="size-3.5" />
                                </Link>
                            </div>
                        </div>

                        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
                            {page.title}
                        </h1>

                        {/* Thermometer */}
                        <div className="flex flex-col gap-2">
                            <Progress
                                value={pct}
                                brand={brand}
                                className="h-2.5"
                            />
                            <div className="flex items-baseline justify-between">
                                <span className="text-xl font-bold tabular-nums">
                                    {money(page.raised, page.currency)}
                                </span>
                                <span className="text-sm text-muted-foreground">
                                    of {money(page.goal_amount, page.currency)}{' '}
                                    · {pct}%
                                </span>
                            </div>
                            <span className="flex items-center gap-1 text-xs text-muted-foreground">
                                <Users className="size-3.5" />
                                {page.donations_count}{' '}
                                {page.donations_count === 1
                                    ? 'supporter'
                                    : 'supporters'}
                            </span>
                        </div>

                        <div className="flex flex-wrap gap-3">
                            <a
                                href={donateUrl}
                                className="inline-flex h-12 flex-1 items-center justify-center gap-2 rounded-full px-6 text-sm font-semibold text-white shadow-sm transition-transform hover:scale-[1.02]"
                                style={{
                                    backgroundImage: `linear-gradient(135deg, ${brand}, ${brand}cc)`,
                                }}
                            >
                                <HeartHandshake className="size-4" />
                                Donate
                            </a>
                            <button
                                type="button"
                                onClick={copyLink}
                                className="inline-flex h-12 items-center gap-2 rounded-full border border-input px-5 text-sm font-medium hover:bg-muted"
                            >
                                <Link2 className="size-4" />
                                {copied ? 'Copied!' : 'Share'}
                            </button>
                        </div>
                    </div>
                </div>

                {/* Story */}
                {page.story && (
                    <div className="mt-6 rounded-3xl border border-border bg-card p-6 shadow-sm sm:p-8">
                        <h2 className="mb-3 font-semibold">
                            A note from {page.fundraiser_name}
                        </h2>
                        <p className="leading-relaxed whitespace-pre-line text-muted-foreground">
                            {page.story}
                        </p>
                    </div>
                )}

                <div className="mt-6 text-center">
                    <Link
                        href={campaignsUrl}
                        className="text-sm text-muted-foreground hover:text-foreground"
                    >
                        Browse all campaigns
                    </Link>
                </div>
            </main>

            <PublicFooter tenant={tenant} />
        </div>
    );
}
