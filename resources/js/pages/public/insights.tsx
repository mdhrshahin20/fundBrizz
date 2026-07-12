import { Head, Link } from '@inertiajs/react';
import { InsightsView } from '@/components/insights-view';
import type { InsightsReport } from '@/components/insights-view';
import { BrandAssets, PublicFooter } from '@/components/public-ui';
import type { PublicBranding } from '@/components/public-ui';

type Props = {
    tenant: { name: string; branding: PublicBranding };
    report: InsightsReport;
};

export default function PublicInsights({ tenant, report }: Props) {
    const brand = tenant.branding.primary_color;

    return (
        <div
            className="flex min-h-screen flex-col bg-muted/30 text-foreground"
            style={{ fontFamily: tenant.branding.font_stack }}
        >
            <Head title={`Impact · ${tenant.name}`}>
                <meta name="robots" content="noindex" />
            </Head>
            <BrandAssets branding={tenant.branding} />

            <header className="border-b border-border bg-background">
                <div className="mx-auto flex h-14 max-w-3xl items-center gap-2 px-4">
                    <Link href="/" className="flex items-center gap-2">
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
                    </Link>
                </div>
            </header>

            <main className="mx-auto w-full max-w-3xl flex-1 px-4 py-10">
                <div className="mb-6">
                    <h1 className="text-2xl font-bold tracking-tight">
                        {tenant.name} — impact dashboard
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        A live, read-only look at our fundraising performance.
                    </p>
                </div>

                <InsightsView report={report} brand={brand} />
            </main>

            <PublicFooter tenant={tenant} />
        </div>
    );
}
