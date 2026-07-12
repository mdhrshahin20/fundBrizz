import { Head, Link, router } from '@inertiajs/react';
import { Clock, HandHelping, UserCheck, Users } from 'lucide-react';
import { index, show } from '@/routes/tenant/volunteers';

type VolunteerRow = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    skills: string[];
    status: string;
    total_hours: number;
    created_at: string | null;
};

type Props = {
    volunteers: VolunteerRow[];
    filters: { status: string; skill: string };
    allSkills: string[];
    stats: { total: number; active: number; pending: number; hours: number };
};

const statusStyles: Record<string, string> = {
    active: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
    pending: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
    inactive: 'bg-muted text-muted-foreground',
};

export default function VolunteersIndex({
    volunteers,
    filters,
    allSkills,
    stats,
}: Props) {
    const applyFilter = (patch: Partial<Props['filters']>) => {
        router.get(
            index().url,
            { ...filters, ...patch },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Volunteers" />

            <div className="mx-auto flex max-w-5xl flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Volunteers
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Your roster of helpers — review signups, log hours, and
                        say thanks.
                    </p>
                </div>

                <div className="grid gap-4 sm:grid-cols-4">
                    <StatCard
                        icon={<Users className="size-4.5" />}
                        value={String(stats.total)}
                        label="Total"
                    />
                    <StatCard
                        icon={<UserCheck className="size-4.5" />}
                        value={String(stats.active)}
                        label="Active"
                    />
                    <StatCard
                        icon={<HandHelping className="size-4.5" />}
                        value={String(stats.pending)}
                        label="Pending"
                    />
                    <StatCard
                        icon={<Clock className="size-4.5" />}
                        value={String(stats.hours)}
                        label="Hours logged"
                    />
                </div>

                {/* Filters */}
                <div className="flex flex-wrap gap-2">
                    <select
                        value={filters.status}
                        onChange={(e) =>
                            applyFilter({ status: e.target.value })
                        }
                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    {allSkills.length > 0 && (
                        <select
                            value={filters.skill}
                            onChange={(e) =>
                                applyFilter({ skill: e.target.value })
                            }
                            className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">All skills</option>
                            {allSkills.map((skill) => (
                                <option key={skill} value={skill}>
                                    {skill}
                                </option>
                            ))}
                        </select>
                    )}
                </div>

                {volunteers.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-border py-16 text-center text-muted-foreground">
                        No volunteers yet — share your signup page to start
                        building a roster.
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs tracking-wide text-muted-foreground uppercase">
                                        <th className="px-4 py-3 font-medium">
                                            Volunteer
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Skills
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Hours
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Status
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {volunteers.map((v) => (
                                        <tr
                                            key={v.id}
                                            className="hover:bg-muted/40"
                                        >
                                            <td className="px-4 py-3">
                                                <Link
                                                    href={show(v.id)}
                                                    className="font-medium hover:underline"
                                                >
                                                    {v.name}
                                                </Link>
                                                <div className="truncate text-xs text-muted-foreground">
                                                    {v.email}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex flex-wrap gap-1">
                                                    {v.skills
                                                        .slice(0, 3)
                                                        .map((s) => (
                                                            <span
                                                                key={s}
                                                                className="rounded-full bg-muted px-2 py-0.5 text-[11px] text-muted-foreground"
                                                            >
                                                                {s}
                                                            </span>
                                                        ))}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {v.total_hours}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={`inline-block rounded-full px-2 py-0.5 text-xs font-medium capitalize ${statusStyles[v.status] ?? 'bg-muted'}`}
                                                >
                                                    {v.status}
                                                </span>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

function StatCard({
    icon,
    value,
    label,
}: {
    icon: React.ReactNode;
    value: string;
    label: string;
}) {
    return (
        <div className="flex items-center gap-3 rounded-2xl border border-border bg-card p-5 shadow-sm">
            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                {icon}
            </span>
            <div>
                <div className="text-xl font-bold tracking-tight tabular-nums">
                    {value}
                </div>
                <div className="text-xs text-muted-foreground">{label}</div>
            </div>
        </div>
    );
}
