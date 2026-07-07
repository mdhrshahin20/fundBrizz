import { Head } from '@inertiajs/react';
import {
    BarChart3,
    Check,
    Code2,
    Contact,
    CreditCard,
    FileText,
    HeartHandshake,
    Megaphone,
    Repeat,
    Sparkles,
    Globe,
} from 'lucide-react';
import type { ComponentType } from 'react';
import {
    CTABand,
    FeatureIcon,
    PageHero,
    Section,
    SectionHeading,
} from '@/components/marketing';
import { register } from '@/routes';

type Feature = {
    icon: ComponentType<{ className?: string }>;
    title: string;
    tagline: string;
    points: string[];
};

const FEATURES: Feature[] = [
    {
        icon: Megaphone,
        title: 'Campaign management',
        tagline: 'Tell a story worth giving to.',
        points: [
            'Block-based story editor — headings, images, quotes, embeds',
            'Live preview as you type, right beside the form',
            'Goals, deadlines, and milestones with an animated progress bar',
            'Schedule publishing, clone winners, save as templates, autosave',
        ],
    },
    {
        icon: HeartHandshake,
        title: 'Donation forms',
        tagline: 'A checkout donors finish.',
        points: [
            'Three-step flow — never more than ~5 fields on screen',
            'One-time / monthly toggle and smart preset amounts',
            'Cover fees, stay anonymous, dedicate a gift',
            'Apple Pay / Google Pay express checkout, live totals',
        ],
    },
    {
        icon: Globe,
        title: 'Hosted pages',
        tagline: 'Built to be shared — and to convert.',
        points: [
            'Server-rendered, SEO-ready, sub-second first paint',
            'Sticky + floating Donate button that never leaves the screen',
            'Story, gallery, updates, FAQ, recent donors — one scroll',
            'Rich Open Graph previews and dark mode everywhere',
        ],
    },
    {
        icon: Contact,
        title: 'Donor CRM',
        tagline: 'Retire the spreadsheet.',
        points: [
            'Auto-built, deduped profiles with computed lifetime value',
            'Activity timeline grouped by month; tags and saved segments',
            'Bulk tag or export a whole segment at once',
            'CSV import wizard with column mapping and error reporting',
        ],
    },
    {
        icon: CreditCard,
        title: 'Payments',
        tagline: 'Take money safely, anywhere.',
        points: [
            'One interface for Stripe, PayPal, and more',
            'Local rails — bKash, Nagad, SSLCommerz',
            'Offline & bank transfer with manual confirmation',
            'Verified, idempotent webhooks — your keys, your funds',
        ],
    },
    {
        icon: Repeat,
        title: 'Recurring donations',
        tagline: 'Predictable revenue that stays healthy.',
        points: [
            'Weekly, monthly, or yearly gifts that renew automatically',
            'Smart dunning — failed cards retry with backoff',
            'Passwordless donor portal to change, pause, or cancel',
            'Admin dashboard: MRR, active/paused/churned, failed queue',
        ],
    },
    {
        icon: BarChart3,
        title: 'Analytics',
        tagline: 'The numbers that matter, at a glance.',
        points: [
            'Headline stat cards with trend arrows',
            'Raised-over-time chart to see momentum build',
            'Top campaigns and recent activity',
            'Date-range picker with previous-period comparisons',
        ],
    },
    {
        icon: FileText,
        title: 'Reports & receipts',
        tagline: 'Tax receipts, handled.',
        points: [
            'Automatic branded PDF receipts on every gift',
            'Receipt template editor — logo, tax ID, statement',
            'Year-end consolidated receipts, one per donor',
            'Reports on demand, exported in the background',
        ],
    },
    {
        icon: Code2,
        title: 'Widgets & embeds',
        tagline: 'Donations on any site, in one line.',
        points: [
            'Button, inline form, or floating CTA',
            'Visual builder with a live preview and one-line snippet',
            'Brand-aware — inherits your colors automatically',
            'Loads async — never blocks the host page',
        ],
    },
    {
        icon: Sparkles,
        title: 'AI assistant',
        tagline: 'Not a form builder. A fundraising coach.',
        points: [
            'Draft a full campaign from one sentence',
            'A health score for any live campaign, with ranked fixes',
            'On-brand emails, thank-yous, and social posts in a click',
            'Grounded in your real metrics — always yours to edit',
        ],
    },
];

export default function Features() {
    return (
        <>
            <Head title="Features — Bloom" />

            <PageHero
                eyebrow="Features"
                title="One platform. Everything you need to raise."
                subtitle="Campaigns, checkout, a donor CRM, payments, recurring gifts, analytics, receipts, embeds, and an AI coach — each built to work together."
            />

            <Section>
                <div className="grid gap-6 md:grid-cols-2">
                    {FEATURES.map((f) => (
                        <div
                            key={f.title}
                            className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:border-emerald-500/30 hover:shadow-xl hover:shadow-emerald-600/5"
                        >
                            <div className="flex items-center gap-3">
                                <FeatureIcon icon={f.icon} />
                                <div>
                                    <h3 className="font-semibold">{f.title}</h3>
                                    <p className="text-sm text-emerald-700 dark:text-emerald-400">
                                        {f.tagline}
                                    </p>
                                </div>
                            </div>
                            <ul className="flex flex-col gap-2.5">
                                {f.points.map((p) => (
                                    <li
                                        key={p}
                                        className="flex items-start gap-2.5 text-sm text-muted-foreground"
                                    >
                                        <Check className="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                        {p}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </div>
            </Section>

            <CTABand
                headline="Ready to raise more with less?"
                subhead="Start free and publish your first campaign in minutes."
                primaryLabel="Start free"
                primaryHref={register().url}
                secondaryLabel="Compare plans"
                secondaryHref="/pricing"
            />
        </>
    );
}
