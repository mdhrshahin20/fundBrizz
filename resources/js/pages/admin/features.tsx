import { Head } from '@inertiajs/react';
import { Check, Minus } from 'lucide-react';

type FlagRow = {
    key: string;
    label: string;
    plans: Record<string, boolean>;
};

type Usage = {
    tenant: string;
    plan: string | null;
    rows: Array<{ label: string; used: number; limit: number | null }>;
};

type Props = {
    flags: FlagRow[];
    plans: Array<{ id: string; name: string }>;
    usage: Usage[];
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
                <span className={over ? 'text-red-600 dark:text-red-400' : 'text-muted-foreground'}>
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

export default function AdminFeatures({ flags, plans, usage }: Props) {
    return (
        <>
            <Head title="Feature flags & usage" />

            <div className="flex flex-col gap-8">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Feature flags & usage
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Which plan unlocks which feature, and how each workspace
                        is tracking against its limits.
                    </p>
                </div>

                {/* Feature matrix */}
                <div className="overflow-hidden rounded-2xl border border-border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 font-medium">Feature</th>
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
                                <tr key={f.key} className="hover:bg-muted/30">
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
                                        <span className="rounded-full bg-muted px-2 py-0.5 text-xs capitalize text-muted-foreground">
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
