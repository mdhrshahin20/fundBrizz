import { Head, Link } from '@inertiajs/react';
import { Check } from 'lucide-react';
import {
    CTABand,
    Container,
    PageHero,
    primaryCta,
    secondaryCta,
    Section,
    SectionHeading,
} from '@/components/marketing';
import { register } from '@/routes';
import { cn } from '@/lib/utils';

type Plan = {
    name: string;
    price: string;
    cadence?: string;
    forWho: string;
    cta: string;
    href: string;
    featured?: boolean;
    features: string[];
};

const PLANS: Plan[] = [
    {
        name: 'Starter',
        price: 'Free',
        forWho: 'Individuals and small campaigns getting started.',
        cta: 'Start free',
        href: '/register',
        features: [
            'One published campaign',
            'One-time & recurring donations',
            'Hosted page on a Bloom subdomain',
            'Donor CRM (up to 500 donors)',
            'Automatic PDF receipts',
            'Standard payment gateways',
        ],
    },
    {
        name: 'Growth',
        price: '$49',
        cadence: '/mo',
        forWho: 'Growing nonprofits and teams.',
        cta: 'Start free trial',
        href: '/register',
        featured: true,
        features: [
            'Everything in Starter, plus:',
            'Unlimited campaigns',
            'Your own custom domain + SSL',
            'Full donor CRM with segments & bulk actions',
            'Recurring dashboard & smart dunning',
            'Embeddable widgets',
            'Team roles & audit log',
            'Priority email support',
        ],
    },
    {
        name: 'Pro',
        price: '$149',
        cadence: '/mo',
        forWho: 'Established orgs running multiple channels.',
        cta: 'Start free trial',
        href: '/register',
        features: [
            'Everything in Growth, plus:',
            'Peer-to-peer & team fundraising',
            'Marketing automation (email/SMS/WhatsApp)',
            'Advanced analytics & scheduled reports',
            'Public API & webhooks',
            'Integrations gallery',
        ],
    },
    {
        name: 'Enterprise',
        price: 'Custom',
        forWho: 'Large and multi-org organizations.',
        cta: 'Talk to sales',
        href: '/contact',
        features: [
            'Everything in Pro, plus:',
            'AI Assistant suite',
            'SSO (SAML/OIDC) & white-label',
            'Org-of-orgs hierarchy',
            'Data-residency options & SLA',
            'Dedicated support',
        ],
    },
];

const FAQ = [
    {
        q: 'Do you take a cut of donations?',
        a: 'A small platform fee on lower tiers, and 0% on higher tiers. Always plain and honest — no surprises.',
    },
    {
        q: 'Whose gateway processes the money?',
        a: 'Yours. You connect your own Stripe, PayPal, or local accounts, so funds land with you directly.',
    },
    {
        q: 'Can I use my own domain?',
        a: 'Yes, from the Growth plan up — with automatic SSL.',
    },
    {
        q: 'Is there a contract?',
        a: 'No. Monthly or annual, cancel anytime.',
    },
    {
        q: 'Do you support Bangladesh payment methods?',
        a: 'Yes — bKash, Nagad, and SSLCommerz, alongside global rails.',
    },
];

export default function Pricing() {
    return (
        <>
            <Head title="Pricing — Bloom" />

            <PageHero
                eyebrow="Pricing"
                title="Simple pricing that grows with you."
                subtitle="Start free. Upgrade when you’re ready. Your payment gateway, your funds — always. No setup fees. No lock-in. Cancel anytime."
            />

            <section className="pb-8">
                <Container>
                    <div className="grid gap-6 lg:grid-cols-4">
                        {PLANS.map((plan) => (
                            <div
                                key={plan.name}
                                className={cn(
                                    'flex flex-col gap-5 rounded-2xl border bg-card p-6 shadow-sm',
                                    plan.featured
                                        ? 'border-emerald-500 ring-1 ring-emerald-500'
                                        : 'border-border',
                                )}
                            >
                                <div className="flex flex-col gap-1">
                                    <div className="flex items-center justify-between">
                                        <h3 className="font-semibold">
                                            {plan.name}
                                        </h3>
                                        {plan.featured && (
                                            <span className="rounded-full bg-emerald-600 px-2.5 py-0.5 text-xs font-semibold text-white">
                                                Popular
                                            </span>
                                        )}
                                    </div>
                                    <div className="flex items-baseline gap-1">
                                        <span className="text-3xl font-bold tracking-tight">
                                            {plan.price}
                                        </span>
                                        {plan.cadence && (
                                            <span className="text-sm text-muted-foreground">
                                                {plan.cadence}
                                            </span>
                                        )}
                                    </div>
                                    <p className="text-sm text-muted-foreground">
                                        {plan.forWho}
                                    </p>
                                </div>

                                <Link
                                    href={plan.href}
                                    className={cn(
                                        plan.featured
                                            ? primaryCta
                                            : secondaryCta,
                                        'w-full',
                                    )}
                                >
                                    {plan.cta}
                                </Link>

                                <ul className="flex flex-col gap-2.5">
                                    {plan.features.map((f) => (
                                        <li
                                            key={f}
                                            className={cn(
                                                'flex items-start gap-2.5 text-sm',
                                                f.endsWith('plus:')
                                                    ? 'font-medium text-foreground'
                                                    : 'text-muted-foreground',
                                            )}
                                        >
                                            {!f.endsWith('plus:') && (
                                                <Check className="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                            )}
                                            {f}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>
                </Container>
            </section>

            <Section>
                <SectionHeading center eyebrow="Pricing FAQ" title="Good questions" />
                <div className="mx-auto mt-10 flex max-w-3xl flex-col gap-3">
                    {FAQ.map((item) => (
                        <details
                            key={item.q}
                            className="group rounded-2xl border border-border bg-card p-5 shadow-sm"
                        >
                            <summary className="flex cursor-pointer list-none items-center justify-between font-medium">
                                {item.q}
                                <span className="text-muted-foreground transition group-open:rotate-45">
                                    +
                                </span>
                            </summary>
                            <p className="mt-3 text-sm text-muted-foreground">
                                {item.a}
                            </p>
                        </details>
                    ))}
                </div>
            </Section>

            <CTABand
                headline="Start free — upgrade when you’re ready."
                subhead="No credit card to start. Your gateway, your funds, always."
                primaryLabel="Start free"
                primaryHref={register().url}
                secondaryLabel="Talk to sales"
                secondaryHref="/contact"
            />
        </>
    );
}
