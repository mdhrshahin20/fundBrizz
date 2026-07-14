import { Head, useForm, usePage } from '@inertiajs/react';
import { Check, Copy, KeyRound, Lock } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { update } from '@/routes/tenant/sso';

type Props = {
    canManage: boolean;
    planAllows: boolean;
    loginUrl: string;
    callbackUrl: string;
    settings: {
        enabled: boolean;
        issuer: string | null;
        client_id: string | null;
        allowed_domain: string | null;
        default_role: string;
        has_secret: boolean;
    };
};

const controlClass =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-ring disabled:opacity-60';

export default function Sso({
    canManage,
    planAllows,
    loginUrl,
    callbackUrl,
    settings,
}: Props) {
    const { flash } = usePage<{ flash: { status: string | null } }>().props;

    const form = useForm({
        enabled: settings.enabled,
        issuer: settings.issuer ?? '',
        client_id: settings.client_id ?? '',
        client_secret: '',
        clear_secret: false,
        allowed_domain: settings.allowed_domain ?? '',
        default_role: settings.default_role,
    });
    const { data, setData, errors, processing } = form;

    const locked = !canManage || !planAllows;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.put(update().url, {
            preserveScroll: true,
            onSuccess: () => setData('client_secret', ''),
        });
    };

    return (
        <>
            <Head title="Single sign-on" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <KeyRound className="size-5 text-primary" />
                        Single sign-on (OIDC)
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Let your team sign in with your identity provider —
                        Google Workspace, Okta, Azure AD, Auth0, and more.
                    </p>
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
                            SSO is available on higher plans. Upgrade to connect
                            your identity provider and provision members
                            automatically.
                        </p>
                    </div>
                )}

                {/* IdP setup URLs */}
                <div className="flex flex-col gap-3 rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <h2 className="text-sm font-semibold">
                        Register these URLs with your provider
                    </h2>
                    <CopyRow
                        label="Redirect / callback URL"
                        value={callbackUrl}
                    />
                    <CopyRow
                        label="Sign-in URL (share with your team)"
                        value={loginUrl}
                    />
                </div>

                <form
                    onSubmit={submit}
                    className="flex flex-col gap-6 rounded-2xl border border-border bg-card p-6 shadow-sm"
                >
                    <label className="flex items-start justify-between gap-4">
                        <span>
                            <span className="block text-sm font-medium">
                                Enable single sign-on
                            </span>
                            <span className="mt-0.5 block text-xs text-muted-foreground">
                                When on, your sign-in URL redirects to your
                                provider.
                            </span>
                        </span>
                        <input
                            type="checkbox"
                            className="mt-1 size-4 shrink-0 accent-primary"
                            checked={data.enabled}
                            disabled={locked}
                            onChange={(e) =>
                                setData('enabled', e.target.checked)
                            }
                        />
                    </label>

                    <div className="grid gap-1.5">
                        <Label htmlFor="issuer">Issuer URL</Label>
                        <Input
                            id="issuer"
                            placeholder="https://accounts.google.com"
                            value={data.issuer}
                            disabled={locked}
                            onChange={(e) => setData('issuer', e.target.value)}
                        />
                        <p className="text-xs text-muted-foreground">
                            We read {'{issuer}'}
                            /.well-known/openid-configuration to discover the
                            endpoints.
                        </p>
                        <InputError message={errors.issuer} />
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="client_id">Client ID</Label>
                        <Input
                            id="client_id"
                            value={data.client_id}
                            disabled={locked}
                            onChange={(e) =>
                                setData('client_id', e.target.value)
                            }
                        />
                        <InputError message={errors.client_id} />
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="client_secret">
                            Client secret{' '}
                            {settings.has_secret && (
                                <span className="text-xs font-normal text-emerald-600 dark:text-emerald-400">
                                    (saved — leave blank to keep)
                                </span>
                            )}
                        </Label>
                        <Input
                            id="client_secret"
                            type="password"
                            placeholder={
                                settings.has_secret ? '••••••••••••' : ''
                            }
                            value={data.client_secret}
                            disabled={locked}
                            onChange={(e) =>
                                setData('client_secret', e.target.value)
                            }
                        />
                        {settings.has_secret && (
                            <label className="mt-1 flex items-center gap-2 text-xs text-muted-foreground">
                                <input
                                    type="checkbox"
                                    className="size-3.5 accent-primary"
                                    checked={data.clear_secret}
                                    disabled={locked}
                                    onChange={(e) =>
                                        setData(
                                            'clear_secret',
                                            e.target.checked,
                                        )
                                    }
                                />
                                Remove the saved secret
                            </label>
                        )}
                        <InputError message={errors.client_secret} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <Label htmlFor="allowed_domain">
                                Allowed email domain{' '}
                                <span className="text-muted-foreground">
                                    (optional)
                                </span>
                            </Label>
                            <Input
                                id="allowed_domain"
                                placeholder="yourorg.org"
                                value={data.allowed_domain}
                                disabled={locked}
                                onChange={(e) =>
                                    setData('allowed_domain', e.target.value)
                                }
                            />
                            <InputError message={errors.allowed_domain} />
                        </div>

                        <div className="grid gap-1.5">
                            <Label htmlFor="default_role">
                                Role for new members
                            </Label>
                            <select
                                id="default_role"
                                className={controlClass}
                                value={data.default_role}
                                disabled={locked}
                                onChange={(e) =>
                                    setData('default_role', e.target.value)
                                }
                            >
                                <option value="Member">Member</option>
                                <option value="Admin">Admin</option>
                            </select>
                            <InputError message={errors.default_role} />
                        </div>
                    </div>

                    {canManage && (
                        <div>
                            <Button type="submit" disabled={processing}>
                                {processing ? 'Saving…' : 'Save changes'}
                            </Button>
                        </div>
                    )}
                </form>
            </div>
        </>
    );
}

function CopyRow({ label, value }: { label: string; value: string }) {
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(value);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 1500);
        } catch {
            setCopied(false);
        }
    };

    return (
        <div>
            <p className="mb-1 text-xs font-medium text-muted-foreground">
                {label}
            </p>
            <div className="flex items-center gap-2">
                <code className="flex-1 truncate rounded-md border border-border bg-muted/50 px-3 py-2 text-xs">
                    {value}
                </code>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={copy}
                >
                    {copied ? (
                        <Check className="size-4" />
                    ) : (
                        <Copy className="size-4" />
                    )}
                </Button>
            </div>
        </div>
    );
}
