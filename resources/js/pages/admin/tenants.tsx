import { Head, Link, router } from '@inertiajs/react';
import { LogIn, Trash2 } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    destroy,
    loginAs,
    show,
    suspend,
    unsuspend,
} from '@/routes/admin/tenants';

type Tenant = {
    id: string;
    name: string;
    hostname: string | null;
    url: string | null;
    owner_email: string | null;
    plan: string | null;
    subscribed: boolean;
    on_trial: boolean;
    suspended: boolean;
    created_at: string | null;
};

type Props = {
    tenants: Tenant[];
};

export default function AdminTenants({ tenants }: Props) {
    const toggleSuspend = (tenant: Tenant) => {
        const action = tenant.suspended
            ? unsuspend(tenant.id)
            : suspend(tenant.id);
        router.post(action.url, {}, { preserveScroll: true });
    };

    const remove = (tenant: Tenant) => {
        if (
            confirm(
                `Permanently delete ${tenant.name} and its database? This cannot be undone.`,
            )
        ) {
            router.delete(destroy(tenant.id).url, { preserveScroll: true });
        }
    };

    const status = (tenant: Tenant) => {
        if (tenant.suspended) {
return <Badge variant="destructive">Suspended</Badge>;
}

        if (tenant.subscribed) {
return <Badge>Subscribed</Badge>;
}

        if (tenant.on_trial) {
return <Badge variant="secondary">Trial</Badge>;
}

        return <Badge variant="outline">Inactive</Badge>;
    };

    return (
        <>
            <Head title="Tenants" />

            <div className="flex flex-col gap-6">
                <h1 className="text-2xl font-semibold">Workspaces</h1>

                <div className="overflow-hidden rounded-xl border border-border bg-card">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 font-medium">
                                    Workspace
                                </th>
                                <th className="px-4 py-3 font-medium">Plan</th>
                                <th className="px-4 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Created
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {tenants.map((tenant) => (
                                <tr key={tenant.id}>
                                    <td className="px-4 py-3">
                                        <Link
                                            href={show(tenant.id)}
                                            className="font-medium hover:underline"
                                        >
                                            {tenant.name}
                                        </Link>
                                        <div className="text-xs text-muted-foreground">
                                            {tenant.url ? (
                                                <a
                                                    href={tenant.url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="hover:underline"
                                                >
                                                    {tenant.hostname}
                                                </a>
                                            ) : (
                                                tenant.hostname
                                            )}{' '}
                                            · {tenant.owner_email}
                                        </div>
                                    </td>
                                    <td className="px-4 py-3 text-muted-foreground">
                                        {tenant.plan ?? '—'}
                                    </td>
                                    <td className="px-4 py-3">
                                        {status(tenant)}
                                    </td>
                                    <td className="px-4 py-3 text-muted-foreground">
                                        {tenant.created_at ?? '—'}
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex items-center justify-end gap-2">
                                            <a href={loginAs(tenant.id).url}>
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    title="Log in as owner"
                                                >
                                                    <LogIn className="size-4" />
                                                    Log in
                                                </Button>
                                            </a>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={() =>
                                                    toggleSuspend(tenant)
                                                }
                                            >
                                                {tenant.suspended
                                                    ? 'Reactivate'
                                                    : 'Suspend'}
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                title="Delete workspace"
                                                onClick={() => remove(tenant)}
                                            >
                                                <Trash2 className="size-4 text-destructive" />
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {tenants.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-4 py-8 text-center text-muted-foreground"
                                    >
                                        No workspaces yet.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}
