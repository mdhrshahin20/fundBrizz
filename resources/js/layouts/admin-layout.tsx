import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import { AdminSidebar } from '@/components/admin-sidebar';
import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { Separator } from '@/components/ui/separator';
import { SidebarTrigger } from '@/components/ui/sidebar';

type AdminSharedProps = {
    flash: { status: string | null };
};

/**
 * Shell for the platform super-admin panel (central domain, /admin). Uses the
 * collapsible sidebar with platform navigation (see AdminSidebar).
 */
export default function AdminLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const page = usePage<AdminSharedProps>();
    const { flash } = page.props;

    // Apply the house mint + olive palette to the whole document while in the
    // admin panel; revert on leave (covers portaled UI like the mobile sidebar).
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
            <AdminSidebar />
            <AppContent variant="sidebar" className="overflow-x-hidden">
                <header className="flex h-16 shrink-0 items-center gap-2 border-b border-border/60 px-4 md:px-6">
                    <SidebarTrigger className="-ml-1" />
                    <Separator
                        orientation="vertical"
                        className="mr-1 data-[orientation=vertical]:h-5"
                    />
                    <span className="text-sm font-medium">Platform Admin</span>
                </header>

                {/* One consistent content frame for every admin page — pages
                    fill this and must not set their own page-level max-width. */}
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
