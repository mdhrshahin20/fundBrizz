import { Head, router, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    CheckCircle2,
    ExternalLink,
    KeyRound,
    Landmark,
    Plug,
    Wallet,
} from 'lucide-react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    connect,
    disconnect,
    keys as keysRoute,
    offline as offlineRoute,
    paypal as paypalRoute,
} from '@/routes/tenant/payment-gateway';

type Readiness = {
    ready: boolean;
    live: boolean;
    method: string | null;
    label: string;
    headline: string;
    detail: string;
};

type Props = {
    canManage: boolean;
    connectAvailable: boolean;
    readiness: Readiness;
    mode: 'connect' | 'keys' | 'paypal' | 'offline' | null;
    active: boolean;
    offlineActive: boolean;
    connect: { connected: boolean; ready: boolean };
    keys: { configured: boolean; publishable_key: string | null };
    paypal: {
        configured: boolean;
        client_id: string | null;
        environment: string;
    };
    offline: { instructions: string | null };
};

function StatusPill({
    active,
    configured,
}: {
    active: boolean;
    configured: boolean;
}) {
    if (active) {
        return (
            <span className="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                <CheckCircle2 className="size-3.5" />
                Active
            </span>
        );
    }

    return (
        <span className="rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium text-muted-foreground">
            {configured ? 'Configured' : 'Not set up'}
        </span>
    );
}

function ProviderCard({
    icon,
    title,
    description,
    active,
    configured,
    children,
}: {
    icon: ReactNode;
    title: string;
    description: string;
    active: boolean;
    configured: boolean;
    children?: ReactNode;
}) {
    return (
        <section
            className={`flex flex-col gap-4 rounded-2xl border bg-card p-6 shadow-sm ${
                active ? 'border-emerald-500/40' : 'border-border'
            }`}
        >
            <div className="flex items-start justify-between gap-3">
                <div className="flex items-center gap-3">
                    <div className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                        {icon}
                    </div>
                    <div>
                        <h2 className="font-medium">{title}</h2>
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    </div>
                </div>
                <StatusPill active={active} configured={configured} />
            </div>
            {children}
        </section>
    );
}

export default function PaymentGateway({
    canManage,
    connectAvailable,
    readiness,
    mode,
    active,
    offlineActive,
    connect: connectStatus,
    keys: keysStatus,
    paypal: paypalStatus,
    offline: offlineStatus,
}: Props) {
    const keysForm = useForm({ publishable_key: '', secret_key: '' });
    const paypalForm = useForm({
        paypal_client_id: paypalStatus.client_id ?? '',
        paypal_secret: '',
        paypal_environment: paypalStatus.environment ?? 'sandbox',
    });
    const offlineForm = useForm({
        instructions: offlineStatus.instructions ?? '',
    });

    const turnOff = () => {
        if (
            confirm(
                'Disable this gateway? New donations will stop processing through it.',
            )
        ) {
            router.delete(disconnect().url, { preserveScroll: true });
        }
    };
    const startConnect = () => router.post(connect().url);
    const submitKeys = (e: React.FormEvent) => {
        e.preventDefault();
        keysForm.put(keysRoute().url, { preserveScroll: true });
    };
    const submitPayPal = (e: React.FormEvent) => {
        e.preventDefault();
        paypalForm.put(paypalRoute().url, { preserveScroll: true });
    };
    const submitOffline = (e: React.FormEvent) => {
        e.preventDefault();
        offlineForm.put(offlineRoute().url, { preserveScroll: true });
    };

    const connectActive = active && mode === 'connect';
    const keysActive = active && mode === 'keys';
    const paypalActive = active && mode === 'paypal';

    const DisableButton = () =>
        canManage ? (
            <Button
                variant="outline"
                size="sm"
                onClick={turnOff}
                className="self-start"
            >
                Disable
            </Button>
        ) : null;

    return (
        <>
            <Head title="Payment gateway" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        How would you like to accept donations?
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        This is critical — pick how gifts are collected. Only
                        one method is active at a time.
                    </p>
                </div>

                <div
                    className={`flex items-start gap-3 rounded-2xl border px-5 py-4 text-sm ${
                        readiness.ready
                            ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
                            : 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-400'
                    }`}
                >
                    {readiness.ready ? (
                        <CheckCircle2 className="size-5 shrink-0" />
                    ) : (
                        <AlertCircle className="size-5 shrink-0" />
                    )}
                    <span>
                        <strong>{readiness.headline}</strong>
                        <span className="mt-0.5 block opacity-90">
                            {readiness.detail}
                        </span>
                    </span>
                </div>

                {/* Stripe Connect */}
                <ProviderCard
                    icon={<Plug className="size-5" />}
                    title="Stripe Connect"
                    description="Securely connect your Stripe account — no keys to copy. Recommended."
                    active={connectActive}
                    configured={connectStatus.connected}
                >
                    {!connectAvailable ? (
                        <p className="text-sm text-muted-foreground">
                            Stripe Connect isn’t available on this platform. Use
                            another option below.
                        </p>
                    ) : !canManage ? (
                        <p className="text-sm text-muted-foreground">
                            Ask an owner or admin to connect the account.
                        </p>
                    ) : (
                        <div className="flex items-center gap-2">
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
                            {connectActive && <DisableButton />}
                        </div>
                    )}
                </ProviderCard>

                {/* Stripe API keys */}
                <ProviderCard
                    icon={<KeyRound className="size-5" />}
                    title="Stripe API keys"
                    description="Paste your own Stripe keys to charge your account directly."
                    active={keysActive}
                    configured={keysStatus.configured}
                >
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
                            <div className="flex items-center gap-2">
                                <Button
                                    type="submit"
                                    variant={keysActive ? 'outline' : 'default'}
                                    disabled={keysForm.processing}
                                    className="self-start"
                                >
                                    {keysStatus.configured
                                        ? 'Update & enable'
                                        : 'Save & enable'}
                                </Button>
                                {keysActive && <DisableButton />}
                            </div>
                        </form>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            Ask an owner or admin to configure the keys.
                        </p>
                    )}
                </ProviderCard>

                {/* PayPal */}
                <ProviderCard
                    icon={<Wallet className="size-5" />}
                    title="PayPal"
                    description="Accept donations with your PayPal REST app credentials. Funds land on your PayPal account."
                    active={paypalActive}
                    configured={paypalStatus.configured}
                >
                    {paypalStatus.configured && (
                        <p className="text-sm text-muted-foreground">
                            Connected in{' '}
                            <strong className="capitalize">
                                {paypalStatus.environment}
                            </strong>{' '}
                            mode — your secret is stored encrypted.
                        </p>
                    )}

                    {canManage ? (
                        <form
                            onSubmit={submitPayPal}
                            className="flex flex-col gap-4"
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="paypal_client_id">
                                    Client ID
                                </Label>
                                <Input
                                    id="paypal_client_id"
                                    placeholder="AeA1QI…"
                                    value={paypalForm.data.paypal_client_id}
                                    onChange={(e) =>
                                        paypalForm.setData(
                                            'paypal_client_id',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={paypalForm.errors.paypal_client_id}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="paypal_secret">Secret</Label>
                                <Input
                                    id="paypal_secret"
                                    type="password"
                                    placeholder="EO2c8…"
                                    value={paypalForm.data.paypal_secret}
                                    onChange={(e) =>
                                        paypalForm.setData(
                                            'paypal_secret',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={paypalForm.errors.paypal_secret}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="paypal_environment">
                                    Environment
                                </Label>
                                <select
                                    id="paypal_environment"
                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-sm focus:ring-1 focus:ring-ring focus:outline-none"
                                    value={paypalForm.data.paypal_environment}
                                    onChange={(e) =>
                                        paypalForm.setData(
                                            'paypal_environment',
                                            e.target.value,
                                        )
                                    }
                                >
                                    <option value="sandbox">
                                        Sandbox (testing)
                                    </option>
                                    <option value="live">Live</option>
                                </select>
                                <InputError
                                    message={
                                        paypalForm.errors.paypal_environment
                                    }
                                />
                            </div>
                            <div className="flex items-center gap-2">
                                <Button
                                    type="submit"
                                    variant={
                                        paypalActive ? 'outline' : 'default'
                                    }
                                    disabled={paypalForm.processing}
                                    className="self-start"
                                >
                                    {paypalStatus.configured
                                        ? 'Update & enable'
                                        : 'Save & enable'}
                                </Button>
                                {paypalActive && <DisableButton />}
                            </div>
                        </form>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            Ask an owner or admin to connect PayPal.
                        </p>
                    )}
                </ProviderCard>

                {/* Offline */}
                <ProviderCard
                    icon={<Landmark className="size-5" />}
                    title="Offline donations"
                    description="No card processor. Donors pledge and pay by bank transfer, cheque, or cash; you confirm each gift from the Donations page."
                    active={offlineActive}
                    configured={!!offlineStatus.instructions}
                >
                    {canManage ? (
                        <form
                            onSubmit={submitOffline}
                            className="flex flex-col gap-4"
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="instructions">
                                    Payment instructions
                                </Label>
                                <textarea
                                    id="instructions"
                                    rows={4}
                                    placeholder={
                                        'e.g. Bank transfer to Acme Charity\nSort code 00-00-00 · Account 12345678\nReference: your name'
                                    }
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-sm focus:ring-1 focus:ring-ring focus:outline-none"
                                    value={offlineForm.data.instructions}
                                    onChange={(e) =>
                                        offlineForm.setData(
                                            'instructions',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={offlineForm.errors.instructions}
                                />
                                <p className="text-xs text-muted-foreground">
                                    Shown to donors right after they pledge.
                                </p>
                            </div>
                            <div className="flex items-center gap-2">
                                <Button
                                    type="submit"
                                    variant={
                                        offlineActive ? 'outline' : 'default'
                                    }
                                    disabled={offlineForm.processing}
                                    className="self-start"
                                >
                                    {offlineActive
                                        ? 'Update instructions'
                                        : 'Save & enable'}
                                </Button>
                                {offlineActive && <DisableButton />}
                            </div>
                        </form>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            Ask an owner or admin to enable offline donations.
                        </p>
                    )}
                </ProviderCard>
            </div>
        </>
    );
}
