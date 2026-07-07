import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    CheckCircle2,
    Clock,
    Copy,
    ExternalLink,
    Globe,
    ShieldCheck,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import {
    destroy as domainDestroy,
    store as domainStore,
    verify as domainVerify,
} from '@/routes/tenant/domain';

type DnsRecord = {
    type: string;
    host: string;
    value: string;
    note: string;
};

type DomainState = {
    value: string | null;
    status: 'none' | 'pending' | 'active';
    verified_at: string | null;
    url: string | null;
    records: DnsRecord[];
};

type Props = {
    canManage: boolean;
    subdomainUrl: string | null;
    domain: DomainState;
};

export default function Domain({ canManage, subdomainUrl, domain }: Props) {
    const { flash } = usePage<{
        flash: { status: string | null; error: string | null };
    }>().props;

    return (
        <>
            <Head title="Connect your domain" />

            <div className="mx-auto flex max-w-3xl flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Connect your domain
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Serve your workspace from your own domain instead of the
                        default address.
                    </p>
                </div>

                {flash.status && (
                    <Banner tone="success">{flash.status}</Banner>
                )}
                {flash.error && <Banner tone="error">{flash.error}</Banner>}

                {/* Default address */}
                <section className="flex flex-col gap-2 rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <span className="text-sm font-medium">Default address</span>
                    <div className="flex items-center gap-2 text-sm text-muted-foreground">
                        <Globe className="size-4" />
                        {subdomainUrl ? (
                            <a
                                href={subdomainUrl}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center gap-1 hover:text-foreground"
                            >
                                {subdomainUrl.replace(/^https?:\/\//, '')}
                                <ExternalLink className="size-3.5" />
                            </a>
                        ) : (
                            '—'
                        )}
                    </div>
                    <p className="text-xs text-muted-foreground">
                        Always available — even after you connect a custom
                        domain.
                    </p>
                </section>

                {domain.status === 'none' ? (
                    <ConnectForm canManage={canManage} />
                ) : (
                    <ConnectedPanel canManage={canManage} domain={domain} />
                )}
            </div>
        </>
    );
}

function Banner({
    tone,
    children,
}: {
    tone: 'success' | 'error';
    children: React.ReactNode;
}) {
    return (
        <div
            className={cn(
                'rounded-xl border px-4 py-3 text-sm',
                tone === 'success'
                    ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
                    : 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300',
            )}
        >
            {children}
        </div>
    );
}

function ConnectForm({ canManage }: { canManage: boolean }) {
    const form = useForm({ domain: '' });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(domainStore().url, { preserveScroll: true });
    };

    return (
        <section className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
            <div>
                <h2 className="text-sm font-medium">Add a custom domain</h2>
                <p className="mt-1 text-xs text-muted-foreground">
                    Enter the domain (or subdomain) you want to use, e.g.{' '}
                    <code className="rounded bg-muted px-1">
                        donate.your-org.org
                    </code>
                    .
                </p>
            </div>
            <form onSubmit={submit} className="flex flex-col gap-3">
                <div className="grid gap-2">
                    <Label htmlFor="domain">Domain</Label>
                    <Input
                        id="domain"
                        value={form.data.domain}
                        disabled={!canManage}
                        placeholder="donate.your-org.org"
                        autoCapitalize="none"
                        autoCorrect="off"
                        spellCheck={false}
                        onChange={(e) => form.setData('domain', e.target.value)}
                    />
                    <InputError message={form.errors.domain} />
                </div>
                {canManage && (
                    <div>
                        <Button type="submit" disabled={form.processing}>
                            Add domain
                        </Button>
                    </div>
                )}
            </form>
        </section>
    );
}

function ConnectedPanel({
    canManage,
    domain,
}: {
    canManage: boolean;
    domain: DomainState;
}) {
    const isActive = domain.status === 'active';

    const verify = () => {
        router.post(domainVerify().url, {}, { preserveScroll: true });
    };

    const disconnect = () => {
        if (
            confirm(
                'Disconnect this domain? Your workspace will still be reachable at its default address.',
            )
        ) {
            router.delete(domainDestroy().url, { preserveScroll: true });
        }
    };

    return (
        <section className="flex flex-col gap-5 rounded-2xl border border-border bg-card p-6 shadow-sm">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-3">
                    <span
                        className={cn(
                            'flex size-10 items-center justify-center rounded-xl',
                            isActive
                                ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400'
                                : 'bg-amber-100 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400',
                        )}
                    >
                        {isActive ? (
                            <CheckCircle2 className="size-5" />
                        ) : (
                            <Clock className="size-5" />
                        )}
                    </span>
                    <div>
                        <p className="font-medium">{domain.value}</p>
                        <StatusPill status={domain.status} />
                    </div>
                </div>
                {isActive && domain.url && (
                    <a
                        href={domain.url}
                        target="_blank"
                        rel="noreferrer"
                        className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                    >
                        Visit site
                        <ExternalLink className="size-3.5" />
                    </a>
                )}
            </div>

            {!isActive && (
                <>
                    <div className="rounded-xl border border-border bg-muted/30 p-4">
                        <p className="text-sm font-medium">
                            Add these DNS records
                        </p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Log in to your domain provider and add the records
                            below. Then verify — DNS changes can take up to an
                            hour to propagate.
                        </p>
                        <div className="mt-4 flex flex-col gap-3">
                            {domain.records.map((record) => (
                                <RecordRow
                                    key={record.type + record.host}
                                    record={record}
                                />
                            ))}
                        </div>
                    </div>

                    {canManage && (
                        <div className="flex items-center gap-3">
                            <Button onClick={verify}>
                                <ShieldCheck className="size-4" />
                                Verify connection
                            </Button>
                        </div>
                    )}
                </>
            )}

            {isActive && (
                <div className="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                    <ShieldCheck className="size-4 shrink-0" />
                    SSL is active and traffic is served securely over HTTPS.
                </div>
            )}

            {canManage && (
                <div className="border-t border-border pt-4">
                    <button
                        type="button"
                        onClick={disconnect}
                        className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-destructive"
                    >
                        <Trash2 className="size-4" />
                        Disconnect domain
                    </button>
                </div>
            )}
        </section>
    );
}

function StatusPill({ status }: { status: DomainState['status'] }) {
    const map = {
        active: {
            label: 'Connected',
            cls: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400',
        },
        pending: {
            label: 'Pending verification',
            cls: 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-400',
        },
        none: { label: '', cls: '' },
    } as const;
    const s = map[status];

    return (
        <span
            className={cn(
                'mt-0.5 inline-block rounded-full px-2 py-0.5 text-xs font-medium',
                s.cls,
            )}
        >
            {s.label}
        </span>
    );
}

function RecordRow({ record }: { record: DnsRecord }) {
    const [copied, setCopied] = useState(false);

    const copy = () => {
        navigator.clipboard.writeText(record.value).then(() => {
            setCopied(true);
            setTimeout(() => setCopied(false), 1500);
        });
    };

    return (
        <div className="rounded-lg border border-border bg-background p-3">
            <div className="flex items-center gap-2">
                <span className="rounded bg-muted px-1.5 py-0.5 text-xs font-semibold">
                    {record.type}
                </span>
                <span className="text-xs text-muted-foreground">
                    {record.note}
                </span>
            </div>
            <dl className="mt-2 grid gap-2 sm:grid-cols-[auto_1fr_auto] sm:items-center">
                <dt className="text-xs text-muted-foreground">Host</dt>
                <dd className="truncate font-mono text-xs sm:col-start-2">
                    {record.host}
                </dd>
                <dd className="hidden sm:block" />
                <dt className="text-xs text-muted-foreground">Value</dt>
                <dd className="truncate font-mono text-xs sm:col-start-2">
                    {record.value}
                </dd>
                <button
                    type="button"
                    onClick={copy}
                    className="inline-flex items-center gap-1 justify-self-start rounded-md border border-input px-2 py-1 text-xs text-muted-foreground hover:text-foreground sm:col-start-3 sm:row-start-2"
                >
                    <Copy className="size-3" />
                    {copied ? 'Copied' : 'Copy'}
                </button>
            </dl>
        </div>
    );
}
