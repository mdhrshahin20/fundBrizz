import { Head } from '@inertiajs/react';
import { KeyRound, RefreshCw, Webhook } from 'lucide-react';
import {
    CTABand,
    FeatureIcon,
    PageHero,
    Section,
    SectionHeading,
} from '@/components/marketing';
import { register } from '@/routes';

const CONNECTORS = [
    'WordPress',
    'Shopify',
    'Zapier',
    'Make',
    'Google Analytics',
    'Meta Pixel',
    'Slack',
    'Discord',
    'Mailchimp',
    'Brevo',
    'HubSpot',
    'Salesforce',
];

const DEV = [
    {
        icon: KeyRound,
        title: 'Public REST API',
        body: 'Scoped, per-org keys with clear, versioned endpoints.',
    },
    {
        icon: Webhook,
        title: 'Signed webhooks',
        body: 'Subscribe to donation, subscription, and donor events. Signed, retried, replayable.',
    },
    {
        icon: RefreshCw,
        title: 'Delivery logs',
        body: 'Inspect every webhook and replay any event with one click.',
    },
];

export default function Integrations() {
    return (
        <>
            <Head title="Integrations — Bloom" />

            <PageHero
                eyebrow="Integrations"
                title="Connect Bloom to the tools you already use."
                subtitle="A public API, signed webhooks, and connectors for the rest of your stack."
            />

            <Section>
                <SectionHeading center title="Featured connectors" />
                <div className="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    {CONNECTORS.map((c) => (
                        <div
                            key={c}
                            className="flex items-center justify-center rounded-2xl border border-border bg-card px-4 py-6 text-sm font-semibold text-muted-foreground shadow-sm transition hover:text-foreground"
                        >
                            {c}
                        </div>
                    ))}
                </div>
            </Section>

            <Section muted>
                <SectionHeading
                    eyebrow="For developers"
                    title="Build on a platform that plays well with others"
                />
                <div className="mt-10 grid gap-6 md:grid-cols-3">
                    {DEV.map((d) => (
                        <div
                            key={d.title}
                            className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:border-emerald-500/30 hover:shadow-xl hover:shadow-emerald-600/5"
                        >
                            <FeatureIcon icon={d.icon} />
                            <h3 className="font-semibold">{d.title}</h3>
                            <p className="text-sm text-muted-foreground">
                                {d.body}
                            </p>
                        </div>
                    ))}
                </div>
            </Section>

            <CTABand
                headline="Wire Bloom into your stack."
                subhead="Start free, then explore the API and webhooks when you’re ready."
                primaryLabel="Start free"
                primaryHref={register().url}
                secondaryLabel="See security"
                secondaryHref="/security"
            />
        </>
    );
}
