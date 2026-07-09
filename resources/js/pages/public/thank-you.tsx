import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    Download,
    FileText,
    Heart,
} from 'lucide-react';

type Branding = {
    primary_color: string;
    logo_url: string | null;
    favicon_url: string | null;
    font_stack: string;
    font_google: string | null;
};

type Props = {
    tenant: { name: string; branding: Branding };
    donation: {
        amount: number;
        currency: string;
        frequency: string;
        donor_name: string | null;
        campaign_title: string;
        campaign_slug: string;
        date: string;
        reference: string;
    };
    receipt: { view_url: string; pdf_url: string };
    campaignsUrl: string;
};

function money(cents: number, currency: string): string {
    return new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency,
    }).format(cents / 100);
}

const FREQUENCY_LABEL: Record<string, string> = {
    one_time: 'One-time gift',
    weekly: 'Weekly gift',
    monthly: 'Monthly gift',
    yearly: 'Yearly gift',
};

export default function ThankYou({
    tenant,
    donation,
    receipt,
    campaignsUrl,
}: Props) {
    const brand = tenant.branding.primary_color;

    return (
        <div
            className="min-h-screen bg-muted/30 text-foreground"
            style={{ fontFamily: tenant.branding.font_stack }}
        >
            <Head title={`Thank you · ${tenant.name}`}>
                {tenant.branding.favicon_url && (
                    <link rel="icon" href={tenant.branding.favicon_url} />
                )}
                {tenant.branding.font_google && (
                    <link
                        rel="stylesheet"
                        href={`https://fonts.googleapis.com/css2?family=${tenant.branding.font_google}&display=swap`}
                    />
                )}
                <meta name="robots" content="noindex" />
            </Head>

            <header className="border-b border-border bg-background">
                <div className="mx-auto flex h-14 max-w-3xl items-center gap-2 px-4">
                    {tenant.branding.logo_url ? (
                        <img
                            src={tenant.branding.logo_url}
                            alt=""
                            className="size-7 rounded-md object-cover"
                        />
                    ) : (
                        <span
                            className="flex size-7 items-center justify-center rounded-md text-sm font-semibold text-white"
                            style={{ background: brand }}
                        >
                            {tenant.name.charAt(0).toUpperCase()}
                        </span>
                    )}
                    <span className="font-semibold">{tenant.name}</span>
                </div>
            </header>

            <main className="mx-auto max-w-2xl px-4 py-12">
                <div className="flex flex-col items-center text-center">
                    <span
                        className="flex size-16 items-center justify-center rounded-full text-white"
                        style={{ background: brand }}
                    >
                        <CheckCircle2 className="size-9" />
                    </span>
                    <h1 className="mt-5 text-3xl font-bold tracking-tight">
                        Thank you{donation.donor_name ? `, ${donation.donor_name}` : ''}!
                    </h1>
                    <p className="mt-2 max-w-md text-muted-foreground">
                        Your gift to{' '}
                        <span className="font-medium text-foreground">
                            {donation.campaign_title}
                        </span>{' '}
                        has been received. A confirmation is on its way to your
                        inbox.
                    </p>
                </div>

                {/* Donation summary */}
                <div className="mt-8 overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
                    <div
                        className="flex items-center justify-between px-6 py-5"
                        style={{ background: `${brand}12` }}
                    >
                        <span className="flex items-center gap-2 text-sm font-medium text-muted-foreground">
                            <Heart className="size-4" style={{ color: brand }} />
                            Your donation
                        </span>
                        <span className="text-2xl font-bold" style={{ color: brand }}>
                            {money(donation.amount, donation.currency)}
                        </span>
                    </div>
                    <dl className="grid gap-3 px-6 py-5 text-sm">
                        <Row label="Campaign" value={donation.campaign_title} />
                        <Row
                            label="Type"
                            value={
                                FREQUENCY_LABEL[donation.frequency] ??
                                'One-time gift'
                            }
                        />
                        <Row label="Date" value={donation.date} />
                        <Row label="Reference" value={donation.reference} mono />
                    </dl>
                </div>

                {/* Receipt / invoice */}
                <div className="mt-4 flex flex-col gap-3 rounded-2xl border border-border bg-card p-6 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p className="text-sm font-medium">
                            Receipt &amp; invoice
                        </p>
                        <p className="text-xs text-muted-foreground">
                            Download or view your receipt for your records.
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <a
                            href={receipt.pdf_url}
                            className="inline-flex h-9 items-center gap-1.5 rounded-md px-4 text-sm font-medium text-white"
                            style={{ background: brand }}
                        >
                            <Download className="size-4" />
                            Download PDF
                        </a>
                        <a
                            href={receipt.view_url}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex h-9 items-center gap-1.5 rounded-md border border-input px-4 text-sm font-medium hover:bg-muted"
                        >
                            <FileText className="size-4" />
                            View
                        </a>
                    </div>
                </div>

                <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
                    <Link
                        href={`/c/${donation.campaign_slug}`}
                        className="inline-flex h-9 items-center gap-1.5 rounded-md border border-input px-4 text-sm font-medium hover:bg-muted"
                    >
                        <ArrowLeft className="size-4" />
                        Back to campaign
                    </Link>
                    <Link
                        href={campaignsUrl}
                        className="inline-flex h-9 items-center rounded-md px-4 text-sm font-medium text-white"
                        style={{ background: brand }}
                    >
                        Browse more campaigns
                    </Link>
                </div>
            </main>
        </div>
    );
}

function Row({
    label,
    value,
    mono,
}: {
    label: string;
    value: string;
    mono?: boolean;
}) {
    return (
        <div className="flex items-center justify-between gap-4">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className={mono ? 'font-mono text-xs' : 'font-medium'}>
                {value}
            </dd>
        </div>
    );
}
