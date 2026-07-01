import { Link, router, usePage } from '@inertiajs/react';
import { CreditCard, LayoutGrid, LogOut, Users } from 'lucide-react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { dashboard, logout } from '@/routes';
import { show as billingShow } from '@/routes/tenant/billing';
import { index as membersIndex } from '@/routes/tenant/members';

type TenantSharedProps = {
    tenant: { id: string; name: string; hostname: string } | null;
    auth: {
        user: { name: string; email: string } | null;
        role: string | null;
        permissions: string[];
    };
    flash: { status: string | null };
};

/**
 * App shell for the tenant-facing product (served on tenant subdomains).
 * All navigation uses tenant route helpers, which Wayfinder emits as relative
 * URLs so they stay on the current subdomain. The sidebar grows in later phases
 * (members, billing, settings).
 */
export default function TenantLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const { tenant, auth, flash } = usePage<TenantSharedProps>().props;
    const canViewMembers = auth.permissions.includes('members.view');
    const canViewBilling = auth.permissions.includes('billing.view');

    useEffect(() => {
        if (flash.status) {
            toast.success(flash.status);
        }
    }, [flash.status]);

    return (
        <div className="min-h-screen bg-background text-foreground">
            <header className="border-b border-border">
                <div className="mx-auto flex h-14 max-w-6xl items-center gap-4 px-4">
                    <Link
                        href={dashboard()}
                        className="flex items-center gap-2 font-semibold"
                    >
                        <span className="flex size-7 items-center justify-center rounded-md bg-primary text-primary-foreground">
                            {tenant?.name?.charAt(0).toUpperCase() ?? 'W'}
                        </span>
                        {tenant?.name ?? 'Workspace'}
                    </Link>

                    <nav className="ml-4 flex items-center gap-1 text-sm">
                        <Link
                            href={dashboard()}
                            className="flex items-center gap-2 rounded-md px-3 py-1.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                        >
                            <LayoutGrid className="size-4" />
                            Dashboard
                        </Link>
                        {canViewMembers && (
                            <Link
                                href={membersIndex()}
                                className="flex items-center gap-2 rounded-md px-3 py-1.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                            >
                                <Users className="size-4" />
                                Members
                            </Link>
                        )}
                        {canViewBilling && (
                            <Link
                                href={billingShow()}
                                className="flex items-center gap-2 rounded-md px-3 py-1.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                            >
                                <CreditCard className="size-4" />
                                Billing
                            </Link>
                        )}
                    </nav>

                    <div className="ml-auto flex items-center gap-3">
                        <div className="hidden text-right sm:block">
                            <div className="text-sm font-medium">
                                {auth.user?.name}
                            </div>
                            <div className="text-xs text-muted-foreground">
                                {auth.user?.email}
                            </div>
                        </div>
                        <Button
                            variant="ghost"
                            size="icon"
                            title="Log out"
                            onClick={() => router.post(logout().url)}
                        >
                            <LogOut className="size-4" />
                        </Button>
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-6xl px-4 py-8">{children}</main>
        </div>
    );
}
