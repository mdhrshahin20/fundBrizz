import { Head, router } from '@inertiajs/react';
import { Lock, ScrollText } from 'lucide-react';
import { Pagination  } from '@/components/pagination';
import type {Paginated} from '@/components/pagination';
import { index as auditIndex } from '@/routes/tenant/audit';

type Log = {
    id: number;
    actor: string | null;
    action: string;
    module: string;
    subject: string | null;
    changes: { old?: unknown; new?: unknown } | null;
    ip: string | null;
    at: string;
    at_exact: string;
};

type Props = {
    planAllows: boolean;
    logs: Paginated<Log>;
    modules: string[];
    activeModule: string;
};

/** Turn "member.role_changed" into "Member role changed". */
function humanize(action: string): string {
    const words = action.replace(/[._]/g, ' ');

    return words.charAt(0).toUpperCase() + words.slice(1);
}

export default function TenantAudit({
    planAllows,
    logs,
    modules,
    activeModule,
}: Props) {
    const filter = (module: string) => {
        router.get(auditIndex().url, module ? { module } : {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Audit log" />

            <div className="mx-auto flex max-w-5xl flex-col gap-6">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <ScrollText className="size-5 text-primary" />
                        Audit log
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Every change made in your workspace — who did what, and
                        when.
                    </p>
                </div>

                {!planAllows ? (
                    <div className="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-border py-16 text-center">
                        <Lock className="size-6 text-muted-foreground" />
                        <p className="max-w-sm text-sm text-muted-foreground">
                            The workspace audit log is available on higher plans.
                            Activity is being recorded now — upgrade to review the
                            full history.
                        </p>
                    </div>
                ) : (
                    <>
                        <div className="flex flex-wrap gap-2">
                            <FilterChip
                                label="All"
                                active={activeModule === ''}
                                onClick={() => filter('')}
                            />
                            {modules.map((m) => (
                                <FilterChip
                                    key={m}
                                    label={m}
                                    active={activeModule === m}
                                    onClick={() => filter(m)}
                                />
                            ))}
                        </div>

                        {logs.total === 0 ? (
                            <div className="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-border py-16 text-center">
                                <ScrollText className="size-6 text-muted-foreground" />
                                <p className="text-sm text-muted-foreground">
                                    No activity yet. Member, role, and settings
                                    changes will appear here.
                                </p>
                            </div>
                        ) : (
                            <div className="overflow-hidden rounded-2xl border border-border">
                                <table className="w-full text-sm">
                                    <thead className="bg-muted/50 text-left text-muted-foreground">
                                        <tr>
                                            <th className="px-4 py-3 font-medium">
                                                Action
                                            </th>
                                            <th className="px-4 py-3 font-medium">
                                                Member
                                            </th>
                                            <th className="px-4 py-3 font-medium">
                                                Subject
                                            </th>
                                            <th className="px-4 py-3 text-right font-medium">
                                                When
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-border">
                                        {logs.data.map((log) => (
                                            <tr
                                                key={log.id}
                                                className="hover:bg-muted/30"
                                            >
                                                <td className="px-4 py-3">
                                                    <span className="font-medium">
                                                        {humanize(log.action)}
                                                    </span>
                                                    <span className="ml-2 rounded-full bg-muted px-1.5 py-0.5 text-[10px] text-muted-foreground capitalize">
                                                        {log.module}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3 text-muted-foreground">
                                                    {log.actor ?? 'System'}
                                                </td>
                                                <td className="px-4 py-3 text-muted-foreground">
                                                    {log.subject ?? '—'}
                                                </td>
                                                <td
                                                    className="px-4 py-3 text-right text-muted-foreground"
                                                    title={log.at_exact}
                                                >
                                                    {log.at}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        {logs.total > 0 && <Pagination page={logs} />}
                    </>
                )}
            </div>
        </>
    );
}

function FilterChip({
    label,
    active,
    onClick,
}: {
    label: string;
    active: boolean;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            className={`rounded-full px-3 py-1 text-xs font-medium capitalize transition ${
                active
                    ? 'bg-foreground text-background'
                    : 'bg-muted text-muted-foreground hover:text-foreground'
            }`}
        >
            {label}
        </button>
    );
}
