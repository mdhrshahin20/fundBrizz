import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Check, Lock, Plus, ShieldCheck, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    destroy as destroyRole,
    permissions as rolePermissions,
    store as storeRole,
} from '@/routes/tenant/roles';

type Permission = { key: string; label: string };

type Group = { label: string; permissions: Permission[] };

type Role = {
    id: number;
    name: string;
    permissions: string[];
    members_count: number;
    is_core: boolean;
    is_owner: boolean;
    editable: boolean;
    deletable: boolean;
};

type Props = {
    roles: Role[];
    groups: Group[];
    planAllows: boolean;
    canManage: boolean;
};

export default function Roles({ roles, groups, planAllows, canManage }: Props) {
    const { flash } = usePage<{ flash: { status: string | null } }>().props;
    const [creating, setCreating] = useState(false);

    return (
        <>
            <Head title="Roles & permissions" />

            <div className="flex flex-col gap-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                            <ShieldCheck className="size-5 text-primary" />
                            Roles & permissions
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Control exactly what each role can do. The Owner
                            role always keeps full access.
                        </p>
                    </div>
                    {planAllows && canManage && (
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setCreating((v) => !v)}
                        >
                            <Plus className="size-4" />
                            New role
                        </Button>
                    )}
                </div>

                {flash.status && (
                    <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">
                        {flash.status}
                    </div>
                )}

                {!planAllows && (
                    <div className="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        <Lock className="mt-0.5 size-4 shrink-0" />
                        <p>
                            Custom roles and permissions are available on higher
                            plans. You can review the current setup below;
                            upgrade to edit it.
                        </p>
                    </div>
                )}

                {creating && (
                    <NewRoleForm
                        groups={groups}
                        onClose={() => setCreating(false)}
                    />
                )}

                <div className="flex flex-col gap-5">
                    {roles.map((role) => (
                        <RoleCard key={role.id} role={role} groups={groups} />
                    ))}
                </div>
            </div>
        </>
    );
}

function RoleCard({ role, groups }: { role: Role; groups: Group[] }) {
    const [selected, setSelected] = useState<Set<string>>(
        () => new Set(role.permissions),
    );
    const [saving, setSaving] = useState(false);

    const allKeys = groups.flatMap((g) => g.permissions.map((p) => p.key));
    const grantedCount = role.is_owner
        ? allKeys.length
        : allKeys.filter((k) => selected.has(k)).length;

    const dirty =
        !role.is_owner &&
        (selected.size !== role.permissions.length ||
            role.permissions.some((p) => !selected.has(p)));

    const toggle = (key: string) => {
        if (!role.editable) {
            return;
        }

        setSelected((prev) => {
            const next = new Set(prev);

            if (next.has(key)) {
                next.delete(key);
            } else {
                next.add(key);
            }

            return next;
        });
    };

    const save = () => {
        setSaving(true);
        router.put(
            rolePermissions(role.id).url,
            { permissions: Array.from(selected) },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            },
        );
    };

    const remove = () => {
        if (!window.confirm(`Delete the “${role.name}” role?`)) {
            return;
        }

        router.delete(destroyRole(role.id).url, { preserveScroll: true });
    };

    return (
        <section className="rounded-2xl border border-border bg-card shadow-sm">
            <header className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-5 py-4">
                <div>
                    <h2 className="flex items-center gap-2 font-semibold">
                        {role.name}
                        {role.is_owner && (
                            <span className="inline-flex items-center gap-1 rounded-full bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground">
                                <Lock className="size-3" />
                                Full access
                            </span>
                        )}
                        {role.is_core && !role.is_owner && (
                            <span className="rounded-full bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground">
                                Built-in
                            </span>
                        )}
                    </h2>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {grantedCount} permission{grantedCount === 1 ? '' : 's'}{' '}
                        · {role.members_count} member
                        {role.members_count === 1 ? '' : 's'}
                    </p>
                </div>
                <div className="flex items-center gap-2">
                    {role.deletable && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={remove}
                            disabled={role.members_count > 0}
                            title={
                                role.members_count > 0
                                    ? 'Reassign members before deleting'
                                    : 'Delete role'
                            }
                        >
                            <Trash2 className="size-4" />
                        </Button>
                    )}
                    {role.editable && (
                        <Button
                            type="button"
                            size="sm"
                            onClick={save}
                            disabled={!dirty || saving}
                        >
                            {saving ? 'Saving…' : 'Save'}
                        </Button>
                    )}
                </div>
            </header>

            <div className="grid gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
                {groups.map((group) => (
                    <div key={group.label} className="flex flex-col gap-1.5">
                        <h3 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                            {group.label}
                        </h3>
                        {group.permissions.map((permission) => {
                            const granted =
                                role.is_owner || selected.has(permission.key);

                            return (
                                <label
                                    key={permission.key}
                                    className={`flex items-center gap-2 text-sm ${
                                        role.editable
                                            ? 'cursor-pointer'
                                            : 'cursor-default'
                                    }`}
                                >
                                    <span
                                        className={`flex size-4 items-center justify-center rounded border ${
                                            granted
                                                ? 'border-primary bg-primary text-primary-foreground'
                                                : 'border-input'
                                        }`}
                                    >
                                        {granted ? (
                                            <Check className="size-3" />
                                        ) : (
                                            <X className="size-3 opacity-0" />
                                        )}
                                    </span>
                                    <input
                                        type="checkbox"
                                        className="sr-only"
                                        checked={granted}
                                        disabled={
                                            role.is_owner || !role.editable
                                        }
                                        onChange={() => toggle(permission.key)}
                                    />
                                    <span
                                        className={
                                            granted
                                                ? ''
                                                : 'text-muted-foreground'
                                        }
                                    >
                                        {permission.label}
                                    </span>
                                </label>
                            );
                        })}
                    </div>
                ))}
            </div>
        </section>
    );
}

function NewRoleForm({
    groups,
    onClose,
}: {
    groups: Group[];
    onClose: () => void;
}) {
    const form = useForm<{ name: string; permissions: string[] }>({
        name: '',
        permissions: [],
    });
    const { data, setData, errors, processing } = form;

    const toggle = (key: string) => {
        setData(
            'permissions',
            data.permissions.includes(key)
                ? data.permissions.filter((p) => p !== key)
                : [...data.permissions, key],
        );
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(storeRole().url, {
            preserveScroll: true,
            onSuccess: () => onClose(),
        });
    };

    return (
        <form
            onSubmit={submit}
            className="flex flex-col gap-4 rounded-2xl border border-primary/40 bg-card p-5 shadow-sm"
        >
            <div className="grid gap-1.5">
                <Label htmlFor="role_name">Role name</Label>
                <Input
                    id="role_name"
                    placeholder="e.g. Campaign manager"
                    value={data.name}
                    onChange={(e) => setData('name', e.target.value)}
                    className="max-w-sm"
                />
                <InputError message={errors.name} />
            </div>

            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                {groups.map((group) => (
                    <div key={group.label} className="flex flex-col gap-1.5">
                        <h3 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                            {group.label}
                        </h3>
                        {group.permissions.map((permission) => (
                            <label
                                key={permission.key}
                                className="flex cursor-pointer items-center gap-2 text-sm"
                            >
                                <input
                                    type="checkbox"
                                    className="size-4 accent-primary"
                                    checked={data.permissions.includes(
                                        permission.key,
                                    )}
                                    onChange={() => toggle(permission.key)}
                                />
                                {permission.label}
                            </label>
                        ))}
                    </div>
                ))}
            </div>

            <div className="flex items-center gap-3">
                <Button type="submit" disabled={processing}>
                    {processing ? 'Creating…' : 'Create role'}
                </Button>
                <Button type="button" variant="ghost" onClick={onClose}>
                    Cancel
                </Button>
            </div>
        </form>
    );
}
