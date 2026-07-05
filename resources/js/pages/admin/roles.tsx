import { Head, router, useForm } from '@inertiajs/react';
import { Lock, Plus, ShieldCheck, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { assign, destroy, store, update } from '@/routes/admin/roles';
import { cn } from '@/lib/utils';

type Role = {
    id: number;
    name: string;
    label: string;
    permissions: string[];
    is_system: boolean;
    locked: boolean;
};

type Staff = {
    id: number;
    name: string;
    email: string;
    role: string;
    is_super_admin: boolean;
};

type Props = {
    roles: Role[];
    groups: string[];
    staff: Staff[];
    roleOptions: string[];
};

function GroupChip({
    group,
    active,
    disabled,
    onToggle,
}: {
    group: string;
    active: boolean;
    disabled: boolean;
    onToggle: () => void;
}) {
    return (
        <button
            type="button"
            disabled={disabled}
            onClick={onToggle}
            className={cn(
                'rounded-full px-3 py-1 text-xs font-medium transition',
                active
                    ? 'bg-emerald-600 text-white'
                    : 'bg-muted text-muted-foreground hover:text-foreground',
                disabled && 'cursor-not-allowed opacity-70',
            )}
        >
            {group}
        </button>
    );
}

export default function AdminRoles({
    roles,
    groups,
    staff,
    roleOptions,
}: Props) {
    const addForm = useForm<{ label: string; permissions: string[] }>({
        label: '',
        permissions: [],
    });

    const togglePermission = (role: Role, group: string) => {
        if (role.locked) return;
        const permissions = role.permissions.includes(group)
            ? role.permissions.filter((g) => g !== group)
            : [...role.permissions, group];
        router.put(update(role.id).url, { permissions }, { preserveScroll: true });
    };

    const toggleAddPermission = (group: string) => {
        addForm.setData(
            'permissions',
            addForm.data.permissions.includes(group)
                ? addForm.data.permissions.filter((g) => g !== group)
                : [...addForm.data.permissions, group],
        );
    };

    const submitAdd = (e: React.FormEvent) => {
        e.preventDefault();
        addForm.post(store().url, {
            preserveScroll: true,
            onSuccess: () => addForm.reset(),
        });
    };

    const setRole = (u: Staff, role: string) => {
        router.put(assign(u.id).url, { role }, { preserveScroll: true });
    };

    return (
        <>
            <Head title="Roles & permissions" />

            <div className="flex flex-col gap-8">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Roles & permissions
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Create roles and choose which platform sections each can
                        access.
                    </p>
                </div>

                {/* Roles */}
                <div className="flex flex-col gap-4">
                    {roles.map((role) => (
                        <div
                            key={role.id}
                            className="flex flex-col gap-3 rounded-2xl border border-border bg-card p-5 shadow-sm"
                        >
                            <div className="flex items-center justify-between gap-3">
                                <div className="flex items-center gap-2">
                                    <span className="font-medium">
                                        {role.label}
                                    </span>
                                    {role.is_system && (
                                        <span className="rounded-full bg-muted px-2 py-0.5 text-[10px] font-medium text-muted-foreground">
                                            Built-in
                                        </span>
                                    )}
                                    {role.locked && (
                                        <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                                            <Lock className="size-3" />
                                            Full access
                                        </span>
                                    )}
                                </div>
                                {!role.is_system && (
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    `Delete the "${role.label}" role?`,
                                                )
                                            ) {
                                                router.delete(
                                                    destroy(role.id).url,
                                                    { preserveScroll: true },
                                                );
                                            }
                                        }}
                                    >
                                        <Trash2 className="size-4 text-destructive" />
                                    </Button>
                                )}
                            </div>
                            <div className="flex flex-wrap gap-2">
                                {groups.map((group) => (
                                    <GroupChip
                                        key={group}
                                        group={group}
                                        active={
                                            role.locked ||
                                            role.permissions.includes(group)
                                        }
                                        disabled={role.locked}
                                        onToggle={() =>
                                            togglePermission(role, group)
                                        }
                                    />
                                ))}
                            </div>
                        </div>
                    ))}
                </div>

                {/* Add role */}
                <form
                    onSubmit={submitAdd}
                    className="flex flex-col gap-4 rounded-2xl border border-dashed border-border p-5"
                >
                    <div className="flex items-center gap-2 text-sm font-medium">
                        <Plus className="size-4" />
                        New role
                    </div>
                    <div className="grid gap-1.5 sm:max-w-xs">
                        <Label htmlFor="label">Role name</Label>
                        <Input
                            id="label"
                            placeholder="e.g. Marketing"
                            value={addForm.data.label}
                            onChange={(e) =>
                                addForm.setData('label', e.target.value)
                            }
                        />
                        <InputError message={addForm.errors.label} />
                    </div>
                    <div>
                        <Label>Permissions</Label>
                        <div className="mt-2 flex flex-wrap gap-2">
                            {groups.map((group) => (
                                <GroupChip
                                    key={group}
                                    group={group}
                                    active={addForm.data.permissions.includes(
                                        group,
                                    )}
                                    disabled={false}
                                    onToggle={() => toggleAddPermission(group)}
                                />
                            ))}
                        </div>
                    </div>
                    <div>
                        <Button type="submit" disabled={addForm.processing}>
                            Create role
                        </Button>
                    </div>
                </form>

                {/* Staff assignment */}
                <div>
                    <h2 className="mb-3 text-sm font-medium">Platform staff</h2>
                    <div className="overflow-hidden rounded-2xl border border-border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Operator
                                    </th>
                                    <th className="px-4 py-3 font-medium">Role</th>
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
                                                    <div className="font-medium">
                                                        {u.name}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {u.email}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            <select
                                                value={u.role}
                                                onChange={(e) =>
                                                    setRole(u, e.target.value)
                                                }
                                                className="h-9 rounded-md border border-input bg-transparent px-2 text-sm capitalize"
                                            >
                                                {roleOptions.map((r) => (
                                                    <option key={r} value={r}>
                                                        {r.replace('_', ' ')}
                                                    </option>
                                                ))}
                                            </select>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </>
    );
}
