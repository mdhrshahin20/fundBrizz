import { Head } from '@inertiajs/react';
import { Heart, Home, Zap } from 'lucide-react';
import {
    CTABand,
    FeatureIcon,
    PageHero,
    Section,
} from '@/components/marketing';
import { register } from '@/routes';

const VALUES = [
    {
        icon: Heart,
        title: 'Donors first',
        body: 'Every decision protects the giving experience.',
    },
    {
        icon: Home,
        title: 'Yours, not ours',
        body: 'Your funds, your data, your domain.',
    },
    {
        icon: Zap,
        title: 'Effortless is a feature',
        body: 'If it takes more than five minutes, we haven’t finished.',
    },
];

export default function About() {
    return (
        <>
            <Head title="About Bloom" />

            <PageHero
                eyebrow="About"
                title="We build tools for people doing good."
                subtitle="Fundraising is hard enough. The software shouldn’t be."
            />

            <Section>
                <div className="mx-auto flex max-w-2xl flex-col gap-6 text-lg leading-relaxed text-muted-foreground">
                    <p>
                        Bloom started with a simple frustration: raising money
                        online meant stitching together a donation button, a
                        spreadsheet, an email tool, and a lot of manual work. We
                        thought organizations deserved one platform that handled
                        all of it — beautifully, safely, and in minutes instead of
                        months.
                    </p>
                    <p>
                        Today, Bloom helps organizations around the world launch
                        campaigns, manage donors, and raise more — without needing
                        a developer. We serve global and local markets alike, with
                        real payment rails for the regions others ignore.
                    </p>
                </div>
            </Section>

            <Section muted>
                <div className="grid gap-6 md:grid-cols-3">
                    {VALUES.map((v) => (
                        <div
                            key={v.title}
                            className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:border-emerald-500/30 hover:shadow-xl hover:shadow-emerald-600/5"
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

            <CTABand
                headline="Join the organizations raising more with Bloom."
                subhead="Start free. Publish on your own domain. Take your first gift today."
                primaryLabel="Start free"
                primaryHref={register().url}
                secondaryLabel="See pricing"
                secondaryHref="/pricing"
            />
        </>
    );
}
