import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    Check,
    Copy,
    KeyRound,
    Plus,
    Trash2,
    TriangleAlert,
} from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { destroy, store } from '@/routes/tenant/api-keys';

type ApiKey = {
    id: number;
    name: string;
    prefix: string;
    scopes: string[];
    is_active: boolean;
    last_used_at: string | null;
    created_at: string | null;
};

type Props = {
    keys: ApiKey[];
    availableScopes: string[];
    apiBaseUrl: string;
};

const controlClass =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-ring';

export default function ApiKeys({ keys, availableScopes, apiBaseUrl }: Props) {
    const { flash } = usePage<{
        flash: { new_api_key: string | null; status: string | null };
    }>().props;
    const [copied, setCopied] = useState(false);

    const form = useForm<{ name: string; scopes: string[] }>({
        name: '',
        scopes: ['campaigns:read'],
    });
    const { data, setData, errors, processing } = form;

    const toggleScope = (scope: string) => {
        setData(
            'scopes',
            data.scopes.includes(scope)
                ? data.scopes.filter((s) => s !== scope)
                : [...data.scopes, scope],
        );
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(store().url, {
            preserveScroll: true,
            onSuccess: () => form.reset('name'),
        });
    };

    const copyToken = () => {
        if (!flash.new_api_key) {
            return;
        }

        navigator.clipboard?.writeText(flash.new_api_key).then(() => {
            setCopied(true);
            setTimeout(() => setCopied(false), 1800);
        });
    };

    const revoke = (key: ApiKey) => {
        if (confirm(`Revoke "${key.name}"? Apps using it will stop working.`)) {
            router.delete(destroy(key.id).url, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="API keys" />

            <div className="mx-auto flex max-w-3xl flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        API keys
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Grant secure, scoped access to your workspace data over
                        the REST API.
                    </p>
                </div>

                {/* Reveal-once token */}
                {flash.new_api_key && (
                    <div className="flex flex-col gap-3 rounded-2xl border border-amber-300 bg-amber-50 p-5 dark:border-amber-800 dark:bg-amber-950/40">
                        <div className="flex items-center gap-2 text-sm font-semibold text-amber-900 dark:text-amber-200">
                            <TriangleAlert className="size-4" />
                            Copy your API key now — you won’t see it again.
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <code className="flex-1 rounded-md border border-amber-300 bg-background px-3 py-2 font-mono text-xs break-all dark:border-amber-800">
                                {flash.new_api_key}
                            </code>
                            <button
                                type="button"
                                onClick={copyToken}
                                className="inline-flex h-10 items-center gap-1.5 rounded-md bg-amber-600 px-4 text-sm font-medium text-white hover:bg-amber-700"
                            >
                                {copied ? (
                                    <Check className="size-4" />
                                ) : (
                                    <Copy className="size-4" />
                                )}
                                {copied ? 'Copied' : 'Copy'}
                            </button>
                        </div>
                    </div>
                )}

                {/* Create */}
                <form
                    onSubmit={submit}
                    className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm"
                >
                    <h2 className="text-sm font-medium">Create a key</h2>
                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">Name</label>
                        <input
                            className={controlClass}
                            placeholder="e.g. Zapier integration"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                        />
                        <InputError message={errors.name} />
                    </div>
                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">Scopes</label>
                        <div className="grid gap-2 sm:grid-cols-2">
                            {availableScopes.map((scope) => (
                                <label
                                    key={scope}
                                    className="flex cursor-pointer items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        checked={data.scopes.includes(scope)}
                                        onChange={() => toggleScope(scope)}
                                        className="size-4 accent-primary"
                                    />
                                    <code className="text-xs">{scope}</code>
                                </label>
                            ))}
                        </div>
                        <InputError message={errors.scopes} />
                    </div>
                    <div>
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex h-10 items-center gap-2 rounded-full bg-primary px-6 text-sm font-semibold text-primary-foreground hover:opacity-90 disabled:opacity-60"
                        >
                            <Plus className="size-4" />
                            Generate key
                        </button>
                    </div>
                </form>

                {/* Existing keys */}
                <div className="rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <h2 className="mb-3 text-sm font-medium">Your keys</h2>
                    {keys.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 py-8 text-center text-muted-foreground">
                            <KeyRound className="size-6" />
                            <p className="text-sm">No API keys yet.</p>
                        </div>
                    ) : (
                        <ul className="divide-y divide-border">
                            {keys.map((key) => (
                                <li
                                    key={key.id}
                                    className="flex items-center justify-between gap-4 py-3"
                                >
                                    <div className="min-w-0">
                                        <div className="flex items-center gap-2">
                                            <span className="font-medium">
                                                {key.name}
                                            </span>
                                            <code className="rounded bg-muted px-1.5 py-0.5 font-mono text-xs text-muted-foreground">
                                                {key.prefix}…
                                            </code>
                                        </div>
                                        <div className="mt-1 flex flex-wrap gap-1">
                                            {key.scopes.map((s) => (
                                                <span
                                                    key={s}
                                                    className="rounded-full bg-muted px-2 py-0.5 text-[11px] text-muted-foreground"
                                                >
                                                    {s}
                                                </span>
                                            ))}
                                        </div>
                                        <div className="mt-1 text-xs text-muted-foreground">
                                            {key.last_used_at
                                                ? `Last used ${key.last_used_at}`
                                                : 'Never used'}
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => revoke(key)}
                                        className="inline-flex size-9 shrink-0 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-red-600"
                                        aria-label="Revoke key"
                                    >
                                        <Trash2 className="size-4" />
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                {/* Endpoint reference */}
                <div className="rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <h2 className="mb-2 text-sm font-medium">Using the API</h2>
                    <p className="mb-3 text-sm text-muted-foreground">
                        Send your key as a bearer token. Base URL:
                    </p>
                    <pre className="overflow-x-auto rounded-lg bg-foreground/95 p-4 text-xs leading-relaxed text-background">
                        <code>{`curl ${apiBaseUrl}/campaigns \\
  -H "Authorization: Bearer sk_your_key_here"`}</code>
                    </pre>
                    <ul className="mt-4 grid gap-1.5 text-xs text-muted-foreground sm:grid-cols-2">
                        <li>
                            <code>GET /campaigns</code> · list campaigns
                        </li>
                        <li>
                            <code>GET /campaigns/{'{slug}'}</code> · one
                            campaign
                        </li>
                        <li>
                            <code>GET /donors</code> · list donors
                        </li>
                        <li>
                            <code>POST /donors</code> · create a donor
                        </li>
                        <li>
                            <code>GET /donations</code> · list donations
                        </li>
                        <li>
                            <code>POST /donations</code> · record a donation
                        </li>
                    </ul>
                </div>
            </div>
        </>
    );
}
