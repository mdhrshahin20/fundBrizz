import { Head, Link, router } from '@inertiajs/react';
import { ScrollText } from 'lucide-react';
import { Pagination  } from '@/components/pagination';
import type {Paginated} from '@/components/pagination';
import { index as auditIndex } from '@/routes/admin/audit';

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
    logs: Paginated<Log>;
    modules: string[];
    activeModule: string;
};

export default function AdminAudit({ logs, modules, activeModule }: Props) {
    const filter = (module: string) => {
        router.get(auditIndex().url, module ? { module } : {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Audit log" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Audit log
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Every sensitive platform action, in plain language.
                    </p>
                </div>

                <div className="flex flex-wrap gap-2">
                    <button
                        onClick={() => filter('')}
                        className={`rounded-full px-3 py-1 text-xs font-medium transition ${
                            activeModule === ''
                                ? 'bg-foreground text-background'
                                : 'bg-muted text-muted-foreground hover:text-foreground'
                        }`}
                    >
                        All
                    </button>
                    {modules.map((m) => (
                        <button
                            key={m}
                            onClick={() => filter(m)}
                            className={`rounded-full px-3 py-1 text-xs font-medium capitalize transition ${
                                activeModule === m
                                    ? 'bg-foreground text-background'
                                    : 'bg-muted text-muted-foreground hover:text-foreground'
                            }`}
                        >
                            {m}
                        </button>
                    ))}
                </div>

                {logs.total === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-border py-16 text-center">
                        <ScrollText className="size-6 text-muted-foreground" />
                        <p className="text-sm text-muted-foreground">
                            No activity yet. Sensitive actions will appear here.
                        </p>
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-2xl border border-border bg-card">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Action
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Actor
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Subject
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        IP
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
                                                {log.action}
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
                                        <td className="px-4 py-3 text-muted-foreground tabular-nums">
                                            {log.ip ?? '—'}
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
            </div>
        </>
    );
}
