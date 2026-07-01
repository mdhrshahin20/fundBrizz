import { Link, router, usePage } from '@inertiajs/react';
import { Building2, LayoutGrid, LogOut, ShieldCheck } from 'lucide-react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { home, logout } from '@/routes';
import { dashboard } from '@/routes/admin';
import { index as tenantsIndex } from '@/routes/admin/tenants';

type AdminSharedProps = {
    auth: { user: { name: string; email: string } | null };
    flash: { status: string | null };
};

/**
 * Shell for the platform super-admin panel (central domain, /admin).
 */
export default function AdminLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const { auth, flash } = usePage<AdminSharedProps>().props;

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
                        <ShieldCheck className="size-5 text-primary" />
                        Platform Admin
                    </Link>

                    <nav className="ml-4 flex items-center gap-1 text-sm">
                        <Link
                            href={dashboard()}
                            className="flex items-center gap-2 rounded-md px-3 py-1.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                        >
                            <LayoutGrid className="size-4" />
                            Dashboard
                        </Link>
                        <Link
                            href={tenantsIndex()}
                            className="flex items-center gap-2 rounded-md px-3 py-1.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                        >
                            <Building2 className="size-4" />
                            Tenants
                        </Link>
                    </nav>

                    <div className="ml-auto flex items-center gap-3">
                        <Link
                            href={home()}
                            className="text-sm text-muted-foreground hover:text-foreground"
                        >
                            Exit admin
                        </Link>
                        <span className="text-sm font-medium">
                            {auth.user?.name}
                        </span>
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
