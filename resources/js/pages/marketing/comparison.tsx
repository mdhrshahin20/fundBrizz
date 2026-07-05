import { Head } from '@inertiajs/react';
import { Check, X } from 'lucide-react';
import {
    CTABand,
    Container,
    PageHero,
} from '@/components/marketing';
import { register } from '@/routes';

const ROWS = [
    {
        need: 'Launch a campaign',
        old: 'Days of setup, a developer',
        bloom: 'Under five minutes, no code',
    },
    {
        need: 'Take recurring gifts',
        old: 'A separate subscription tool',
        bloom: 'Built in, with smart retries',
    },
    {
        need: 'Manage donors',
        old: 'A spreadsheet',
        bloom: 'A CRM that builds itself',
    },
    {
        need: 'Local payment methods',
        old: 'Not supported',
        bloom: 'bKash, Nagad, SSLCommerz + global',
    },
    {
        need: 'Write appeals & thank-yous',
        old: 'Hours of copywriting',
        bloom: 'AI drafts, grounded in your data',
    },
    {
        need: 'Tax receipts',
        old: 'Manual PDFs',
        bloom: 'Automatic, on every gift',
    },
];

export default function Comparison() {
    return (
        <>
            <Head title="Why teams move to Bloom" />

            <PageHero
                eyebrow="Comparison"
                title="Why teams move to Bloom."
                subtitle="One platform instead of four tools and a spreadsheet."
            />

            <section className="pb-20 sm:pb-28">
                <Container>
                    <div className="overflow-hidden rounded-2xl border border-border shadow-sm">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b border-border bg-muted/50 text-left">
                                    <th className="px-5 py-4 font-semibold">
                                        What you need
                                    </th>
                                    <th className="px-5 py-4 font-medium text-muted-foreground">
                                        The old way
                                    </th>
                                    <th className="px-5 py-4 font-semibold text-emerald-700 dark:text-emerald-400">
                                        With Bloom
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {ROWS.map((r) => (
                                    <tr key={r.need} className="bg-card">
                                        <td className="px-5 py-4 font-medium">
                                            {r.need}
                                        </td>
                                        <td className="px-5 py-4 text-muted-foreground">
                                            <span className="inline-flex items-center gap-2">
                                                <X className="size-4 shrink-0 text-muted-foreground/60" />
                                                {r.old}
                                            </span>
                                        </td>
                                        <td className="px-5 py-4">
                                            <span className="inline-flex items-center gap-2 font-medium">
                                                <Check className="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                                {r.bloom}
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </Container>
            </section>

            <CTABand
                headline="Make the switch — start free."
                subhead="Bring your donors, your domain, and your gateway. We’ll handle the rest."
                primaryLabel="Start free"
                primaryHref={register().url}
                secondaryLabel="See pricing"
                secondaryHref="/pricing"
            />
        </>
    );
}
