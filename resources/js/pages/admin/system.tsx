import { Head } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, XCircle } from 'lucide-react';

type Check = { name: string; status: string; note: string };

type Props = {
    checks: Check[];
    runtime: {
        php: string;
        laravel: string;
        environment: string;
        debug: boolean;
    };
};

const statusMeta: Record<
    string,
    { icon: typeof CheckCircle2; tone: string; label: string }
> = {
    ok: {
        icon: CheckCircle2,
        tone: 'text-emerald-600 dark:text-emerald-400',
        label: 'Operational',
    },
    warn: {
        icon: AlertTriangle,
        tone: 'text-amber-600 dark:text-amber-400',
        label: 'Attention',
    },
    down: {
        icon: XCircle,
        tone: 'text-red-600 dark:text-red-400',
        label: 'Down',
    },
};

export default function AdminSystem({ checks, runtime }: Props) {
    const allOk = checks.every((c) => c.status === 'ok');

    return (
        <>
            <Head title="System health" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        System health
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Live status of the platform’s core dependencies.
                    </p>
                </div>

                <div
                    className={`flex items-center gap-3 rounded-2xl border px-5 py-4 text-sm ${
                        allOk
                            ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
                            : 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-400'
                    }`}
                >
                    {allOk ? (
                        <CheckCircle2 className="size-5" />
                    ) : (
                        <AlertTriangle className="size-5" />
                    )}
                    <span>
                        {allOk
                            ? 'All systems operational.'
                            : 'Some dependencies need attention.'}
                    </span>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {checks.map((c) => {
                        const meta = statusMeta[c.status] ?? statusMeta.down;

                        return (
                            <div
                                key={c.name}
                                className="flex items-center justify-between gap-3 rounded-2xl border border-border bg-card p-5 shadow-sm"
                            >
                                <div>
                                    <div className="font-medium">{c.name}</div>
                                    <div className="text-xs text-muted-foreground">
                                        {c.note}
                                    </div>
                                </div>
                                <meta.icon className={`size-6 ${meta.tone}`} />
                            </div>
                        );
                    })}
                </div>

                <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                    <h2 className="mb-3 text-sm font-medium">Runtime</h2>
                    <dl className="grid gap-x-8 gap-y-2 text-sm sm:grid-cols-2">
                        <div className="flex justify-between">
                            <dt className="text-muted-foreground">PHP</dt>
                            <dd className="font-mono">{runtime.php}</dd>
                        </div>
                        <div className="flex justify-between">
                            <dt className="text-muted-foreground">Laravel</dt>
                            <dd className="font-mono">{runtime.laravel}</dd>
                        </div>
                        <div className="flex justify-between">
                            <dt className="text-muted-foreground">
                                Environment
                            </dt>
                            <dd className="font-mono">{runtime.environment}</dd>
                        </div>
                        <div className="flex justify-between">
                            <dt className="text-muted-foreground">Debug</dt>
                            <dd className="font-mono">
                                {runtime.debug ? 'on' : 'off'}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </>
    );
}
