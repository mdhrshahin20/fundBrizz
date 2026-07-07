import { Head } from '@inertiajs/react';
import {
    CreditCard,
    DatabaseZap,
    FileCheck2,
    KeyRound,
    Lock,
    ScrollText,
    ShieldCheck,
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

type Pillar = {
    icon: ComponentType<{ className?: string }>;
    title: string;
    body: string;
};

const PILLARS: Pillar[] = [
    {
        icon: CreditCard,
        title: 'PCI handled by gateways',
        body: 'We never store raw card data — payments run through your trusted gateway.',
    },
    {
        icon: DatabaseZap,
        title: 'Tenant isolation',
        body: 'Every record is scoped to your organization and enforced at the database level, so data can’t leak across accounts.',
    },
    {
        icon: FileCheck2,
        title: 'Verified, idempotent webhooks',
        body: 'Every payment event is checked and can’t be processed twice.',
    },
    {
        icon: KeyRound,
        title: 'Encrypted secrets',
        body: 'Provider keys are encrypted at rest and never shown again after saving.',
    },
    {
        icon: ScrollText,
        title: 'Full audit log',
        body: 'Every sensitive action is recorded in plain language.',
    },
    {
        icon: Lock,
        title: 'Money correctness',
        body: 'Amounts are stored as integers in minor units. No float math, ever.',
    },
];

export default function Security() {
    return (
        <>
            <Head title="Security & Trust — Bloom" />

            <PageHero
                eyebrow="Security & trust"
                title="Donors trust you. We help you keep it."
                subtitle="Bank-grade payment security, strict tenant isolation, and a full audit trail — built in, not bolted on."
            />

            <Section>
                <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    {PILLARS.map((p) => (
                        <div
                            key={p.title}
                            className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:border-emerald-500/30 hover:shadow-xl hover:shadow-emerald-600/5"
                        >
                            <FeatureIcon icon={p.icon} />
                            <h3 className="font-semibold">{p.title}</h3>
                            <p className="text-sm text-muted-foreground">
                                {p.body}
                            </p>
                        </div>
                    ))}
                </div>
            </Section>

            <Section muted>
                <div className="mx-auto flex max-w-3xl flex-col items-center gap-5 text-center">
                    <ShieldCheck className="size-9 text-emerald-600 dark:text-emerald-400" />
                    <SectionHeading
                        center
                        title="Compliance, built in"
                        subtitle="Consent tracking, unsubscribe, GDPR-style data export and delete, and region-specific tax rules like Gift Aid UK — so you stay compliant as you grow."
                    />
                </div>
            </Section>

            <CTABand
                headline="Security your donors can feel."
                subhead="Start free on a platform that protects every gift and every record."
                primaryLabel="Start free"
                primaryHref={register().url}
                secondaryLabel="Talk to us"
                secondaryHref="/contact"
            />
        </>
    );
}
