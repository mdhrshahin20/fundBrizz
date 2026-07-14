import { Head, router, useForm } from '@inertiajs/react';
import { Check, Flag, Minus, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { destroy, store, update } from '@/routes/admin/features';

type FlagStatus = 'on' | 'off' | 'partial';

type Feature = {
    id: number;
    key: string;
    name: string;
    description: string | null;
    status: FlagStatus;
    rollout_percentage: number;
    enabled_tenants: string[];
    disabled_tenants: string[];
    is_active: boolean;
};

type TenantRef = { id: string; name: string };

type FlagRow = { key: string; label: string; plans: Record<string, boolean> };

type Usage = {
    tenant: string;
    plan: string | null;
    rows: Array<{ label: string; used: number; limit: number | null }>;
};

type Props = {
    features: Feature[];
    tenants: TenantRef[];
    flags: FlagRow[];
    plans: Array<{ id: string; name: string }>;
    usage: Usage[];
};

const STATUS_META: Record<FlagStatus, { label: string; tone: string }> = {
    on: { label: 'On', tone: 'bg-emerald-600 text-white' },
    partial: { label: 'Partial', tone: 'bg-amber-500 text-white' },
    off: { label: 'Off', tone: 'bg-zinc-500 text-white' },
};

function UsageBar({ used, limit }: { used: number; limit: number | null }) {
    if (limit === null) {
        return (
            <span className="text-xs text-muted-foreground">
                {used.toLocaleString()} · unlimited
            </span>
        );
    }

    const pct = Math.min(100, Math.round((used / Math.max(1, limit)) * 100));
    const over = used > limit;

    return (
        <div>
            <div className="mb-1 flex justify-between text-xs">
                <span className="text-muted-foreground">
                    {used} / {limit}
                </span>
                <span
                    className={
                        over
                            ? 'text-red-600 dark:text-red-400'
                            : 'text-muted-foreground'
                    }
                >
                    {pct}%
                </span>
            </div>
            <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                <div
                    className={`h-full rounded-full ${over ? 'bg-red-500' : 'bg-emerald-500'}`}
                    style={{ width: `${Math.max(pct, 3)}%` }}
                />
            </div>
        </div>
    );
}

function FlagCard({
    feature,
    tenants,
}: {
    feature: Feature;
    tenants: TenantRef[];
}) {
    const [draft, setDraft] = useState(feature);
    const [targeting, setTargeting] = useState(false);

    const dirty = JSON.stringify(draft) !== JSON.stringify(feature);

    const save = (override?: Partial<Feature>) => {
        const payload = { ...draft, ...override };
        router.put(update(feature.id).url, payload, { preserveScroll: true });
    };

    const setStatus = (status: FlagStatus) => {
        const next = { ...draft, status };
        setDraft(next);
        save(next);
    };

    const toggleTenant = (
        list: 'enabled_tenants' | 'disabled_tenants',
        id: string,
    ) => {
        const other =
            list === 'enabled_tenants' ? 'disabled_tenants' : 'enabled_tenants';
        const has = draft[list].includes(id);
        setDraft({
            ...draft,
            [list]: has
                ? draft[list].filter((t) => t !== id)
                : [...draft[list], id],
            // A workspace can't be both force-on and force-off.
            [other]: draft[other].filter((t) => t !== id),
        });
    };

    return (
        <div
            className={cn(
                'flex flex-col gap-4 rounded-2xl border bg-card p-5 shadow-sm',
                draft.is_active ? 'border-border' : 'border-dashed opacity-70',
            )}
        >
            <div className="flex items-start justify-between gap-3">
                <div>
                    <div className="flex items-center gap-2">
                        <span className="font-medium">{draft.name}</span>
                        <code className="rounded bg-muted px-1.5 py-0.5 font-mono text-[11px] text-muted-foreground">
                            {feature.key}
                        </code>
                    </div>
                    {draft.description && (
                        <p className="mt-0.5 text-sm text-muted-foreground">
                            {draft.description}
                        </p>
                    )}
                </div>
                <div className="flex items-center gap-2">
                    <label className="flex items-center gap-1.5 text-xs text-muted-foreground">
                        <input
                            type="checkbox"
                            checked={draft.is_active}
                            onChange={(e) => {
                                const next = {
                                    ...draft,
                                    is_active: e.target.checked,
                                };
                                setDraft(next);
                                save(next);
                            }}
                        />
                        {draft.is_active ? 'Live' : 'Killed'}
                    </label>
                    <Button
                        variant="ghost"
                        size="icon"
                        onClick={() => {
                            if (confirm(`Delete the "${draft.name}" flag?`)) {
                                router.delete(destroy(feature.id).url, {
                                    preserveScroll: true,
                                });
                            }
                        }}
                    >
                        <Trash2 className="size-4 text-destructive" />
                    </Button>
                </div>
            </div>

            {/* Status */}
            <div className="inline-flex w-fit rounded-lg border border-border p-1 text-xs">
                {(['on', 'partial', 'off'] as FlagStatus[]).map((s) => (
                    <button
                        key={s}
                        type="button"
                        onClick={() => setStatus(s)}
                        className={cn(
                            'rounded-md px-3 py-1 font-medium transition',
                            draft.status === s
                                ? STATUS_META[s].tone
                                : 'text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {STATUS_META[s].label}
                    </button>
                ))}
            </div>

            {/* Rollout percentage (partial only) */}
            {draft.status === 'partial' && (
                <div className="flex items-center gap-3">
                    <input
                        type="range"
                        min={0}
                        max={100}
                        value={draft.rollout_percentage}
                        onChange={(e) =>
                            setDraft({
                                ...draft,
                                rollout_percentage: Number(e.target.value),
                            })
                        }
                        className="flex-1 accent-amber-500"
                    />
                    <span className="w-12 text-right text-sm tabular-nums">
                        {draft.rollout_percentage}%
                    </span>
                </div>
            )}

            {/* Targeting */}
            <div>
                <button
                    type="button"
                    onClick={() => setTargeting((t) => !t)}
                    className="text-xs font-medium text-muted-foreground hover:text-foreground"
                >
                    {targeting ? 'Hide' : 'Target'} specific workspaces
                    {(draft.enabled_tenants.length > 0 ||
                        draft.disabled_tenants.length > 0) &&
                        ` (${draft.enabled_tenants.length} on · ${draft.disabled_tenants.length} off)`}
                </button>
                {targeting && (
                    <div className="mt-3 overflow-hidden rounded-lg border border-border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-xs text-muted-foreground">
                                <tr>
                                    <th className="px-3 py-2 font-medium">
                                        Workspace
                                    </th>
                                    <th className="px-3 py-2 text-center font-medium">
                                        Force on
                                    </th>
                                    <th className="px-3 py-2 text-center font-medium">
                                        Force off
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {tenants.map((t) => (
                                    <tr key={t.id}>
                                        <td className="px-3 py-2">{t.name}</td>
                                        <td className="px-3 py-2 text-center">
                                            <input
                                                type="checkbox"
                                                checked={draft.enabled_tenants.includes(
                                                    t.id,
                                                )}
                                                onChange={() =>
                                                    toggleTenant(
                                                        'enabled_tenants',
                                                        t.id,
                                                    )
                                                }
                                            />
                                        </td>
                                        <td className="px-3 py-2 text-center">
                                            <input
                                                type="checkbox"
                                                checked={draft.disabled_tenants.includes(
                                                    t.id,
                                                )}
                                                onChange={() =>
                                                    toggleTenant(
                                                        'disabled_tenants',
                                                        t.id,
                                                    )
                                                }
                                            />
                                        </td>
                                    </tr>
                                ))}
                                {tenants.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={3}
                                            className="px-3 py-4 text-center text-muted-foreground"
                                        >
                                            No workspaces yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            {dirty && (
                <div>
                    <Button size="sm" onClick={() => save()}>
                        Save changes
                    </Button>
                </div>
            )}
        </div>
    );
}

export default function AdminFeatures({
    features,
    tenants,
    flags,
    plans,
    usage,
}: Props) {
    const addForm = useForm({
        name: '',
        description: '',
        status: 'off' as FlagStatus,
        rollout_percentage: '50',
    });

    const submitAdd = (e: React.FormEvent) => {
        e.preventDefault();
        addForm.post(store().url, {
            preserveScroll: true,
            onSuccess: () => addForm.reset(),
        });
    };

    return (
        <>
            <Head title="Feature flags" />

            <div className="flex flex-col gap-8">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Feature flags
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Roll features out gradually, target specific workspaces,
                        or kill a feature instantly — no deploy required.
                    </p>
                </div>

                {/* Engine: flag cards */}
                <div className="grid gap-4 lg:grid-cols-2">
                    {features.map((f) => (
                        <FlagCard key={f.id} feature={f} tenants={tenants} />
                    ))}
                    {features.length === 0 && (
                        <p className="rounded-2xl border border-dashed border-border py-10 text-center text-sm text-muted-foreground lg:col-span-2">
                            No feature flags yet. Create your first below.
                        </p>
                    )}
                </div>

                {/* Create flag */}
                <form
                    onSubmit={submitAdd}
                    className="flex flex-col gap-4 rounded-2xl border border-dashed border-border p-5"
                >
                    <div className="flex items-center gap-2 text-sm font-medium">
                        <Plus className="size-4" />
                        New feature flag
                    </div>
                    <div className="grid gap-4 sm:grid-cols-4">
                        <div className="grid gap-1.5 sm:col-span-2">
                            <Label htmlFor="name">Name</Label>
                            <Input
                                id="name"
                                placeholder="New donation form"
                                value={addForm.data.name}
                                onChange={(e) =>
                                    addForm.setData('name', e.target.value)
                                }
                            />
                            <InputError message={addForm.errors.name} />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="status">Initial status</Label>
                            <select
                                id="status"
                                className="h-9 rounded-md border border-input bg-transparent px-2 text-sm"
                                value={addForm.data.status}
                                onChange={(e) =>
                                    addForm.setData(
                                        'status',
                                        e.target.value as FlagStatus,
                                    )
                                }
                            >
                                <option value="off">Off</option>
                                <option value="partial">Partial</option>
                                <option value="on">On</option>
                            </select>
                        </div>
                        {addForm.data.status === 'partial' && (
                            <div className="grid gap-1.5">
                                <Label htmlFor="rollout">Rollout %</Label>
                                <Input
                                    id="rollout"
                                    type="number"
                                    min={0}
                                    max={100}
                                    value={addForm.data.rollout_percentage}
                                    onChange={(e) =>
                                        addForm.setData(
                                            'rollout_percentage',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                        )}
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="description">Description</Label>
                        <Input
                            id="description"
                            placeholder="What this flag controls"
                            value={addForm.data.description}
                            onChange={(e) =>
                                addForm.setData('description', e.target.value)
                            }
                        />
                    </div>
                    <div>
                        <Button type="submit" disabled={addForm.processing}>
                            <Flag className="size-4" />
                            Create flag
                        </Button>
                    </div>
                </form>

                {/* Plan entitlements reference */}
                <div>
                    <h2 className="mb-3 text-sm font-medium">
                        Plan entitlements (reference)
                    </h2>
                    <div className="overflow-hidden rounded-2xl border border-border bg-card">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Feature
                                    </th>
                                    {plans.map((p) => (
                                        <th
                                            key={p.id}
                                            className="px-4 py-3 text-center font-medium"
                                        >
                                            {p.name}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {flags.map((f) => (
                                    <tr
                                        key={f.key}
                                        className="hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            {f.label}
                                        </td>
                                        {plans.map((p) => (
                                            <td
                                                key={p.id}
                                                className="px-4 py-3 text-center"
                                            >
                                                {f.plans[p.id] ? (
                                                    <Check className="mx-auto size-4 text-emerald-600 dark:text-emerald-400" />
                                                ) : (
                                                    <Minus className="mx-auto size-4 text-muted-foreground/40" />
                                                )}
                                            </td>
                                        ))}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>

                {/* Usage metering */}
                <div>
                    <h2 className="mb-3 text-sm font-medium">
                        Workspace usage vs limits
                    </h2>
                    {usage.length === 0 ? (
                        <p className="rounded-2xl border border-dashed border-border py-10 text-center text-sm text-muted-foreground">
                            No workspaces yet.
                        </p>
                    ) : (
                        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            {usage.map((u) => (
                                <div
                                    key={u.tenant}
                                    className="flex flex-col gap-3 rounded-2xl border border-border bg-card p-5 shadow-sm"
                                >
                                    <div className="flex items-center justify-between">
                                        <span className="font-medium">
                                            {u.tenant}
                                        </span>
                                        <span className="rounded-full bg-muted px-2 py-0.5 text-xs text-muted-foreground capitalize">
                                            {u.plan ?? 'trial'}
                                        </span>
                                    </div>
                                    {u.rows.map((r) => (
                                        <div key={r.label}>
                                            <div className="mb-0.5 text-xs font-medium">
                                                {r.label}
                                            </div>
                                            <UsageBar
                                                used={r.used}
                                                limit={r.limit}
                                            />
                                        </div>
                                    ))}
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}
