import { Head } from '@inertiajs/react';
import { Download, Printer } from 'lucide-react';
import { Button } from '@/components/ui/button';

type Branding = { primary_color: string; logo_url: string | null };

type Props = {
    tenant: { name: string; branding: Branding };
    settings: { tax_id: string | null; statement: string | null; enabled: boolean };
    receipt: { reference: string; issued_at: string; pdf_url: string };
    donation: {
        amount: number;
        currency: string;
        donated_at: string | null;
        campaign: string | null;
        donor: string | null;
    };
};

function money(cents: number, currency: string): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
        maximumFractionDigits: 2,
    }).format(cents / 100);
}

export default function ReceiptPage({
    tenant,
    settings,
    receipt,
    donation,
}: Props) {
    const brand = tenant.branding.primary_color;

    return (
        <div className="min-h-screen bg-muted/40 py-10 print:bg-white print:py-0">
            <Head title={`Receipt ${receipt.reference} — ${tenant.name}`} />

            <div className="mx-auto flex max-w-lg flex-col gap-4 px-4">
                <div className="flex justify-end gap-2 print:hidden">
                    <Button variant="outline" onClick={() => window.print()}>
                        <Printer className="size-4" />
                        Print
                    </Button>
                    <a href={receipt.pdf_url}>
                        <Button>
                            <Download className="size-4" />
                            Download PDF
                        </Button>
                    </a>
                </div>

                <div className="overflow-hidden rounded-2xl border border-border bg-background shadow-sm print:rounded-none print:border-0 print:shadow-none">
                    <div className="h-2 w-full" style={{ background: brand }} />
                    <div className="flex flex-col gap-6 p-8">
                        <div className="flex items-start justify-between gap-4">
                            <div className="flex items-center gap-3">
                                {tenant.branding.logo_url ? (
                                    <img
                                        src={tenant.branding.logo_url}
                                        alt=""
                                        className="size-10 rounded-md object-cover"
                                    />
                                ) : (
                                    <span
                                        className="flex size-10 items-center justify-center rounded-md text-base font-semibold text-white"
                                        style={{ background: brand }}
                                    >
                                        {tenant.name.charAt(0).toUpperCase()}
                                    </span>
                                )}
                                <div>
                                    <div className="font-semibold">
                                        {tenant.name}
                                    </div>
                                    {settings.tax_id && (
                                        <div className="text-xs text-muted-foreground">
                                            Tax ID: {settings.tax_id}
                                        </div>
                                    )}
                                </div>
                            </div>
                            <div className="text-right">
                                <div className="text-sm font-semibold uppercase tracking-wide text-muted-foreground">
                                    Tax receipt
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    {receipt.reference}
                                </div>
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-4 border-y border-border py-4 text-sm">
                            <div>
                                <div className="text-xs text-muted-foreground">
                                    Received from
                                </div>
                                <div className="font-medium">
                                    {donation.donor ?? 'Anonymous donor'}
                                </div>
                            </div>
                            <div>
                                <div className="text-xs text-muted-foreground">
                                    Date of gift
                                </div>
                                <div className="font-medium">
                                    {donation.donated_at
                                        ? new Date(
                                              donation.donated_at,
                                          ).toLocaleDateString()
                                        : '—'}
                                </div>
                            </div>
                            <div>
                                <div className="text-xs text-muted-foreground">
                                    Campaign
                                </div>
                                <div className="font-medium">
                                    {donation.campaign ?? '—'}
                                </div>
                            </div>
                            <div>
                                <div className="text-xs text-muted-foreground">
                                    Issued
                                </div>
                                <div className="font-medium">
                                    {new Date(
                                        receipt.issued_at,
                                    ).toLocaleDateString()}
                                </div>
                            </div>
                        </div>

                        <div className="flex items-baseline justify-between">
                            <span className="text-sm text-muted-foreground">
                                Total donation
                            </span>
                            <span className="text-2xl font-bold tracking-tight">
                                {money(donation.amount, donation.currency)}
                            </span>
                        </div>

                        {settings.statement && (
                            <p className="whitespace-pre-line border-t border-border pt-4 text-xs leading-relaxed text-muted-foreground">
                                {settings.statement}
                            </p>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}

ReceiptPage.layout = null;
