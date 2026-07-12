import { Head } from '@inertiajs/react';
import {
    BarChart3,
    CalendarDays,
    Check,
    Code2,
    Contact,
    CreditCard,
    FileText,
    Gauge,
    HandHelping,
    HeartHandshake,
    Megaphone,
    Repeat,
    Sparkles,
    Globe,
    Users,
    Webhook,
    Workflow,
} from 'lucide-react';
import type { ComponentType } from 'react';
import {
    CTABand,
    FeatureIcon,
    PageHero,
    Section,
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
        tagline: 'Donations and live progress on any site, in one line.',
        points: [
            'Donation card, goal thermometer, recent-donors ticker, QR, popup',
            'Live auto-updates from a CORS-safe stats endpoint',
            'Visual builder with per-type preview, theming, and a one-line snippet',
            'Brand-aware and async — never blocks the host page',
        ],
    },
    {
        icon: Users,
        title: 'Peer-to-peer fundraising',
        tagline: 'Turn supporters into fundraisers.',
        points: [
            'Supporters launch their own page for your campaign in seconds',
            'First-touch attribution rolls every gift up to the campaign',
            'Passwordless fundraiser dashboard via a magic link',
            'Personal thermometers and a live campaign leaderboard',
        ],
    },
    {
        icon: Workflow,
        title: 'Marketing automation',
        tagline: 'The right email at the right moment.',
        points: [
            'Broadcasts to saved donor segments with a live preview',
            'One-click recipes: thank-you, abandoned-gift recovery, win-back',
            'A visual step builder for hands-off drip journeys',
            'Consent, unsubscribe, and a per-message delivery log',
        ],
    },
    {
        icon: CalendarDays,
        title: 'Events & ticketing',
        tagline: 'From ticket sales to the door.',
        points: [
            'Paid and free ticket tiers with capacity and sold-out logic',
            'Branded checkout on your existing payment rails',
            'QR e-tickets, printable and emailed automatically',
            'Mobile check-in scanner with a live attendee roster',
        ],
    },
    {
        icon: HandHelping,
        title: 'Volunteer management',
        tagline: 'Recruit, organize, and thank your helpers.',
        points: [
            'Public signup with skills and availability',
            'Admin roster with skill and status filters',
            'Log and total volunteer hours',
            'Generate a branded certificate of appreciation (PDF)',
        ],
    },
    {
        icon: Webhook,
        title: 'API & webhooks',
        tagline: 'Connect your workspace to anything.',
        points: [
            'Scoped, rate-limited REST API for campaigns, donors, donations',
            'HMAC-signed outbound webhooks with retry and a delivery log',
            'One-click replay and a Slack channel preset',
            'Works with Zapier, Make, and any no-code tool',
        ],
    },
    {
        icon: Gauge,
        title: 'Advanced insights',
        tagline: 'See what drives your growth.',
        points: [
            'Conversion funnel from visit to completed gift',
            'Donor retention cohorts as a heatmap',
            'Trend-based revenue forecast',
            'Traffic-source breakdown and a shareable read-only dashboard',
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
                subtitle="Campaigns, checkout, a donor CRM, payments, recurring gifts, peer-to-peer, events, volunteers, automation, an API, deep analytics, and an AI coach — each built to work together."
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
