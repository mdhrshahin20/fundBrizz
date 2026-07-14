import { Head } from '@inertiajs/react';
import { Download, ExternalLink, Printer, QrCode } from 'lucide-react';
import { download, poster } from '@/routes/tenant/qr';

type CampaignQr = {
    id: number;
    title: string;
    slug: string;
    status: string;
    donate_url: string;
    qr: string;
};

type Props = {
    campaigns: CampaignQr[];
    org: { donate_url: string; qr: string };
};

const statusStyles: Record<string, string> = {
    active: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
    draft: 'bg-muted text-muted-foreground',
    paused: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
    completed: 'bg-blue-500/15 text-blue-600 dark:text-blue-400',
};

export default function QrPosters({ campaigns, org }: Props) {
    return (
        <>
            <Head title="QR posters" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <QrCode className="size-5 text-primary" />
                        Scan-to-donate QR codes
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Print a poster for events, tables, and flyers —
                        supporters scan and land straight on your donation page.
                    </p>
                </div>

                {/* Organization-wide code */}
                <div className="flex flex-col items-center gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm sm:flex-row">
                    <div
                        className="size-28 shrink-0 [&_svg]:size-full"
                        dangerouslySetInnerHTML={{ __html: org.qr }}
                    />
                    <div className="flex-1 text-center sm:text-left">
                        <h2 className="font-semibold">All campaigns</h2>
                        <p className="mt-0.5 text-sm text-muted-foreground">
                            Sends supporters to your full campaign directory.
                        </p>
                        <a
                            href={org.donate_url}
                            className="mt-1 inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                        >
                            {org.donate_url.replace(/^https?:\/\//, '')}
                            <ExternalLink className="size-3" />
                        </a>
                    </div>
                </div>

                {campaigns.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-border py-16 text-center text-muted-foreground">
                        <QrCode className="size-6" />
                        <p className="text-sm">
                            Create a campaign to generate its scan-to-donate
                            code.
                        </p>
                    </div>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {campaigns.map((campaign) => (
                            <div
                                key={campaign.id}
                                className="flex flex-col rounded-2xl border border-border bg-card p-5 shadow-sm"
                            >
                                <div className="mb-3 flex items-start justify-between gap-2">
                                    <h3 className="font-medium">
                                        {campaign.title}
                                    </h3>
                                    <span
                                        className={`shrink-0 rounded-full px-2 py-0.5 text-[10px] font-medium capitalize ${
                                            statusStyles[campaign.status] ??
                                            statusStyles.draft
                                        }`}
                                    >
                                        {campaign.status}
                                    </span>
                                </div>

                                <div
                                    className="mx-auto mb-4 size-40 [&_svg]:size-full"
                                    dangerouslySetInnerHTML={{
                                        __html: campaign.qr,
                                    }}
                                />

                                <div className="mt-auto flex gap-2">
                                    <a
                                        href={poster(campaign.id).url}
                                        target="_blank"
                                        rel="noopener"
                                        className="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-full bg-primary text-sm font-semibold text-primary-foreground hover:opacity-90"
                                    >
                                        <Printer className="size-4" />
                                        Poster
                                    </a>
                                    <a
                                        href={download(campaign.id).url}
                                        className="inline-flex h-9 items-center justify-center gap-1.5 rounded-full border border-input px-4 text-sm font-medium hover:bg-muted"
                                    >
                                        <Download className="size-4" />
                                        SVG
                                    </a>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}
