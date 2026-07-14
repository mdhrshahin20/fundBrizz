import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Check, Copy, ShieldCheck, Trash2, UserPlus } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { destroy, store, update } from '@/routes/admin/staff';

type Role = {
    name: string;
    label: string;
    full_access: boolean;
    groups: string[];
};

type Staff = {
    id: number;
    name: string;
    email: string;
    role: string;
    is_super_admin: boolean;
    is_self: boolean;
    joined_at: string | null;
};

type Props = {
    staff: Staff[];
    roles: Role[];
};

function roleLabel(roles: Role[], name: string): string {
    return roles.find((r) => r.name === name)?.label ?? name.replace('_', ' ');
}

export default function AdminStaff({ staff, roles }: Props) {
    const newPassword = usePage<{
        flash: { new_staff_password: string | null };
    }>().props.flash.new_staff_password;

    const [copied, setCopied] = useState(false);

    const form = useForm<{ name: string; email: string; role: string }>({
        name: '',
        email: '',
        role: roles.find((r) => !r.full_access)?.name ?? roles[0]?.name ?? '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(store().url, {
            preserveScroll: true,
            onSuccess: () => form.reset('name', 'email'),
        });
    };

    const changeRole = (u: Staff, role: string) => {
        router.put(update(u.id).url, { role }, { preserveScroll: true });
    };

    const revoke = (u: Staff) => {
        if (confirm(`Revoke ${u.name}'s platform access?`)) {
            router.delete(destroy(u.id).url, { preserveScroll: true });
        }
    };

    const copyPassword = () => {
        if (!newPassword) {
return;
}

        navigator.clipboard.writeText(newPassword);
        setCopied(true);
        setTimeout(() => setCopied(false), 2000);
    };

    return (
        <>
            <Head title="Platform staff" />

            <div className="flex flex-col gap-8">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Platform staff
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Invite operators and control which platform sections
                        each can access.
                    </p>
                </div>

                {/* One-time temporary password reveal */}
                {newPassword && (
                    <div className="rounded-2xl border border-emerald-500/40 bg-emerald-50 p-5 dark:bg-emerald-950/30">
                        <div className="text-sm font-medium text-emerald-900 dark:text-emerald-200">
                            Operator added. Share this one-time password
                            securely — it won't be shown again.
                        </div>
                        <div className="mt-3 flex items-center gap-2">
                            <code className="flex-1 rounded-md border border-emerald-500/30 bg-background px-3 py-2 font-mono text-sm">
                                {newPassword}
                            </code>
                            <Button
                                type="button"
                                variant="outline"
                                size="icon"
                                onClick={copyPassword}
                            >
                                {copied ? (
                                    <Check className="size-4" />
                                ) : (
                                    <Copy className="size-4" />
                                )}
                            </Button>
                        </div>
                        <p className="mt-2 text-xs text-emerald-800/80 dark:text-emerald-300/70">
                            They should sign in and change it from their account
                            settings.
                        </p>
                    </div>
                )}

                {/* Staff roster */}
                <div className="overflow-hidden rounded-2xl border border-border bg-card">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 font-medium">
                                    Operator
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Access level
                                </th>
                                <th className="px-4 py-3 font-medium">Added</th>
                                <th className="px-4 py-3" />
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {staff.map((u) => (
                                <tr key={u.id} className="hover:bg-muted/30">
                                    <td className="px-4 py-3">
                                        <div className="flex items-center gap-2">
                                            {u.is_super_admin && (
                                                <ShieldCheck className="size-4 text-emerald-600 dark:text-emerald-400" />
                                            )}
                                            <div>
                                                <div className="flex items-center gap-2 font-medium">
                                                    {u.name}
                                                    {u.is_self && (
                                                        <span className="rounded-full bg-muted px-2 py-0.5 text-[10px] font-medium text-muted-foreground">
                                                            You
                                                        </span>
                                                    )}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {u.email}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td className="px-4 py-3">
                                        {u.is_self ? (
                                            <span className="text-muted-foreground capitalize">
                                                {roleLabel(roles, u.role)}
                                            </span>
                                        ) : (
                                            <select
                                                value={u.role}
                                                onChange={(e) =>
                                                    changeRole(
                                                        u,
                                                        e.target.value,
                                                    )
                                                }
                                                className="h-9 rounded-md border border-input bg-transparent px-2 text-sm"
                                            >
                                                {roles.map((r) => (
                                                    <option
                                                        key={r.name}
                                                        value={r.name}
                                                    >
                                                        {r.label}
                                                        {r.full_access
                                                            ? ' — full access'
                                                            : ''}
                                                    </option>
                                                ))}
                                            </select>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 text-muted-foreground">
                                        {u.joined_at ?? '—'}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        {!u.is_self && (
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                onClick={() => revoke(u)}
                                            >
                                                <Trash2 className="size-4 text-destructive" />
                                            </Button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {/* Invite operator */}
                <form
                    onSubmit={submit}
                    className="flex flex-col gap-4 rounded-2xl border border-dashed border-border p-5"
                >
                    <div className="flex items-center gap-2 text-sm font-medium">
                        <UserPlus className="size-4" />
                        Add operator
                    </div>
                    <div className="grid gap-4 sm:grid-cols-3">
                        <div className="grid gap-1.5">
                            <Label htmlFor="name">Name</Label>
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
                            <Label htmlFor="email">Email</Label>
                            <Input
                                id="email"
                                type="email"
                                value={form.data.email}
                                onChange={(e) =>
                                    form.setData('email', e.target.value)
                                }
                            />
                            <InputError message={form.errors.email} />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="role">Access level</Label>
                            <select
                                id="role"
                                value={form.data.role}
                                onChange={(e) =>
                                    form.setData('role', e.target.value)
                                }
                                className={cn(
                                    'h-9 rounded-md border border-input bg-transparent px-2 text-sm',
                                )}
                            >
                                {roles.map((r) => (
                                    <option key={r.name} value={r.name}>
                                        {r.label}
                                        {r.full_access ? ' — full access' : ''}
                                    </option>
                                ))}
                            </select>
                            <InputError message={form.errors.role} />
                        </div>
                    </div>
                    <div>
                        <Button type="submit" disabled={form.processing}>
                            Add operator
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}
