import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    Check,
    Contact,
    CreditCard,
    HeartHandshake,
    Megaphone,
    PlayCircle,
    Repeat,
    Shield,
    Sparkles,
    Wand2,
} from 'lucide-react';
import type { ComponentType } from 'react';
import {
    CTABand,
    Container,
    Eyebrow,
    FeatureIcon,
    GlowField,
    primaryCta,
    secondaryCta,
    Section,
    SectionHeading,
    TextLink,
} from '@/components/marketing';
import {
    ConfettiDecor,
    GrowthArt,
    OrbitArt,
} from '@/components/illustrations';
import { PricingPlans, type PublicPlan } from '@/components/pricing-plans';
import { pricing } from '@/routes/marketing';
import { register } from '@/routes';
import { cn } from '@/lib/utils';

type Props = {
    plans: PublicPlan[];
};

const VALUE_PROPS = [
    {
        icon: Megaphone,
        title: 'Publish in minutes',
        body: 'Build a branded campaign page, put it on your own domain, and start taking gifts today. Live preview as you type.',
    },
    {
        icon: Contact,
        title: 'Every donor in one place',
        body: 'Automatic donor profiles, lifetime value, tags, and segments. No more spreadsheets, no more duplicates.',
    },
    {
        icon: Wand2,
        title: 'Raise more with AI',
        body: 'Your built-in fundraising coach drafts appeals, scores your campaign, and writes every thank-you — grounded in your real numbers.',
    },
];

const STEPS = [
    {
        n: '1',
        title: 'Set up your organization',
        body: 'Name, logo, brand color, currency. Three steps, live preview.',
    },
    {
        n: '2',
        title: 'Create a campaign',
        body: 'Tell your story, set a goal and deadline, add photos and video.',
    },
    {
        n: '3',
        title: 'Publish on your domain',
        body: 'SEO-ready, fast, and beautiful on every device.',
    },
    {
        n: '4',
        title: 'Watch the donations come in',
        body: 'One-time and recurring gifts, automatic receipts, donors in your CRM.',
    },
];

type Block = {
    icon: ComponentType<{ className?: string }>;
    kicker: string;
    headline: string;
    body: string;
    linkLabel: string;
    linkHref: string;
    visual: ComponentType;
};

const NUMBERS = [
    { value: '5 min', label: 'from sign-up to a published campaign' },
    { value: '40+', label: 'countries and currencies supported' },
    { value: '0', label: 'developers required' },
    { value: '100%', label: 'of funds go to your own gateway' },
];

/* --- lightweight product mocks (self-contained, brand-aware) --- */

function BrandBar({ pct }: { pct: number }) {
    return (
        <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
            <div
                className="h-full rounded-full bg-emerald-500"
                style={{ width: `${pct}%` }}
            />
        </div>
    );
}

function CampaignMock() {
    return (
        <div className="w-full max-w-sm rounded-2xl border border-border bg-card p-5 shadow-xl">
            <div className="h-28 w-full rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600" />
            <div className="mt-4 flex items-center gap-2">
                <span className="flex size-7 items-center justify-center rounded-md bg-emerald-600 text-xs font-semibold text-white">
                    A
                </span>
                <span className="text-sm text-muted-foreground">
                    Aid & Hope Foundation
                </span>
            </div>
            <h3 className="mt-2 font-semibold">Clean water for 5 villages</h3>
            <div className="mt-3 flex items-baseline justify-between">
                <span className="text-xl font-bold">$18,420</span>
                <span className="text-xs text-muted-foreground">
                    of $25,000 · 74%
                </span>
            </div>
            <div className="mt-2">
                <BrandBar pct={74} />
            </div>
            <div className="mt-4 grid grid-cols-3 gap-2">
                {['$25', '$50', '$100'].map((a, i) => (
                    <div
                        key={a}
                        className={cn(
                            'rounded-lg border py-2 text-center text-sm font-semibold',
                            i === 1
                                ? 'border-emerald-500 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
                                : 'border-border',
                        )}
                    >
                        {a}
                    </div>
                ))}
            </div>
            <div className="mt-3 rounded-lg bg-emerald-600 py-2.5 text-center text-sm font-semibold text-white">
                Donate now
            </div>
        </div>
    );
}

function CheckoutMock() {
    return (
        <div className="w-full rounded-2xl border border-border bg-card p-5 shadow-sm">
            <div className="mb-3 flex gap-2">
                <span className="flex-1 rounded-full bg-emerald-600 py-1.5 text-center text-xs font-semibold text-white">
                    One-time
                </span>
                <span className="flex-1 rounded-full bg-muted py-1.5 text-center text-xs font-semibold text-muted-foreground">
                    Monthly
                </span>
            </div>
            <div className="grid grid-cols-3 gap-2">
                {['$25', '$50', '$100'].map((a, i) => (
                    <div
                        key={a}
                        className={cn(
                            'rounded-lg border py-3 text-center text-sm font-semibold',
                            i === 1
                                ? 'border-emerald-500 bg-emerald-500/10'
                                : 'border-border',
                        )}
                    >
                        {a}
                    </div>
                ))}
            </div>
            <div className="mt-3 space-y-2 text-xs text-muted-foreground">
                <label className="flex items-center gap-2">
                    <span className="flex size-4 items-center justify-center rounded bg-emerald-600 text-white">
                        <Check className="size-3" />
                    </span>
                    Cover the $1.75 fee so 100% reaches us
                </label>
            </div>
            <div className="mt-3 flex items-center justify-between rounded-lg bg-muted/60 px-3 py-2 text-sm">
                <span className="text-muted-foreground">Total</span>
                <span className="font-semibold">$51.75 / one-time</span>
            </div>
            <div className="mt-3 rounded-lg bg-emerald-600 py-2.5 text-center text-sm font-semibold text-white">
                Give $51.75
            </div>
        </div>
    );
}

function CrmMock() {
    const rows = [
        { n: 'Grace Hopper', v: '$1,240', tag: 'Major' },
        { n: 'Ada Lovelace', v: '$480', tag: 'Recurring' },
        { n: 'Alan Turing', v: '$95', tag: 'New' },
    ];
    return (
        <div className="w-full rounded-2xl border border-border bg-card p-5 shadow-sm">
            <div className="mb-3 flex items-center justify-between text-xs text-muted-foreground">
                <span className="font-medium text-foreground">Donors</span>
                <span>Lifetime value</span>
            </div>
            <div className="divide-y divide-border">
                {rows.map((r) => (
                    <div
                        key={r.n}
                        className="flex items-center justify-between py-2.5"
                    >
                        <div className="flex items-center gap-2.5">
                            <span className="flex size-7 items-center justify-center rounded-full bg-emerald-500/15 text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                                {r.n.charAt(0)}
                            </span>
                            <div>
                                <div className="text-sm font-medium">{r.n}</div>
                                <span className="rounded-full bg-muted px-1.5 py-0.5 text-[10px] text-muted-foreground">
                                    {r.tag}
                                </span>
                            </div>
                        </div>
                        <span className="text-sm font-semibold tabular-nums">
                            {r.v}
                        </span>
                    </div>
                ))}
            </div>
        </div>
    );
}

function PaymentsMock() {
    const providers = [
        { name: 'Stripe', on: true },
        { name: 'PayPal', on: true },
        { name: 'bKash', on: false },
        { name: 'Offline', on: false },
    ];
    return (
        <div className="w-full rounded-2xl border border-border bg-card p-5 shadow-sm">
            <div className="mb-3 text-sm font-medium">Payment gateways</div>
            <div className="flex flex-col gap-2">
                {providers.map((p) => (
                    <div
                        key={p.name}
                        className="flex items-center justify-between rounded-lg border border-border px-3 py-2.5"
                    >
                        <div className="flex items-center gap-2">
                            <span className="flex size-7 items-center justify-center rounded-md bg-muted text-muted-foreground">
                                <CreditCard className="size-4" />
                            </span>
                            <span className="text-sm font-medium">{p.name}</span>
                        </div>
                        <span
                            className={cn(
                                'rounded-full px-2 py-0.5 text-xs font-medium',
                                p.on
                                    ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'
                                    : 'bg-muted text-muted-foreground',
                            )}
                        >
                            {p.on ? 'Connected' : 'Available'}
                        </span>
                    </div>
                ))}
            </div>
        </div>
    );
}

function RecurringMock() {
    return (
        <div className="w-full rounded-2xl border border-border bg-card p-5 shadow-sm">
            <div className="grid grid-cols-3 gap-3">
                {[
                    { l: 'MRR', v: '$4.2k' },
                    { l: 'Active', v: '186' },
                    { l: 'Recovered', v: '$610' },
                ].map((s) => (
                    <div
                        key={s.l}
                        className="rounded-xl border border-border p-3 text-center"
                    >
                        <div className="text-lg font-bold">{s.v}</div>
                        <div className="text-[11px] text-muted-foreground">
                            {s.l}
                        </div>
                    </div>
                ))}
            </div>
            <div className="mt-3 flex items-center gap-2 rounded-lg bg-emerald-500/10 px-3 py-2 text-xs text-emerald-700 dark:text-emerald-400">
                <Repeat className="size-4" />
                Smart retries recovered 3 failed gifts this week.
            </div>
        </div>
    );
}

function AiMock() {
    return (
        <div className="w-full rounded-2xl border border-border bg-card p-5 shadow-sm">
            <div className="mb-3 flex items-center gap-2 text-sm font-medium">
                <Sparkles className="size-4 text-emerald-600 dark:text-emerald-400" />
                AI Assistant
            </div>
            <div className="rounded-lg bg-muted/60 px-3 py-2 text-xs text-muted-foreground">
                “Draft a year-end appeal for our clean water campaign.”
            </div>
            <div className="mt-2 space-y-1.5">
                <div className="h-2 w-full rounded-full bg-muted" />
                <div className="h-2 w-11/12 rounded-full bg-muted" />
                <div className="h-2 w-4/5 rounded-full bg-muted" />
            </div>
            <div className="mt-3 flex items-center gap-2">
                <span className="rounded-full bg-emerald-600 px-3 py-1 text-xs font-semibold text-white">
                    Accept
                </span>
                <span className="rounded-full border border-border px-3 py-1 text-xs font-medium text-muted-foreground">
                    Regenerate
                </span>
                <span className="ml-auto text-[10px] text-muted-foreground">
                    AI-generated — review before sending
                </span>
            </div>
        </div>
    );
}

const BLOCKS: Block[] = [
    {
        icon: Megaphone,
        kicker: 'Campaigns that convert',
        headline: 'A campaign page donors trust in seconds.',
        body: 'Big, animated progress bars. A story editor that reads like a magazine. A sticky Donate button that’s always one tap away. Every page is fast, mobile-first, and dark-mode aware.',
        linkLabel: 'Explore campaigns',
        linkHref: '/features',
        visual: CampaignMock,
    },
    {
        icon: HeartHandshake,
        kicker: 'A checkout donors actually finish',
        headline: 'Fewer fields. More gifts.',
        body: 'A three-step form with preset amounts, a one-tap monthly toggle, and Apple Pay / Google Pay up top. Fee-cover and tribute options recalculate the total live — no full-page reloads, no drop-off.',
        linkLabel: 'See donation forms',
        linkHref: '/features',
        visual: CheckoutMock,
    },
    {
        icon: Contact,
        kicker: 'Your donors, finally organized',
        headline: 'A CRM that builds itself.',
        body: 'Every gift creates or updates a donor profile — deduped, with lifetime value, tags, and a full activity timeline. Major donors and active recurring givers flag themselves automatically.',
        linkLabel: 'Meet the donor CRM',
        linkHref: '/features',
        visual: CrmMock,
    },
    {
        icon: CreditCard,
        kicker: 'Money that moves safely, anywhere',
        headline: 'Your gateway. Your keys. Your funds.',
        body: 'Connect Stripe, PayPal, or local rails like bKash, Nagad, and SSLCommerz. Every provider sits behind one clean interface, so you can take gifts in the methods your donors already use.',
        linkLabel: 'See payments',
        linkHref: '/features',
        visual: PaymentsMock,
    },
    {
        icon: Repeat,
        kicker: 'Recurring revenue that stays healthy',
        headline: 'Monthly gifts that renew — and recover.',
        body: 'Automatic charges, smart retries for failed cards, and proactive “your card is expiring” emails. Donors manage their own gifts through a passwordless portal.',
        linkLabel: 'Explore recurring',
        linkHref: '/features',
        visual: RecurringMock,
    },
    {
        icon: Wand2,
        kicker: 'An AI that actually helps you raise',
        headline: 'Your fundraising coach, built in.',
        body: 'Draft a whole campaign from one sentence. Get a health score with ranked fixes. Generate on-brand thank-yous, emails, and social posts in a click. Every output is grounded in your real metrics — and always yours to edit.',
        linkLabel: 'Discover AI',
        linkHref: '/features',
        visual: AiMock,
    },
];

export default function Home({ plans }: Props) {
    return (
        <>
            <Head title="Bloom — Launch a fundraising campaign in minutes">
                <meta
                    name="description"
                    content="Accept donations worldwide, manage donors like a CRM, automate every thank-you, and use AI to raise more — all from one platform. No developers required."
                />
            </Head>

            {/* Hero */}
            <section className="relative overflow-hidden">
                <GlowField variant="hero" />
                <ConfettiDecor className="hidden opacity-60 lg:block" />
                <Container className="relative grid items-center gap-12 py-16 sm:py-24 lg:grid-cols-2">
                    <div className="flex flex-col items-start gap-6">
                        <div className="animate-rise">
                            <Eyebrow>All-in-one fundraising platform</Eyebrow>
                        </div>
                        <h1 className="animate-rise text-4xl font-semibold tracking-tight text-balance [animation-delay:60ms] sm:text-5xl lg:text-6xl">
                            Launch a fundraising campaign that{' '}
                            <span className="text-gradient-brand">feels
                            effortless.</span>
                        </h1>
                        <p className="animate-rise max-w-xl text-lg text-muted-foreground [animation-delay:120ms]">
                            Accept donations worldwide, manage donors like a CRM,
                            automate every thank-you, and use AI to raise more —
                            all from one platform. No developers required.
                        </p>
                        <div className="animate-rise flex flex-wrap items-center gap-3 [animation-delay:180ms]">
                            <Link href={register()} className={primaryCta}>
                                Start free
                                <ArrowRight className="size-4 transition-transform group-hover:translate-x-0.5" />
                            </Link>
                            <Link href="/contact" className={secondaryCta}>
                                <PlayCircle className="size-4" />
                                See a live demo
                            </Link>
                        </div>
                        <div className="animate-rise flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-muted-foreground [animation-delay:240ms]">
                            {[
                                'No credit card to start',
                                'Cancel anytime',
                                'Your gateway, your funds',
                            ].map((t) => (
                                <span
                                    key={t}
                                    className="inline-flex items-center gap-1.5"
                                >
                                    <Check className="size-4 text-emerald-600 dark:text-emerald-400" />
                                    {t}
                                </span>
                            ))}
                        </div>
                        <p className="text-sm text-muted-foreground">
                            Trusted by nonprofits, schools, faith communities, and
                            NGOs in 40+ countries.
                        </p>
                    </div>
                    <div className="relative flex justify-center lg:justify-end">
                        {/* Glow behind the product preview */}
                        <div
                            aria-hidden
                            className="absolute inset-0 -z-10 mx-auto size-72 self-center rounded-full bg-emerald-500/20 blur-3xl"
                        />
                        <div className="animate-float">
                            <CampaignMock />
                        </div>
                        {/* Floating stat badges */}
                        <div className="animate-float-slow absolute -left-4 top-6 hidden rounded-2xl border border-border bg-card/90 px-4 py-3 shadow-xl backdrop-blur sm:block">
                            <div className="text-xs text-muted-foreground">
                                Raised today
                            </div>
                            <div className="text-lg font-bold text-emerald-600 dark:text-emerald-400">
                                +$3,240
                            </div>
                        </div>
                        <div className="animate-float absolute -bottom-4 -right-2 hidden rounded-2xl border border-border bg-card/90 px-4 py-3 shadow-xl backdrop-blur [animation-delay:1.5s] sm:block">
                            <div className="flex items-center gap-2">
                                <span className="flex size-7 items-center justify-center rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                    <Repeat className="size-4" />
                                </span>
                                <div>
                                    <div className="text-xs text-muted-foreground">
                                        New monthly donor
                                    </div>
                                    <div className="text-sm font-semibold">
                                        Ada L. · $50/mo
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </Container>
            </section>

            {/* Value props */}
            <Section muted>
                <div className="grid gap-6 md:grid-cols-3">
                    {VALUE_PROPS.map((v) => (
                        <div
                            key={v.title}
                            className="group flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:border-emerald-500/30 hover:shadow-xl hover:shadow-emerald-600/5"
                        >
                            <FeatureIcon icon={v.icon} />
                            <h3 className="text-lg font-semibold">{v.title}</h3>
                            <p className="text-sm text-muted-foreground">
                                {v.body}
                            </p>
                        </div>
                    ))}
                </div>
            </Section>

            {/* How it works */}
            <Section>
                <SectionHeading
                    center
                    eyebrow="How it works"
                    title="From idea to donations in four steps"
                    subtitle="Everything from the first click to the tax receipt lives in one place — so nothing falls through the cracks."
                />
                <div className="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    {STEPS.map((s) => (
                        <div
                            key={s.n}
                            className="group relative flex flex-col gap-3 rounded-2xl border border-border bg-card p-6 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:border-emerald-500/30 hover:shadow-xl hover:shadow-emerald-600/5"
                        >
                            <span className="flex size-9 items-center justify-center rounded-full bg-gradient-to-br from-emerald-500 to-teal-600 text-sm font-semibold text-white shadow-md shadow-emerald-600/25">
                                {s.n}
                            </span>
                            <h3 className="font-semibold">{s.title}</h3>
                            <p className="text-sm text-muted-foreground">
                                {s.body}
                            </p>
                        </div>
                    ))}
                </div>
                <div className="mt-10 flex justify-center">
                    <Link href={register()} className={primaryCta}>
                        Start your first campaign — free
                        <ArrowRight className="size-4" />
                    </Link>
                </div>
            </Section>

            {/* Feature blocks (alternating) */}
            <Section muted>
                <div className="flex flex-col gap-20">
                    {BLOCKS.map((b, i) => {
                        const Visual = b.visual;
                        const flip = i % 2 === 1;
                        return (
                            <div
                                key={b.kicker}
                                className="grid items-center gap-10 lg:grid-cols-2"
                            >
                                <div
                                    className={cn(
                                        'flex flex-col items-start gap-4',
                                        flip && 'lg:order-2',
                                    )}
                                >
                                    <FeatureIcon icon={b.icon} />
                                    <span className="text-sm font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-400">
                                        {b.kicker}
                                    </span>
                                    <h3 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                                        {b.headline}
                                    </h3>
                                    <p className="text-muted-foreground">
                                        {b.body}
                                    </p>
                                    <TextLink href={b.linkHref}>
                                        {b.linkLabel}
                                    </TextLink>
                                </div>
                                <div
                                    className={cn(
                                        'flex justify-center',
                                        flip && 'lg:order-1',
                                    )}
                                >
                                    <Visual />
                                </div>
                            </div>
                        );
                    })}
                </div>
            </Section>

            {/* Numbers strip + illustration */}
            <Section>
                <div className="relative grid items-center gap-10 overflow-hidden rounded-3xl border border-emerald-500/15 bg-gradient-to-br from-emerald-500/[0.07] via-card to-teal-500/[0.05] p-8 shadow-sm sm:p-10 lg:grid-cols-2">
                    <div
                        aria-hidden
                        className="pointer-events-none absolute -right-16 -top-16 size-56 rounded-full bg-emerald-500/10 blur-3xl"
                    />
                    <div className="relative flex justify-center lg:justify-start">
                        <GrowthArt className="max-w-md animate-float-slow" />
                    </div>
                    <div className="relative grid grid-cols-2 gap-8">
                        {NUMBERS.map((n) => (
                            <div key={n.label}>
                                <div className="text-4xl font-bold tracking-tight text-gradient-brand">
                                    {n.value}
                                </div>
                                <div className="mt-2 text-sm text-muted-foreground">
                                    {n.label}
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </Section>

            {/* Pricing */}
            {plans.length > 0 && (
                <Section>
                    <SectionHeading
                        center
                        eyebrow="Pricing"
                        title="Simple pricing that grows with you"
                        subtitle="Your payment gateway, your funds — always. Start free, upgrade anytime."
                    />
                    <div className="mt-12">
                        <PricingPlans plans={plans} />
                    </div>
                    <div className="mt-8 text-center">
                        <TextLink href={pricing().url}>
                            Compare all features
                        </TextLink>
                    </div>
                </Section>
            )}

            {/* Testimonial */}
            <Section muted>
                <div className="grid items-center gap-12 lg:grid-cols-2">
                    <div className="relative flex justify-center">
                        <div
                            aria-hidden
                            className="absolute inset-0 -z-10 mx-auto size-64 self-center rounded-full bg-emerald-500/15 blur-3xl"
                        />
                        <OrbitArt className="max-w-sm animate-float-slow" />
                    </div>
                    <div className="flex flex-col items-start gap-6">
                        <Shield className="size-8 text-emerald-600 dark:text-emerald-400" />
                        <blockquote className="text-2xl font-medium tracking-tight text-balance sm:text-3xl">
                            “We moved off three tools and a spreadsheet. Bloom does
                            all of it — and the AI wrote our year-end appeal in a
                            minute.”
                        </blockquote>
                        <div className="text-sm text-muted-foreground">
                            Director of Development, national nonprofit
                        </div>
                    </div>
                </div>
            </Section>

            <CTABand
                headline="Your next campaign is five minutes away."
                subhead="Start free. Publish on your own domain. Take your first gift today."
                primaryLabel="Start free"
                primaryHref={register().url}
                secondaryLabel="Talk to us"
                secondaryHref="/contact"
            />
        </>
    );
}
