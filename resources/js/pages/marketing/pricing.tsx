import { Head } from '@inertiajs/react';
import {
    CTABand,
    Container,
    PageHero,
    Section,
    SectionHeading,
} from '@/components/marketing';
import { PricingPlans, type PublicPlan } from '@/components/pricing-plans';
import { register } from '@/routes';

type Props = {
    plans: PublicPlan[];
};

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

export default function Pricing({ plans }: Props) {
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
                    <PricingPlans plans={plans} />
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
