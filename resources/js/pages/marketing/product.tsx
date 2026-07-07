import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    Gift,
    Heart,
    LayoutDashboard,
    Repeat,
    UserPlus,
} from 'lucide-react';
import {
    CTABand,
    FeatureIcon,
    PageHero,
    primaryCta,
    secondaryCta,
    Section,
    SectionHeading,
} from '@/components/marketing';
import { register } from '@/routes';

const JOURNEY = [
    {
        icon: Heart,
        title: 'A donor lands',
        body: 'On your fast, branded campaign page.',
    },
    {
        icon: Gift,
        title: 'They give',
        body: 'Through a checkout that takes seconds, in the method they already use.',
    },
    {
        icon: UserPlus,
        title: 'They’re remembered',
        body: 'A donor profile is created or updated instantly.',
    },
    {
        icon: Heart,
        title: 'They’re thanked',
        body: 'An automatic, on-brand receipt and thank-you goes out.',
    },
    {
        icon: Repeat,
        title: 'They come back',
        body: 'Recurring gifts renew themselves, and AI helps you re-engage.',
    },
];

export default function Product() {
    return (
        <>
            <Head title="How Bloom works" />

            <PageHero
                eyebrow="Product overview"
                title="Everything you need to raise — in one platform."
                subtitle="Campaigns, donation forms, a donor CRM, payments, recurring gifts, receipts, and an AI coach. Bloom replaces the stack you’re stitching together today."
            >
                <div className="flex flex-wrap items-center justify-center gap-3">
                    <Link href={register()} className={primaryCta}>
                        Start free
                        <ArrowRight className="size-4" />
                    </Link>
                    <Link href="/pricing" className={secondaryCta}>
                        See pricing
                    </Link>
                </div>
            </PageHero>

            <Section>
                <SectionHeading
                    center
                    eyebrow="The whole journey, covered"
                    title="From the first click to the tax receipt"
                    subtitle="Every step lives in one place — so nothing falls through the cracks and no donor gets lost in a spreadsheet."
                />
                <div className="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-5">
                    {JOURNEY.map((s, i) => (
                        <div
                            key={s.title}
                            className="flex flex-col gap-3 rounded-2xl border border-border bg-card p-5 shadow-sm"
                        >
                            <div className="flex items-center justify-between">
                                <FeatureIcon icon={s.icon} />
                                <span className="text-2xl font-bold text-muted-foreground/30">
                                    {i + 1}
                                </span>
                            </div>
                            <h3 className="font-semibold">{s.title}</h3>
                            <p className="text-sm text-muted-foreground">
                                {s.body}
                            </p>
                        </div>
                    ))}
                </div>
            </Section>

            <Section muted>
                <SectionHeading
                    eyebrow="Two audiences, one platform"
                    title="Built for the way you actually work"
                />
                <div className="mt-10 grid gap-6 md:grid-cols-2">
                    <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-8 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:border-emerald-500/30 hover:shadow-xl hover:shadow-emerald-600/5">
                        <FeatureIcon icon={LayoutDashboard} />
                        <h3 className="text-xl font-semibold">For admins</h3>
                        <p className="text-muted-foreground">
                            A dense, efficient dashboard — data first, four states
                            on every screen, keyboard-navigable. Everything is
                            plain, short, and confirmable inline.
                        </p>
                    </div>
                    <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-8 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:border-emerald-500/30 hover:shadow-xl hover:shadow-emerald-600/5">
                        <FeatureIcon icon={Heart} />
                        <h3 className="text-xl font-semibold">For donors</h3>
                        <p className="text-muted-foreground">
                            Spacious, emotional pages — one clear call to action,
                            nothing in the way. Warm, reassuring, and always able
                            to change or cancel.
                        </p>
                    </div>
                </div>
            </Section>

            <CTABand
                headline="See the whole platform in action."
                subhead="Start free and publish your first campaign today — or book a walkthrough."
                primaryLabel="Start free"
                primaryHref={register().url}
                secondaryLabel="See pricing"
                secondaryHref="/pricing"
            />
        </>
    );
}
