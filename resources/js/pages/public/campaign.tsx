import { Head, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    CalendarDays,
    Check,
    CheckCircle2,
    Clock,
    HeartHandshake,
    Link2,
    Lock,
    Trophy,
    Users,
    XCircle,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import InputError from '@/components/input-error';
import { PublicNav } from '@/components/public-ui';
import { PushSubscribe } from '@/components/push-subscribe';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { donate } from '@/routes/public/campaign';

type Branding = {
    primary_color: string;
    secondary_color: string | null;
    logo_url: string | null;
    favicon_url: string | null;
    social_preview_url: string | null;
    font_stack: string;
    font_google: string | null;
    tagline: string | null;
};

type Campaign = {
    title: string;
    slug: string;
    summary: string | null;
    story: string | null;
    goal_amount: number;
    currency: string;
    status: string;
    template: string;
    image_url: string | null;
    deadline: string | null;
    faq: { question: string; answer: string }[];
};

type Donor = {
    id: number;
    name: string | null;
    amount: number;
    currency: string;
    donated_at: string | null;
};

type Update = {
    id: number;
    title: string;
    body: string;
    posted_at: string;
};

type WhiteLabel = {
    show_platform_credit: boolean;
    platform_name: string;
    platform_url: string;
    support_email: string | null;
    footer_note: string | null;
};

type Props = {
    tenant: {
        name: string;
        branding: Branding;
        white_label?: WhiteLabel;
        push_public_key?: string | null;
    };
    seo: {
        title: string;
        description: string | null;
        canonical: string;
        url: string;
        image: string | null;
    };
    campaign: Campaign;
    raised: number;
    donationsCount: number;
    recentDonors: Donor[];
    updates: Update[];
    acceptsDonations: boolean;
    presetAmount: number | null;
    paymentMode: 'stripe' | 'paypal' | 'offline' | 'demo';
    justDonated: { amount: number; currency: string } | null;
    pledged: {
        amount: number;
        currency: string;
        instructions: string | null;
    } | null;
    cancelled: boolean;
    p2p: { start_url: string; fundraiser: string | null };
    leaderboard: {
        name: string;
        title: string;
        slug: string;
        raised: number;
    }[];
};

const PRESETS = [2500, 5000, 10000, 25000];
const FEE_PERCENT = 0.029;
const FEE_FIXED = 30; // cents

const controlClass =
    'h-10 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring';

function money(cents: number, currency = 'USD'): string {
    try {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency,
            maximumFractionDigits: cents % 100 === 0 ? 0 : 2,
        }).format(cents / 100);
    } catch {
        return `${currency} ${(cents / 100).toFixed(2)}`;
    }
}

/** The campaign cover — its uploaded image, or a branded gradient fallback. */
function Cover({
    image,
    brand,
    className,
    ratio = 'aspect-[16/7]',
}: {
    image: string | null;
    brand: string;
    className?: string;
    ratio?: string;
}) {
    return (
        <div
            className={cn(
                'w-full overflow-hidden rounded-2xl',
                ratio,
                className,
            )}
            style={
                image
                    ? undefined
                    : {
                          background: `linear-gradient(135deg, ${brand}33, ${brand}14)`,
                      }
            }
        >
            {image && (
                <img src={image} alt="" className="size-full object-cover" />
            )}
        </div>
    );
}

export default function PublicCampaign({
    tenant,
    seo,
    campaign,
    raised,
    donationsCount,
    recentDonors,
    updates,
    acceptsDonations,
    presetAmount,
    paymentMode,
    justDonated,
    pledged,
    cancelled,
    p2p,
    leaderboard,
}: Props) {
    const brand = tenant.branding.primary_color;
    const cur = campaign.currency;

    const initialAmount =
        presetAmount && presetAmount > 0 ? presetAmount : PRESETS[1];

    const [step, setStep] = useState(0);
    const [preset, setPreset] = useState<number | null>(
        PRESETS.includes(initialAmount) ? initialAmount : null,
    );
    const [amountInput, setAmountInput] = useState(String(initialAmount / 100));
    const [coverFee, setCoverFee] = useState(false);
    const [dedicate, setDedicate] = useState(false);
    const [tributeName, setTributeName] = useState('');
    const [copied, setCopied] = useState(false);

    const form = useForm({
        amount: '',
        frequency: 'one_time',
        is_anonymous: false as boolean,
        name: '',
        email: '',
        message: '',
    });
    const { data, setData, errors, processing } = form;

    const baseCents = Math.max(
        0,
        Math.round(parseFloat(amountInput || '0') * 100),
    );
    const feeCents = coverFee
        ? Math.round(baseCents * FEE_PERCENT) + FEE_FIXED
        : 0;
    const totalCents = baseCents + feeCents;

    // Animate the progress bar to its value on mount.
    const pct = useMemo(
        () =>
            campaign.goal_amount > 0
                ? Math.min(
                      100,
                      Math.round((raised / campaign.goal_amount) * 100),
                  )
                : 0,
        [raised, campaign.goal_amount],
    );
    const [barWidth, setBarWidth] = useState(0);
    useEffect(() => {
        const t = setTimeout(() => setBarWidth(pct), 150);

        return () => clearTimeout(t);
    }, [pct]);

    const choosePreset = (cents: number) => {
        setPreset(cents);
        setAmountInput(String(cents / 100));
    };

    const composedMessage = () => {
        const parts: string[] = [];

        if (dedicate && tributeName.trim()) {
            parts.push(`Dedicated to ${tributeName.trim()}.`);
        }

        if (data.message.trim()) {
            parts.push(data.message.trim());
        }

        return parts.join(' ');
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({
            ...d,
            amount: (totalCents / 100).toFixed(2),
            message: composedMessage(),
        }));
        form.post(donate(campaign.slug).url, { preserveScroll: true });
    };

    const copyLink = () => {
        navigator.clipboard?.writeText(seo.url).then(() => {
            setCopied(true);
            setTimeout(() => setCopied(false), 1500);
        });
    };

    // Use the server-provided canonical URL (not window.location) so the share
    // links match between SSR and hydration.
    const shareUrl = encodeURIComponent(seo.url);
    const shareText = encodeURIComponent(`Support ${campaign.title}`);

    const jsonLd = {
        '@context': 'https://schema.org',
        '@type': 'DonateAction',
        name: campaign.title,
        description: seo.description ?? undefined,
        url: seo.url,
        recipient: { '@type': 'Organization', name: tenant.name },
        ...(campaign.image_url ? { image: seo.image ?? undefined } : {}),
    };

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
                {(seo.image || tenant.branding.social_preview_url) && (
                    <meta
                        property="og:image"
                        content={
                            seo.image ??
                            tenant.branding.social_preview_url ??
                            ''
                        }
                    />
                )}
                <meta
                    name="twitter:card"
                    content={seo.image ? 'summary_large_image' : 'summary'}
                />
                <meta name="twitter:title" content={seo.title} />
                {seo.description && (
                    <meta
                        name="twitter:description"
                        content={seo.description}
                    />
                )}
                {seo.image && <meta name="twitter:image" content={seo.image} />}
                <script
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd) }}
                />
            </Head>

            <PublicNav tenant={tenant} campaignsUrl="/c" active="campaigns" />

            <main className="mx-auto max-w-5xl px-4 py-8 pb-24 lg:pb-8">
                {p2p.fundraiser && (
                    <div
                        className="mb-6 flex items-center gap-3 rounded-2xl border px-5 py-4 text-sm"
                        style={{
                            borderColor: `${brand}55`,
                            background: `${brand}12`,
                        }}
                    >
                        <Users
                            className="size-5 shrink-0"
                            style={{ color: brand }}
                        />
                        <p>
                            You're supporting <strong>{p2p.fundraiser}</strong>
                            's fundraising page — your gift is credited to them.
                        </p>
                    </div>
                )}
                {justDonated && (
                    <div className="mb-6 flex items-center gap-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-5 py-4 text-emerald-700 dark:text-emerald-400">
                        <CheckCircle2 className="size-5 shrink-0" />
                        <p className="text-sm">
                            Thank you! Your gift of{' '}
                            <strong>
                                {money(
                                    justDonated.amount,
                                    justDonated.currency,
                                )}
                            </strong>{' '}
                            was received.
                        </p>
                    </div>
                )}

                {pledged && (
                    <div className="mb-6 flex items-start gap-3 rounded-2xl border border-sky-500/30 bg-sky-500/10 px-5 py-4 text-sky-800 dark:text-sky-300">
                        <Clock className="mt-0.5 size-5 shrink-0" />
                        <div className="text-sm">
                            <p>
                                Thank you for pledging{' '}
                                <strong>
                                    {money(pledged.amount, pledged.currency)}
                                </strong>
                                . To complete your gift, please follow the
                                payment instructions below.
                            </p>
                            {pledged.instructions && (
                                <p className="mt-2 rounded-lg bg-background/60 px-3 py-2 font-medium whitespace-pre-line">
                                    {pledged.instructions}
                                </p>
                            )}
                        </div>
                    </div>
                )}

                {cancelled && !justDonated && (
                    <div className="mb-6 flex items-center gap-3 rounded-2xl border border-border bg-muted/50 px-5 py-4 text-muted-foreground">
                        <XCircle className="size-5 shrink-0" />
                        <p className="text-sm">
                            Your payment was cancelled — no charge was made. You
                            can try again whenever you're ready.
                        </p>
                    </div>
                )}

                {/* Hero template: full-bleed cover with an overlaid title. */}
                {campaign.template === 'hero' && (
                    <div className="relative mb-8 overflow-hidden rounded-3xl">
                        <div className="aspect-[16/9] w-full sm:aspect-[21/9]">
                            {campaign.image_url ? (
                                <img
                                    src={campaign.image_url}
                                    alt=""
                                    className="size-full object-cover"
                                />
                            ) : (
                                <div
                                    className="size-full"
                                    style={{
                                        background: `linear-gradient(135deg, ${brand}, ${brand}88)`,
                                    }}
                                />
                            )}
                        </div>
                        <div className="absolute inset-0 flex flex-col justify-end bg-gradient-to-t from-black/70 via-black/20 to-transparent p-6 sm:p-10">
                            <h1 className="max-w-3xl text-3xl font-bold tracking-tight text-balance text-white sm:text-4xl">
                                {campaign.title}
                            </h1>
                            {campaign.summary && (
                                <p className="mt-2 max-w-2xl text-white/85">
                                    {campaign.summary}
                                </p>
                            )}
                        </div>
                    </div>
                )}

                <div className="grid gap-8 lg:grid-cols-[1fr_400px]">
                    {/* Story column */}
                    <div className="flex flex-col gap-6">
                        {campaign.template !== 'hero' && (
                            <>
                                {/* Story template shows the cover first, above the title. */}
                                {campaign.template === 'story' && (
                                    <Cover
                                        image={campaign.image_url}
                                        brand={brand}
                                        ratio="aspect-[16/9]"
                                    />
                                )}

                                <div
                                    className={cn(
                                        campaign.template === 'minimal' &&
                                            'text-center',
                                    )}
                                >
                                    <h1 className="text-3xl font-bold tracking-tight">
                                        {campaign.title}
                                    </h1>
                                    {campaign.summary && (
                                        <p className="mt-2 text-lg text-muted-foreground">
                                            {campaign.summary}
                                        </p>
                                    )}
                                </div>

                                {/* Classic shows the cover below the title; minimal shows a slim one only when an image exists. */}
                                {campaign.template === 'classic' && (
                                    <Cover
                                        image={campaign.image_url}
                                        brand={brand}
                                    />
                                )}
                                {campaign.template === 'minimal' &&
                                    campaign.image_url && (
                                        <Cover
                                            image={campaign.image_url}
                                            brand={brand}
                                            ratio="aspect-[21/9]"
                                        />
                                    )}
                            </>
                        )}

                        {campaign.story && (
                            <div className="prose prose-sm max-w-none leading-relaxed whitespace-pre-line text-foreground/90">
                                {campaign.story}
                            </div>
                        )}

                        {/* Updates timeline */}
                        {updates.length > 0 && (
                            <div className="rounded-2xl border border-border bg-background p-5">
                                <h2 className="mb-4 font-medium">
                                    Campaign updates
                                </h2>
                                <ol className="flex flex-col gap-5">
                                    {updates.map((u) => (
                                        <li
                                            key={u.id}
                                            className="relative border-l-2 pl-4"
                                            style={{ borderColor: brand }}
                                        >
                                            <span
                                                className="absolute top-1.5 -left-[5px] size-2 rounded-full"
                                                style={{ background: brand }}
                                            />
                                            <div className="text-xs text-muted-foreground">
                                                {new Date(
                                                    u.posted_at,
                                                ).toLocaleDateString()}
                                            </div>
                                            <div className="font-medium">
                                                {u.title}
                                            </div>
                                            <p className="mt-1 text-sm whitespace-pre-line text-muted-foreground">
                                                {u.body}
                                            </p>
                                        </li>
                                    ))}
                                </ol>
                            </div>
                        )}

                        {/* FAQ */}
                        {campaign.faq.length > 0 && (
                            <div className="rounded-2xl border border-border bg-background p-5">
                                <h2 className="mb-3 font-medium">
                                    Frequently asked questions
                                </h2>
                                <div className="divide-y divide-border">
                                    {campaign.faq.map((item, i) => (
                                        <details key={i} className="group py-3">
                                            <summary className="flex cursor-pointer list-none items-center justify-between gap-2 text-sm font-medium">
                                                {item.question}
                                                <span
                                                    className="text-muted-foreground transition-transform group-open:rotate-45"
                                                    aria-hidden
                                                >
                                                    +
                                                </span>
                                            </summary>
                                            <p className="mt-2 text-sm whitespace-pre-line text-muted-foreground">
                                                {item.answer}
                                            </p>
                                        </details>
                                    ))}
                                </div>
                            </div>
                        )}

                        {/* Recent donors */}
                        <div className="rounded-2xl border border-border bg-background p-5">
                            <h2 className="mb-4 flex items-center gap-2 font-medium">
                                <Users className="size-4" />
                                Recent supporters
                            </h2>
                            {recentDonors.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Be the first to donate.
                                </p>
                            ) : (
                                <ul className="flex flex-col gap-3">
                                    {recentDonors.map((d) => (
                                        <li
                                            key={d.id}
                                            className="flex items-center gap-3"
                                        >
                                            <span
                                                className="flex size-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold text-white"
                                                style={{ background: brand }}
                                            >
                                                {(d.name ?? 'A')
                                                    .charAt(0)
                                                    .toUpperCase()}
                                            </span>
                                            <div className="flex-1 text-sm">
                                                <span className="font-medium">
                                                    {d.name ?? 'Anonymous'}
                                                </span>
                                                <span className="text-muted-foreground">
                                                    {' '}
                                                    donated{' '}
                                                    {money(
                                                        d.amount,
                                                        d.currency,
                                                    )}
                                                </span>
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>

                        {/* Top peer-to-peer fundraisers */}
                        {leaderboard.length > 0 && (
                            <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                                <h3 className="mb-3 flex items-center gap-2 font-semibold">
                                    <Trophy
                                        className="size-4"
                                        style={{ color: brand }}
                                    />
                                    Top fundraisers
                                </h3>
                                <ol className="flex flex-col gap-1">
                                    {leaderboard.map((f, i) => (
                                        <li key={f.slug}>
                                            <a
                                                href={`/p/${f.slug}`}
                                                className="flex items-center gap-3 rounded-lg px-2 py-2 hover:bg-muted"
                                            >
                                                <span
                                                    className="flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white"
                                                    style={{
                                                        background: brand,
                                                    }}
                                                >
                                                    {i + 1}
                                                </span>
                                                <span className="min-w-0 flex-1 truncate text-sm font-medium">
                                                    {f.name}
                                                </span>
                                                <span className="text-sm font-semibold tabular-nums">
                                                    {money(f.raised, cur)}
                                                </span>
                                            </a>
                                        </li>
                                    ))}
                                </ol>
                            </div>
                        )}

                        {/* Peer-to-peer: start your own page */}
                        {acceptsDonations && (
                            <div
                                className="flex flex-col gap-3 rounded-2xl border p-5 sm:flex-row sm:items-center sm:justify-between"
                                style={{
                                    borderColor: `${brand}55`,
                                    background: `${brand}0d`,
                                }}
                            >
                                <div>
                                    <p className="flex items-center gap-2 font-semibold">
                                        <Users
                                            className="size-4"
                                            style={{ color: brand }}
                                        />
                                        Fundraise for this campaign
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        Start your own page and rally your
                                        friends — every gift counts toward the
                                        goal.
                                    </p>
                                </div>
                                <a
                                    href={p2p.start_url}
                                    className="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-full px-5 text-sm font-semibold text-white"
                                    style={{ background: brand }}
                                >
                                    <HeartHandshake className="size-4" />
                                    Start your page
                                </a>
                            </div>
                        )}

                        {/* Share */}
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="text-sm text-muted-foreground">
                                Share:
                            </span>
                            <a
                                href={`https://twitter.com/intent/tweet?text=${shareText}&url=${shareUrl}`}
                                target="_blank"
                                rel="noreferrer"
                                className="rounded-md border border-border px-3 py-1.5 text-sm font-medium hover:bg-muted"
                            >
                                X
                            </a>
                            <a
                                href={`https://www.facebook.com/sharer/sharer.php?u=${shareUrl}`}
                                target="_blank"
                                rel="noreferrer"
                                className="rounded-md border border-border px-3 py-1.5 text-sm font-medium hover:bg-muted"
                            >
                                Facebook
                            </a>
                            <button
                                type="button"
                                onClick={copyLink}
                                className="inline-flex items-center gap-1.5 rounded-md border border-border px-3 py-1.5 text-sm font-medium hover:bg-muted"
                            >
                                {copied ? (
                                    <Check className="size-3.5" />
                                ) : (
                                    <Link2 className="size-3.5" />
                                )}
                                {copied ? 'Copied' : 'Copy link'}
                            </button>
                        </div>
                    </div>

                    {/* Donation panel */}
                    <div className="lg:sticky lg:top-8 lg:self-start">
                        <div className="flex flex-col gap-5 rounded-2xl border border-border bg-background p-6 shadow-sm">
                            <div>
                                <div className="flex items-baseline justify-between">
                                    <span className="text-2xl font-bold tracking-tight">
                                        {money(raised, cur)}
                                    </span>
                                    <span className="text-sm text-muted-foreground">
                                        of {money(campaign.goal_amount, cur)}
                                    </span>
                                </div>
                                <div className="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-muted">
                                    <div
                                        className="h-full rounded-full transition-[width] duration-1000 ease-out"
                                        style={{
                                            width: `${barWidth}%`,
                                            background: brand,
                                        }}
                                    />
                                </div>
                                <div className="mt-2 flex items-center justify-between text-xs text-muted-foreground">
                                    <span className="flex items-center gap-1">
                                        <HeartHandshake className="size-3.5" />
                                        {donationsCount}{' '}
                                        {donationsCount === 1
                                            ? 'donation'
                                            : 'donations'}
                                    </span>
                                    {campaign.deadline && (
                                        <span className="flex items-center gap-1">
                                            <CalendarDays className="size-3.5" />
                                            {new Date(
                                                campaign.deadline,
                                            ).toLocaleDateString()}
                                        </span>
                                    )}
                                </div>
                            </div>

                            {!acceptsDonations ? (
                                <div className="rounded-lg border border-border bg-muted/40 px-4 py-6 text-center text-sm text-muted-foreground">
                                    This campaign isn’t accepting donations
                                    right now.
                                </div>
                            ) : (
                                <form
                                    onSubmit={submit}
                                    className="flex flex-col gap-4 border-t border-border pt-5"
                                >
                                    {/* Step indicator */}
                                    <div className="flex items-center gap-2">
                                        {['Amount', 'Details', 'Review'].map(
                                            (label, i) => (
                                                <div
                                                    key={label}
                                                    className="flex flex-1 items-center gap-2"
                                                >
                                                    <div
                                                        className="flex size-6 items-center justify-center rounded-full text-xs font-semibold"
                                                        style={
                                                            i <= step
                                                                ? {
                                                                      background:
                                                                          brand,
                                                                      color: '#fff',
                                                                  }
                                                                : {
                                                                      background:
                                                                          'var(--muted)',
                                                                  }
                                                        }
                                                    >
                                                        {i < step ? (
                                                            <Check className="size-3.5" />
                                                        ) : (
                                                            i + 1
                                                        )}
                                                    </div>
                                                    {i < 2 && (
                                                        <div
                                                            className="h-0.5 flex-1 rounded-full bg-muted"
                                                            style={
                                                                i < step
                                                                    ? {
                                                                          background:
                                                                              brand,
                                                                      }
                                                                    : undefined
                                                            }
                                                        />
                                                    )}
                                                </div>
                                            ),
                                        )}
                                    </div>

                                    {/* Step 1: amount + frequency */}
                                    {step === 0 && (
                                        <div className="flex flex-col gap-4">
                                            <div className="flex rounded-lg border border-border p-1 text-sm">
                                                {[
                                                    {
                                                        v: 'one_time',
                                                        label: 'One-time',
                                                    },
                                                    {
                                                        v: 'monthly',
                                                        label: 'Monthly',
                                                    },
                                                ].map((f) => {
                                                    const on =
                                                        data.frequency === f.v;

                                                    return (
                                                        <button
                                                            key={f.v}
                                                            type="button"
                                                            onClick={() =>
                                                                setData(
                                                                    'frequency',
                                                                    f.v,
                                                                )
                                                            }
                                                            className="flex-1 rounded-md py-1.5 text-center font-medium transition-colors"
                                                            style={
                                                                on
                                                                    ? {
                                                                          background:
                                                                              brand,
                                                                          color: '#fff',
                                                                      }
                                                                    : undefined
                                                            }
                                                        >
                                                            {f.label}
                                                        </button>
                                                    );
                                                })}
                                            </div>

                                            <div className="grid grid-cols-2 gap-2">
                                                {PRESETS.map((cents) => {
                                                    const on = preset === cents;

                                                    return (
                                                        <button
                                                            key={cents}
                                                            type="button"
                                                            onClick={() =>
                                                                choosePreset(
                                                                    cents,
                                                                )
                                                            }
                                                            className={`rounded-lg border py-2 text-sm font-medium transition-colors ${
                                                                on
                                                                    ? 'text-white'
                                                                    : 'border-border hover:bg-muted'
                                                            }`}
                                                            style={
                                                                on
                                                                    ? {
                                                                          background:
                                                                              brand,
                                                                          borderColor:
                                                                              brand,
                                                                      }
                                                                    : undefined
                                                            }
                                                        >
                                                            {money(cents, cur)}
                                                        </button>
                                                    );
                                                })}
                                            </div>

                                            <div className="grid gap-1.5">
                                                <Label htmlFor="amount">
                                                    Or enter an amount
                                                </Label>
                                                <div className="relative">
                                                    <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-muted-foreground">
                                                        $
                                                    </span>
                                                    <Input
                                                        id="amount"
                                                        type="number"
                                                        min="1"
                                                        step="0.01"
                                                        className="h-10 pl-7"
                                                        value={amountInput}
                                                        onChange={(e) => {
                                                            setPreset(null);
                                                            setAmountInput(
                                                                e.target.value,
                                                            );
                                                        }}
                                                    />
                                                </div>
                                                <InputError
                                                    message={errors.amount}
                                                />
                                            </div>

                                            <label className="flex items-center gap-2 text-sm">
                                                <Checkbox
                                                    checked={coverFee}
                                                    onCheckedChange={(c) =>
                                                        setCoverFee(c === true)
                                                    }
                                                />
                                                Cover the{' '}
                                                {money(
                                                    feeCents ||
                                                        Math.round(
                                                            baseCents *
                                                                FEE_PERCENT,
                                                        ) + FEE_FIXED,
                                                    cur,
                                                )}{' '}
                                                processing fee
                                            </label>

                                            <Button
                                                type="button"
                                                size="lg"
                                                className="text-white"
                                                style={{ background: brand }}
                                                disabled={baseCents <= 0}
                                                onClick={() => setStep(1)}
                                            >
                                                Continue
                                                <ArrowRight className="size-4" />
                                            </Button>
                                        </div>
                                    )}

                                    {/* Step 2: details */}
                                    {step === 1 && (
                                        <div className="flex flex-col gap-4">
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="name">
                                                    Name
                                                </Label>
                                                <Input
                                                    id="name"
                                                    className="h-10"
                                                    value={data.name}
                                                    onChange={(e) =>
                                                        setData(
                                                            'name',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={errors.name}
                                                />
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="email">
                                                    Email
                                                </Label>
                                                <Input
                                                    id="email"
                                                    type="email"
                                                    className="h-10"
                                                    value={data.email}
                                                    onChange={(e) =>
                                                        setData(
                                                            'email',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={errors.email}
                                                />
                                            </div>

                                            <label className="flex items-center gap-2 text-sm">
                                                <Checkbox
                                                    checked={data.is_anonymous}
                                                    onCheckedChange={(c) =>
                                                        setData(
                                                            'is_anonymous',
                                                            c === true,
                                                        )
                                                    }
                                                />
                                                Give anonymously
                                            </label>
                                            <label className="flex items-center gap-2 text-sm">
                                                <Checkbox
                                                    checked={dedicate}
                                                    onCheckedChange={(c) =>
                                                        setDedicate(c === true)
                                                    }
                                                />
                                                Dedicate this gift
                                            </label>

                                            {dedicate && (
                                                <Input
                                                    className="h-10"
                                                    placeholder="In honor of…"
                                                    value={tributeName}
                                                    onChange={(e) =>
                                                        setTributeName(
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                            )}

                                            <div className="grid gap-1.5">
                                                <Label htmlFor="message">
                                                    Message{' '}
                                                    <span className="text-muted-foreground">
                                                        (optional)
                                                    </span>
                                                </Label>
                                                <textarea
                                                    id="message"
                                                    className={`${controlClass} h-16 py-2`}
                                                    value={data.message}
                                                    onChange={(e) =>
                                                        setData(
                                                            'message',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                            </div>

                                            <div className="flex items-center gap-2">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    onClick={() => setStep(0)}
                                                >
                                                    <ArrowLeft className="size-4" />
                                                    Back
                                                </Button>
                                                <Button
                                                    type="button"
                                                    className="flex-1 text-white"
                                                    style={{
                                                        background: brand,
                                                    }}
                                                    onClick={() => setStep(2)}
                                                >
                                                    Review
                                                    <ArrowRight className="size-4" />
                                                </Button>
                                            </div>
                                        </div>
                                    )}

                                    {/* Step 3: review */}
                                    {step === 2 && (
                                        <div className="flex flex-col gap-4">
                                            <dl className="flex flex-col gap-2 rounded-lg border border-border p-4 text-sm">
                                                <div className="flex justify-between">
                                                    <dt className="text-muted-foreground">
                                                        Gift
                                                    </dt>
                                                    <dd className="font-medium">
                                                        {money(baseCents, cur)}
                                                        {data.frequency ===
                                                        'monthly'
                                                            ? ' / mo'
                                                            : ''}
                                                    </dd>
                                                </div>
                                                {coverFee && (
                                                    <div className="flex justify-between">
                                                        <dt className="text-muted-foreground">
                                                            Processing fee
                                                        </dt>
                                                        <dd>
                                                            {money(
                                                                feeCents,
                                                                cur,
                                                            )}
                                                        </dd>
                                                    </div>
                                                )}
                                                <div className="flex justify-between border-t border-border pt-2 text-base font-semibold">
                                                    <dt>Total</dt>
                                                    <dd>
                                                        {money(totalCents, cur)}
                                                    </dd>
                                                </div>
                                            </dl>

                                            <div className="flex items-center gap-2">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    onClick={() => setStep(1)}
                                                >
                                                    <ArrowLeft className="size-4" />
                                                    Back
                                                </Button>
                                                <Button
                                                    type="submit"
                                                    size="lg"
                                                    disabled={processing}
                                                    className="flex-1 text-white hover:opacity-90"
                                                    style={{
                                                        background: brand,
                                                    }}
                                                >
                                                    {(paymentMode ===
                                                        'stripe' ||
                                                        paymentMode ===
                                                            'paypal') && (
                                                        <Lock className="size-4" />
                                                    )}
                                                    {paymentMode === 'stripe'
                                                        ? 'Continue to payment'
                                                        : paymentMode ===
                                                            'paypal'
                                                          ? 'Continue to PayPal'
                                                          : paymentMode ===
                                                              'offline'
                                                            ? `Pledge ${money(totalCents, cur)}`
                                                            : `Donate ${money(totalCents, cur)}`}
                                                </Button>
                                            </div>
                                            <p className="text-center text-xs text-muted-foreground">
                                                {paymentMode === 'stripe'
                                                    ? 'Secure payment powered by Stripe.'
                                                    : paymentMode === 'paypal'
                                                      ? "You'll be redirected to PayPal to complete your gift."
                                                      : paymentMode ===
                                                          'offline'
                                                        ? "You'll receive payment instructions after pledging."
                                                        : 'Demo only — no real payment is processed.'}
                                            </p>
                                        </div>
                                    )}
                                </form>
                            )}
                        </div>
                    </div>
                </div>
            </main>

            {/* Opt-in to web-push updates for this workspace */}
            {tenant.push_public_key && (
                <div className="mx-auto flex max-w-6xl justify-center px-4 pt-8">
                    <PushSubscribe publicKey={tenant.push_public_key} />
                </div>
            )}

            {/* White-label footer: org note, support contact, optional platform credit */}
            <footer className="mx-auto max-w-6xl px-4 pb-24 pt-8 text-center text-xs text-muted-foreground lg:pb-8">
                <p>
                    © {new Date().getFullYear()} {tenant.name}
                    {tenant.white_label?.footer_note && (
                        <> · {tenant.white_label.footer_note}</>
                    )}
                </p>
                {tenant.white_label?.support_email && (
                    <p className="mt-1">
                        <a
                            href={`mailto:${tenant.white_label.support_email}`}
                            className="hover:underline"
                        >
                            {tenant.white_label.support_email}
                        </a>
                    </p>
                )}
                {tenant.white_label?.show_platform_credit && (
                    <p className="mt-2 opacity-70">
                        Powered by{' '}
                        <a
                            href={tenant.white_label.platform_url}
                            className="hover:underline"
                        >
                            {tenant.white_label.platform_name}
                        </a>
                    </p>
                )}
            </footer>

            {/* Sticky mobile donate bar */}
            {acceptsDonations && (
                <div className="fixed inset-x-0 bottom-0 z-10 border-t border-border bg-background/95 p-3 backdrop-blur lg:hidden">
                    <a
                        href="#amount"
                        className="flex h-11 items-center justify-center gap-2 rounded-md text-sm font-semibold text-white"
                        style={{ background: brand }}
                    >
                        <HeartHandshake className="size-4" />
                        Donate to {campaign.title}
                    </a>
                </div>
            )}
        </div>
    );
}

PublicCampaign.layout = null;
