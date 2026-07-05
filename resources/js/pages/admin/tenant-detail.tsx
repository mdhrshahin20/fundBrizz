import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Check, LogIn, Minus, RefreshCw, Trash2 } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    destroy,
    index,
    loginAs,
    resetTrial,
    suspend,
    unsuspend,
} from '@/routes/admin/tenants';

type Usage = { used: number; limit: number | null };

type Props = {
    tenant: {
        id: string;
        name: string;
        hostname: string | null;
        url: string | null;
        owner_name: string | null;
        owner_email: string | null;
        suspended: boolean;
        created_at: string;
        trial_ends_at: string | null;
    };
    plan: { id: string; name: string } | null;
    subscription: {
        active: boolean;
        on_trial: boolean;
        on_grace_period: boolean;
        canceled: boolean;
        status: string | null;
        ends_at: string | null;
    };
    usage: { members: Usage; campaigns: Usage };
    flags: Array<{ key: string; label: string; enabled: boolean }>;
};

const fmtLimit = (u: Usage) =>
    u.limit === null ? `${u.used} / ∞` : `${u.used} / ${u.limit}`;

export default function TenantDetail({
    tenant,
    plan,
    subscription,
    usage,
    flags,
}: Props) {
    const status = () => {
        if (tenant.suspended)
            return <Badge variant="destructive">Suspended</Badge>;
        if (subscription.active) return <Badge>Subscribed</Badge>;
        if (subscription.on_trial)
            return <Badge variant="secondary">Trial</Badge>;
        return <Badge variant="outline">Inactive</Badge>;
    };

    const remove = () => {
        if (
            confirm(
                `Permanently delete ${tenant.name} and its database? This cannot be undone.`,
            )
        ) {
            router.delete(destroy(tenant.id).url, {
                onSuccess: () => router.visit(index().url),
            });
        }
    };

    return (
        <>
            <Head title={tenant.name} />

            <div className="flex flex-col gap-6">
                <Link
                    href={index()}
                    className="flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    Back to workspaces
                </Link>

                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-3">
                            <h1 className="text-2xl font-semibold">
                                {tenant.name}
                            </h1>
                            {status()}
                        </div>
                        <p className="text-sm text-muted-foreground">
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
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <a href={loginAs(tenant.id).url}>
                            <Button variant="outline" size="sm">
                                <LogIn className="size-4" />
                                Log in as owner
                            </Button>
                        </a>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                router.post(
                                    resetTrial(tenant.id).url,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <RefreshCw className="size-4" />
                            Reset trial
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                router.post(
                                    (tenant.suspended
                                        ? unsuspend(tenant.id)
                                        : suspend(tenant.id)
                                    ).url,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            {tenant.suspended ? 'Reactivate' : 'Suspend'}
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            title="Delete workspace"
                            onClick={remove}
                        >
                            <Trash2 className="size-4 text-destructive" />
                        </Button>
                    </div>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    <section className="rounded-xl border border-border p-5">
                        <h2 className="mb-3 font-medium">Account</h2>
                        <dl className="grid grid-cols-2 gap-y-2 text-sm">
                            <dt className="text-muted-foreground">Owner</dt>
                            <dd>{tenant.owner_name ?? '—'}</dd>
                            <dt className="text-muted-foreground">Plan</dt>
                            <dd>{plan?.name ?? 'No plan'}</dd>
                            <dt className="text-muted-foreground">Created</dt>
                            <dd>{tenant.created_at}</dd>
                            <dt className="text-muted-foreground">Trial ends</dt>
                            <dd>{tenant.trial_ends_at ?? '—'}</dd>
                        </dl>
                    </section>

                    <section className="rounded-xl border border-border p-5">
                        <h2 className="mb-3 font-medium">Subscription</h2>
                        <dl className="grid grid-cols-2 gap-y-2 text-sm">
                            <dt className="text-muted-foreground">Status</dt>
                            <dd>{subscription.status ?? '—'}</dd>
                            <dt className="text-muted-foreground">
                                Grace period
                            </dt>
                            <dd>{subscription.on_grace_period ? 'Yes' : 'No'}</dd>
                            <dt className="text-muted-foreground">Canceled</dt>
                            <dd>{subscription.canceled ? 'Yes' : 'No'}</dd>
                            <dt className="text-muted-foreground">Ends</dt>
                            <dd>{subscription.ends_at ?? '—'}</dd>
                        </dl>
                    </section>

                    <section className="rounded-xl border border-border p-5">
                        <h2 className="mb-3 font-medium">Usage vs. plan limits</h2>
                        <dl className="grid grid-cols-2 gap-y-2 text-sm">
                            <dt className="text-muted-foreground">Members</dt>
                            <dd>{fmtLimit(usage.members)}</dd>
                            <dt className="text-muted-foreground">Campaigns</dt>
                            <dd>{fmtLimit(usage.campaigns)}</dd>
                        </dl>
                    </section>

                    <section className="rounded-xl border border-border p-5">
                        <h2 className="mb-3 font-medium">Feature flags</h2>
                        <ul className="flex flex-col gap-2 text-sm">
                            {flags.map((flag) => (
                                <li
                                    key={flag.key}
                                    className="flex items-center gap-2"
                                >
                                    {flag.enabled ? (
                                        <Check className="size-4 text-primary" />
                                    ) : (
                                        <Minus className="size-4 text-muted-foreground" />
                                    )}
                                    <span
                                        className={
                                            flag.enabled
                                                ? ''
                                                : 'text-muted-foreground'
                                        }
                                    >
                                        {flag.label}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                </div>
            </div>
        </>
    );
}
