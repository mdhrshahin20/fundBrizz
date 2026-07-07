import { Head } from '@inertiajs/react';
import {
    Building2,
    GraduationCap,
    HeartHandshake,
    Church,
    Users,
} from 'lucide-react';
import type { ComponentType } from 'react';
import {
    CTABand,
    FeatureIcon,
    PageHero,
    Section,
    TextLink,
} from '@/components/marketing';
import { register } from '@/routes';

type UseCase = {
    icon: ComponentType<{ className?: string }>;
    title: string;
    body: string;
};

const CASES: UseCase[] = [
    {
        icon: HeartHandshake,
        title: 'Nonprofits & NGOs',
        body: 'Run appeals, manage donors, and issue tax receipts without a developer or a stack of tools.',
    },
    {
        icon: GraduationCap,
        title: 'Schools & universities',
        body: 'Class gifts, annual funds, and alumni campaigns with peer-to-peer built in.',
    },
    {
        icon: Church,
        title: 'Faith communities',
        body: 'Recurring giving, tithing, and building funds with a warm, trustworthy donor experience.',
    },
    {
        icon: Users,
        title: 'Community & grassroots',
        body: 'Launch fast, embed anywhere, and keep every supporter in one place.',
    },
    {
        icon: Building2,
        title: 'Individuals & memorials',
        body: 'A beautiful page and a simple checkout, live in minutes.',
    },
];

export default function UseCases() {
    return (
        <>
            <Head title="Who Bloom is for" />

            <PageHero
                eyebrow="Use cases"
                title="Built for everyone who raises."
                subtitle="One platform, many missions. However you fundraise, Bloom fits."
            />

            <Section>
                <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    {CASES.map((c) => (
                        <div
                            key={c.title}
                            className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:border-emerald-500/30 hover:shadow-xl hover:shadow-emerald-600/5"
                        >
                            <FeatureIcon icon={c.icon} />
                            <h3 className="text-lg font-semibold">{c.title}</h3>
                            <p className="text-sm text-muted-foreground">
                                {c.body}
                            </p>
                            <TextLink href={register().url}>See how</TextLink>
                        </div>
                    ))}
                </div>
            </Section>

            <CTABand
                headline="However you raise, start free."
                subhead="Publish a beautiful campaign on your own domain in minutes."
                primaryLabel="Start free"
                primaryHref={register().url}
                secondaryLabel="See features"
                secondaryHref="/features"
            />
        </>
    );
}
