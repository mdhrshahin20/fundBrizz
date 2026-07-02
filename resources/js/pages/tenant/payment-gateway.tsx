import { Head, router, useForm } from '@inertiajs/react';
import { CheckCircle2, ExternalLink, KeyRound, Plug } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    connect,
    disconnect,
    keys as keysRoute,
} from '@/routes/tenant/payment-gateway';

type Props = {
    canManage: boolean;
    connectAvailable: boolean;
    mode: 'connect' | 'keys' | null;
    active: boolean;
    connect: { connected: boolean; ready: boolean };
    keys: { configured: boolean; publishable_key: string | null };
};

function ActiveBadge() {
    return (
        <span className="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-xs font-medium text-emerald-600 dark:text-emerald-400">
            <CheckCircle2 className="size-3.5" />
            Active
        </span>
    );
}

export default function PaymentGateway({
    canManage,
    connectAvailable,
    mode,
    active,
    connect: connectStatus,
    keys: keysStatus,
}: Props) {
    const keysForm = useForm({ publishable_key: '', secret_key: '' });

    const startConnect = () => router.post(connect().url);
    const turnOff = () => {
        if (confirm('Disable your payment gateway? New donations will stop processing.')) {
            router.delete(disconnect().url);
        }
    };
    const submitKeys = (e: React.FormEvent) => {
        e.preventDefault();
        keysForm.put(keysRoute().url, { preserveScroll: true });
    };

    const connectActive = active && mode === 'connect';
    const keysActive = active && mode === 'keys';

    return (
        <>
            <Head title="Payment gateway" />

            <div className="mx-auto flex max-w-3xl flex-col gap-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Payment gateway
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Choose how donations to your campaigns are processed.
                            Funds go directly to your Stripe account.
                        </p>
                    </div>
                    {active && canManage && (
                        <Button variant="ghost" size="sm" onClick={turnOff}>
                            Disable
                        </Button>
                    )}
                </div>

                {active ? (
                    <div className="flex items-center gap-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-5 py-4 text-sm text-emerald-700 dark:text-emerald-400">
                        <CheckCircle2 className="size-5 shrink-0" />
                        <span>
                            Donations are live via{' '}
                            <strong>
                                {mode === 'connect'
                                    ? 'Stripe Connect'
                                    : 'your own Stripe keys'}
                            </strong>
                            .
                        </span>
                    </div>
                ) : (
                    <div className="rounded-2xl border border-amber-500/30 bg-amber-500/10 px-5 py-4 text-sm text-amber-700 dark:text-amber-400">
                        No payment gateway is active yet. Until you set one up,
                        donations are recorded in demo mode without a real charge.
                    </div>
                )}

                {/* Option 1: Stripe Connect */}
                <section className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <div className="flex items-start justify-between gap-3">
                        <div className="flex items-center gap-3">
                            <div className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <Plug className="size-5" />
                            </div>
                            <div>
                                <h2 className="flex items-center gap-2 font-medium">
                                    Connect with Stripe
                                    {connectActive && <ActiveBadge />}
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    Securely connect your Stripe account — no keys
                                    to copy. Recommended.
                                </p>
                            </div>
                        </div>
                    </div>

                    {!connectAvailable ? (
                        <p className="text-sm text-muted-foreground">
                            Stripe Connect isn’t available on this platform. Use
                            your own API keys below instead.
                        </p>
                    ) : canManage ? (
                        <Button
                            onClick={startConnect}
                            variant={connectActive ? 'outline' : 'default'}
                            className="self-start"
                        >
                            <ExternalLink className="size-4" />
                            {connectStatus.connected
                                ? connectStatus.ready
                                    ? 'Manage connection'
                                    : 'Resume onboarding'
                                : 'Connect with Stripe'}
                        </Button>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            Ask an owner or admin to connect the account.
                        </p>
                    )}
                </section>

                {/* Option 2: Own API keys */}
                <section className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <div className="flex items-center gap-3">
                        <div className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                            <KeyRound className="size-5" />
                        </div>
                        <div>
                            <h2 className="flex items-center gap-2 font-medium">
                                Use your own API keys
                                {keysActive && <ActiveBadge />}
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                Paste your Stripe API keys to charge your account
                                directly.
                            </p>
                        </div>
                    </div>

                    {keysStatus.configured && (
                        <p className="text-sm text-muted-foreground">
                            Current publishable key:{' '}
                            <code className="rounded bg-muted px-1.5 py-0.5 font-mono text-xs">
                                {keysStatus.publishable_key}
                            </code>{' '}
                            — your secret key is stored encrypted.
                        </p>
                    )}

                    {canManage ? (
                        <form
                            onSubmit={submitKeys}
                            className="flex flex-col gap-4"
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="publishable_key">
                                    Publishable key
                                </Label>
                                <Input
                                    id="publishable_key"
                                    placeholder="pk_live_…"
                                    value={keysForm.data.publishable_key}
                                    onChange={(e) =>
                                        keysForm.setData(
                                            'publishable_key',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={keysForm.errors.publishable_key}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="secret_key">Secret key</Label>
                                <Input
                                    id="secret_key"
                                    type="password"
                                    placeholder="sk_live_…"
                                    value={keysForm.data.secret_key}
                                    onChange={(e) =>
                                        keysForm.setData(
                                            'secret_key',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={keysForm.errors.secret_key}
                                />
                            </div>
                            <Button
                                type="submit"
                                variant={keysActive ? 'outline' : 'default'}
                                disabled={keysForm.processing}
                                className="self-start"
                            >
                                {keysStatus.configured
                                    ? 'Update keys'
                                    : 'Save keys'}
                            </Button>
                        </form>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            Ask an owner or admin to configure the keys.
                        </p>
                    )}
                </section>
            </div>
        </>
    );
}
