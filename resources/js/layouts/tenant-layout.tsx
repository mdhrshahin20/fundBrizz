import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { TenantSidebar } from '@/components/tenant-sidebar';
import { Separator } from '@/components/ui/separator';
import { SidebarTrigger } from '@/components/ui/sidebar';

type TenantSharedProps = {
    tenant: { id: string; name: string; hostname: string } | null;
    flash: { status: string | null };
};

/**
 * App shell for the tenant-facing product (served on tenant subdomains). Uses the
 * collapsible sidebar with tenant navigation (see TenantSidebar). Flash messages
 * surface as toasts. All nav uses relative route helpers so links stay on the
 * current subdomain.
 */
export default function TenantLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const page = usePage<TenantSharedProps>();
    const { tenant, flash } = page.props;

    // Apply the house mint + olive palette to the workspace admin (this layout
    // only wraps the tenant/* admin pages, never the public hosted site).
    useEffect(() => {
        document.documentElement.classList.add('theme-mint-olive');

        return () => {
            document.documentElement.classList.remove('theme-mint-olive');
        };
    }, []);

    useEffect(() => {
        if (flash.status) {
            toast.success(flash.status);
        }
    }, [flash.status]);

    return (
        <AppShell variant="sidebar">
            <TenantSidebar />
            <AppContent variant="sidebar" className="overflow-x-hidden">
                <header className="flex h-16 shrink-0 items-center gap-2 border-b border-border/60 px-4 md:px-6">
                    <SidebarTrigger className="-ml-1" />
                    <Separator
                        orientation="vertical"
                        className="mr-1 data-[orientation=vertical]:h-5"
                    />
                    <span className="text-sm font-medium">
                        {tenant?.name ?? 'Workspace'}
                    </span>
                </header>

                {/* One consistent content frame for every workspace-admin page —
                    pages fill this and must not set their own page-level max-width. */}
                <div className="flex-1 p-4 md:p-6">
                    {/* Keyed by URL so each navigation gets a subtle fade-in. */}
                    <div
                        key={page.url}
                        className="mx-auto w-full max-w-6xl animate-in fade-in-0 slide-in-from-bottom-1 duration-300"
                    >
                        {children}
                    </div>
                </div>
            </AppContent>
        </AppShell>
    );
}
