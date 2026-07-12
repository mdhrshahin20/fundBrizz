import { Head } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { BrandAssets, PublicFooter } from '@/components/public-ui';
import type { PublicBranding } from '@/components/public-ui';

type Props = {
    tenant: { name: string; branding: PublicBranding };
    email: string | null;
};

export default function Unsubscribe({ tenant, email }: Props) {
    const brand = tenant.branding.primary_color;

    return (
        <div
            className="flex min-h-screen flex-col bg-muted/30 text-foreground"
            style={{ fontFamily: tenant.branding.font_stack }}
        >
            <Head title={`Unsubscribed · ${tenant.name}`}>
                <meta name="robots" content="noindex" />
            </Head>
            <BrandAssets branding={tenant.branding} />

            <main className="flex flex-1 items-center justify-center px-4 py-16">
                <div className="w-full max-w-md rounded-3xl border border-border bg-card p-8 text-center shadow-sm">
                    <span
                        className="mx-auto flex size-14 items-center justify-center rounded-full"
                        style={{ background: `${brand}1a`, color: brand }}
                    >
                        <CheckCircle2 className="size-7" />
                    </span>
                    <h1 className="mt-5 text-xl font-bold tracking-tight">
                        You've been unsubscribed
                    </h1>
                    <p className="mt-2 text-sm text-muted-foreground">
                        {email ? (
                            <>
                                <span className="font-medium text-foreground">
                                    {email}
                                </span>{' '}
                                will no longer receive marketing emails from{' '}
                                {tenant.name}.
                            </>
                        ) : (
                            <>
                                You'll no longer receive marketing emails from{' '}
                                {tenant.name}.
                            </>
                        )}
                    </p>
                    <p className="mt-4 text-xs text-muted-foreground">
                        You may still receive transactional messages such as
                        donation receipts.
                    </p>
                </div>
            </main>

            <PublicFooter tenant={tenant} />
        </div>
    );
}
