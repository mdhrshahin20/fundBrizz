import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Check, LogIn, Minus, RefreshCw, Trash2 } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    cancelSubscription,
    changePlan,
    destroy,
    index,
    loginAs,
    profile as profileRoute,
    refund,
    resetTrial,
    suspend,
    transferOwnership,
    unsuspend,
} from '@/routes/admin/tenants';

type Usage = { used: number; limit: number | null };
type Member = { id: number; name: string; email: string; role: string | null };

type Props = {
    tenant: {
        id: string;
        name: string;
        hostname: string | null;
        url: string | null;
        owner_name: string | null;
        owner_email: string | null;
        phone: string | null;
        country: string | null;
        timezone: string | null;
        language: string | null;
        currency: string | null;
        suspended: boolean;
        created_at: string;
        trial_ends_at: string | null;
    };
    plan: { id: string; name: string } | null;
    plans: Array<{ id: string; name: string }>;
    members: Member[];
    subscription: {
        active: boolean;
        on_trial: boolean;
        on_grace_period: boolean;
        canceled: boolean;
        status: string | null;
        ends_at: string | null;
    };
    billing: {
        state: string;
        label: string;
        description: string;
        operations: { refund: boolean; cancel: boolean };
    };
    invoices: Array<{
        number: string;
        total: number;
        currency: string;
        status: string;
        date: string | null;
    }>;
    activity: Array<{ action: string; actor: string | null; at: string }>;
    usage: { members: Usage; campaigns: Usage; donors: Usage };
    flags: Array<{ key: string; label: string; enabled: boolean }>;
};

const fmtLimit = (u: Usage) =>
    u.limit === null ? `${u.used} / ∞` : `${u.used} / ${u.limit}`;

const money = (cents: number, currency: string) =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency.toUpperCase(),
    }).format(cents / 100);

function Field({ label, value }: { label: string; value: string | null }) {
    return (
        <>
            <dt className="text-muted-foreground">{label}</dt>
            <dd>{value || '—'}</dd>
        </>
    );
}

export default function TenantDetail({
    tenant,
    plan,
    plans,
    members,
    subscription,
    billing,
    invoices,
    activity,
    usage,
    flags,
}: Props) {
    const [editing, setEditing] = useState(false);
    const [newOwner, setNewOwner] = useState('');
    const [planId, setPlanId] = useState(plan?.id ?? '');

    const form = useForm({
        name: tenant.name,
        owner_name: tenant.owner_name ?? '',
        owner_email: tenant.owner_email ?? '',
        phone: tenant.phone ?? '',
        country: tenant.country ?? '',
        language: tenant.language ?? '',
    });

    const post = (url: string, confirmText?: string) => {
        if (confirmText && !confirm(confirmText)) return;
        router.post(url, {}, { preserveScroll: true });
    };

    const status = () => {
        if (tenant.suspended)
            return <Badge variant="destructive">Suspended</Badge>;
        if (subscription.active) return <Badge>Subscribed</Badge>;
        if (subscription.on_trial)
            return <Badge variant="secondary">Trial</Badge>;
        return <Badge variant="outline">Inactive</Badge>;
    };

    const saveProfile = (e: React.FormEvent) => {
        e.preventDefault();
        form.put(profileRoute(tenant.id).url, {
            preserveScroll: true,
            onSuccess: () => setEditing(false),
        });
    };

    const transfer = () => {
        if (!newOwner) return;
        router.post(
            transferOwnership(tenant.id).url,
            { email: newOwner },
            { preserveScroll: true, onSuccess: () => setNewOwner('') },
        );
    };

    const applyPlan = () => {
        router.post(
            changePlan(tenant.id).url,
            { plan_id: planId },
            { preserveScroll: true },
        );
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
                    Back to customers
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
                    <div className="flex flex-wrap items-center gap-2">
                        <a href={loginAs(tenant.id).url}>
                            <Button variant="outline" size="sm">
                                <LogIn className="size-4" />
                                Impersonate
                            </Button>
                        </a>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                post(resetTrial(tenant.id).url)
                            }
                        >
                            <RefreshCw className="size-4" />
                            Reset trial
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                post(
                                    (tenant.suspended
                                        ? unsuspend(tenant.id)
                                        : suspend(tenant.id)
                                    ).url,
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
                    {/* Customer profile */}
                    <section className="rounded-xl border border-border p-5 md:col-span-2">
                        <div className="mb-3 flex items-center justify-between">
                            <h2 className="font-medium">Customer profile</h2>
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => setEditing((e) => !e)}
                            >
                                {editing ? 'Cancel' : 'Edit'}
                            </Button>
                        </div>

                        {editing ? (
                            <form
                                onSubmit={saveProfile}
                                className="grid gap-4 sm:grid-cols-2"
                            >
                                <div className="grid gap-1.5">
                                    <Label htmlFor="name">Organization</Label>
                                    <Input
                                        id="name"
                                        value={form.data.name}
                                        onChange={(e) =>
                                            form.setData('name', e.target.value)
                                        }
                                    />
                                    <InputError message={form.errors.name} />
                                </div>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="owner_name">Owner</Label>
                                    <Input
                                        id="owner_name"
                                        value={form.data.owner_name}
                                        onChange={(e) =>
                                            form.setData(
                                                'owner_name',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="owner_email">Email</Label>
                                    <Input
                                        id="owner_email"
                                        type="email"
                                        value={form.data.owner_email}
                                        onChange={(e) =>
                                            form.setData(
                                                'owner_email',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={form.errors.owner_email}
                                    />
                                </div>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="phone">Phone</Label>
                                    <Input
                                        id="phone"
                                        value={form.data.phone}
                                        onChange={(e) =>
                                            form.setData('phone', e.target.value)
                                        }
                                    />
                                </div>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="country">
                                        Country (2-letter)
                                    </Label>
                                    <Input
                                        id="country"
                                        maxLength={2}
                                        value={form.data.country}
                                        onChange={(e) =>
                                            form.setData(
                                                'country',
                                                e.target.value.toUpperCase(),
                                            )
                                        }
                                    />
                                </div>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="language">Language</Label>
                                    <Input
                                        id="language"
                                        value={form.data.language}
                                        onChange={(e) =>
                                            form.setData(
                                                'language',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <div className="sm:col-span-2">
                                    <Button
                                        type="submit"
                                        size="sm"
                                        disabled={form.processing}
                                    >
                                        Save profile
                                    </Button>
                                </div>
                            </form>
                        ) : (
                            <dl className="grid grid-cols-2 gap-y-2 text-sm sm:grid-cols-4">
                                <Field
                                    label="Organization"
                                    value={tenant.name}
                                />
                                <Field label="Owner" value={tenant.owner_name} />
                                <Field label="Email" value={tenant.owner_email} />
                                <Field label="Phone" value={tenant.phone} />
                                <Field label="Country" value={tenant.country} />
                                <Field
                                    label="Timezone"
                                    value={tenant.timezone}
                                />
                                <Field
                                    label="Language"
                                    value={tenant.language}
                                />
                                <Field
                                    label="Currency"
                                    value={tenant.currency}
                                />
                                <Field
                                    label="Signup date"
                                    value={tenant.created_at}
                                />
                                <Field
                                    label="Current plan"
                                    value={plan?.name ?? 'No plan'}
                                />
                                <Field
                                    label="Trial ends"
                                    value={tenant.trial_ends_at}
                                />
                            </dl>
                        )}
                    </section>

                    {/* Subscription + billing actions */}
                    <section className="rounded-xl border border-border p-5">
                        <h2 className="mb-3 font-medium">Subscription</h2>
                        <dl className="grid grid-cols-2 gap-y-2 text-sm">
                            <dt className="text-muted-foreground">
                                Billing state
                            </dt>
                            <dd className="font-medium">{billing.label}</dd>
                            <dt className="text-muted-foreground">Status</dt>
                            <dd>{subscription.status ?? '—'}</dd>
                            <dt className="text-muted-foreground">Ends</dt>
                            <dd>{subscription.ends_at ?? '—'}</dd>
                        </dl>
                        <p className="mt-2 text-xs text-muted-foreground">
                            {billing.description}
                        </p>

                        {/* Change plan (operator override) */}
                        <div className="mt-4 flex items-end gap-2">
                            <div className="grid flex-1 gap-1.5">
                                <Label htmlFor="plan">Change plan</Label>
                                <select
                                    id="plan"
                                    value={planId}
                                    onChange={(e) => setPlanId(e.target.value)}
                                    className="h-9 rounded-md border border-input bg-transparent px-2 text-sm"
                                >
                                    <option value="">No plan</option>
                                    {plans.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={applyPlan}
                            >
                                Apply
                            </Button>
                        </div>

                        <div className="mt-4 flex flex-wrap gap-2">
                            {billing.operations.refund && (
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        post(
                                            refund(tenant.id).url,
                                            "Refund this customer's most recent charge?",
                                        )
                                    }
                                >
                                    Refund
                                </Button>
                            )}
                            {billing.operations.cancel && (
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    className="text-destructive"
                                    onClick={() =>
                                        post(
                                            cancelSubscription(tenant.id).url,
                                            "Cancel this customer's subscription at period end?",
                                        )
                                    }
                                >
                                    Cancel subscription
                                </Button>
                            )}
                        </div>
                    </section>

                    {/* Usage */}
                    <section className="rounded-xl border border-border p-5">
                        <h2 className="mb-3 font-medium">Usage vs. plan limits</h2>
                        <dl className="grid grid-cols-2 gap-y-2 text-sm">
                            <dt className="text-muted-foreground">Members</dt>
                            <dd>{fmtLimit(usage.members)}</dd>
                            <dt className="text-muted-foreground">Campaigns</dt>
                            <dd>{fmtLimit(usage.campaigns)}</dd>
                            <dt className="text-muted-foreground">Donors</dt>
                            <dd>{fmtLimit(usage.donors)}</dd>
                        </dl>
                    </section>

                    {/* Transfer ownership */}
                    <section className="rounded-xl border border-border p-5">
                        <h2 className="mb-3 font-medium">Ownership</h2>
                        <p className="text-sm text-muted-foreground">
                            Current owner: {tenant.owner_name ?? '—'}
                        </p>
                        <div className="mt-3 flex items-end gap-2">
                            <div className="grid flex-1 gap-1.5">
                                <Label htmlFor="owner">Transfer to member</Label>
                                <select
                                    id="owner"
                                    value={newOwner}
                                    onChange={(e) => setNewOwner(e.target.value)}
                                    className="h-9 rounded-md border border-input bg-transparent px-2 text-sm"
                                >
                                    <option value="">Choose a member…</option>
                                    {members.map((m) => (
                                        <option key={m.id} value={m.email}>
                                            {m.name} ({m.role ?? 'member'})
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={!newOwner}
                                onClick={transfer}
                            >
                                Transfer
                            </Button>
                        </div>
                    </section>

                    {/* Feature flags */}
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

                    {/* Invoices */}
                    <section className="rounded-xl border border-border p-5">
                        <h2 className="mb-3 font-medium">Invoices</h2>
                        {invoices.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No invoices yet.
                            </p>
                        ) : (
                            <table className="w-full text-sm">
                                <tbody className="divide-y divide-border">
                                    {invoices.map((inv) => (
                                        <tr key={inv.number}>
                                            <td className="py-2 font-mono text-xs">
                                                {inv.number}
                                            </td>
                                            <td className="py-2 text-muted-foreground">
                                                {inv.date ?? '—'}
                                            </td>
                                            <td className="py-2 text-right">
                                                {money(inv.total, inv.currency)}
                                            </td>
                                            <td className="py-2 text-right">
                                                <span className="rounded-full bg-muted px-2 py-0.5 text-xs capitalize text-muted-foreground">
                                                    {inv.status}
                                                </span>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                    </section>

                    {/* Activity */}
                    <section className="rounded-xl border border-border p-5">
                        <h2 className="mb-3 font-medium">Activity</h2>
                        {activity.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No recent activity.
                            </p>
                        ) : (
                            <ul className="flex flex-col gap-2 text-sm">
                                {activity.map((a, i) => (
                                    <li
                                        key={i}
                                        className="flex items-center justify-between gap-2"
                                    >
                                        <span className="font-mono text-xs">
                                            {a.action}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {a.actor ?? 'system'} · {a.at}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>
            </div>
        </>
    );
}
