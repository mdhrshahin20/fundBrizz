import { Head, useForm } from '@inertiajs/react';
import { CreditCard, KeyRound, Wallet } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { update } from '@/routes/admin/billing-gateway';
import { cn } from '@/lib/utils';

type Props = {
    provider: string;
    stripe: {
        key: string;
        secret_set: boolean;
        webhook_secret_set: boolean;
    };
    paddle: {
        seller_id: string;
        client_side_token: string;
        api_key_set: boolean;
        webhook_secret_set: boolean;
        sandbox: boolean;
    };
};

export default function AdminBillingGateway({ provider, stripe, paddle }: Props) {
    const form = useForm({
        provider: provider ?? 'stripe',
        stripe_key: stripe.key ?? '',
        stripe_secret: '',
        stripe_webhook_secret: '',
        paddle_seller_id: paddle.seller_id ?? '',
        paddle_client_side_token: paddle.client_side_token ?? '',
        paddle_api_key: '',
        paddle_webhook_secret: '',
        paddle_sandbox: paddle.sandbox ? '1' : '0',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.put(update().url, { preserveScroll: true });
    };

    const active = (p: string) => form.data.provider === p;

    return (
        <>
            <Head title="Billing gateway" />

            <form onSubmit={submit} className="mx-auto flex max-w-3xl flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Billing gateway
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Choose which processor charges workspaces for their
                        subscription, and store its API keys. Secrets are
                        encrypted and never shown again.
                    </p>
                </div>

                {/* Provider selector */}
                <div className="grid gap-3 sm:grid-cols-2">
                    {[
                        {
                            id: 'stripe',
                            name: 'Stripe',
                            icon: CreditCard,
                            configured: stripe.secret_set,
                        },
                        {
                            id: 'paddle',
                            name: 'Paddle',
                            icon: Wallet,
                            configured: paddle.api_key_set,
                        },
                    ].map((p) => (
                        <button
                            key={p.id}
                            type="button"
                            onClick={() => form.setData('provider', p.id)}
                            className={cn(
                                'flex items-center justify-between rounded-2xl border p-5 text-left transition',
                                active(p.id)
                                    ? 'border-emerald-500 ring-1 ring-emerald-500'
                                    : 'border-border hover:bg-muted/40',
                            )}
                        >
                            <span className="flex items-center gap-3">
                                <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                    <p.icon className="size-5" />
                                </span>
                                <span>
                                    <span className="block font-medium">
                                        {p.name}
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        {p.configured
                                            ? 'Configured'
                                            : 'Keys not set'}
                                    </span>
                                </span>
                            </span>
                            {active(p.id) && (
                                <span className="rounded-full bg-emerald-600 px-2.5 py-0.5 text-xs font-semibold text-white">
                                    Active
                                </span>
                            )}
                        </button>
                    ))}
                </div>

                {/* Stripe keys */}
                <section className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <div className="flex items-center gap-2">
                        <KeyRound className="size-4 text-muted-foreground" />
                        <h2 className="font-medium">Stripe keys</h2>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="stripe_key">Publishable key</Label>
                        <Input
                            id="stripe_key"
                            placeholder="pk_live_…"
                            value={form.data.stripe_key}
                            onChange={(e) =>
                                form.setData('stripe_key', e.target.value)
                            }
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="stripe_secret">Secret key</Label>
                        <Input
                            id="stripe_secret"
                            type="password"
                            placeholder={
                                stripe.secret_set ? '•••• saved' : 'sk_live_…'
                            }
                            value={form.data.stripe_secret}
                            onChange={(e) =>
                                form.setData('stripe_secret', e.target.value)
                            }
                        />
                        <InputError message={form.errors.stripe_secret} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="stripe_webhook_secret">
                            Webhook signing secret
                        </Label>
                        <Input
                            id="stripe_webhook_secret"
                            type="password"
                            placeholder={
                                stripe.webhook_secret_set
                                    ? '•••• saved'
                                    : 'whsec_…'
                            }
                            value={form.data.stripe_webhook_secret}
                            onChange={(e) =>
                                form.setData(
                                    'stripe_webhook_secret',
                                    e.target.value,
                                )
                            }
                        />
                        <p className="text-xs text-muted-foreground">
                            Webhook URL:{' '}
                            <code className="rounded bg-muted px-1 py-0.5 font-mono">
                                /stripe/webhook
                            </code>
                        </p>
                    </div>
                </section>

                {/* Paddle keys */}
                <section className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <div className="flex items-center gap-2">
                        <Wallet className="size-4 text-muted-foreground" />
                        <h2 className="font-medium">Paddle keys</h2>
                    </div>
                    <div className="grid gap-2 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="paddle_seller_id">Seller ID</Label>
                            <Input
                                id="paddle_seller_id"
                                placeholder="12345"
                                value={form.data.paddle_seller_id}
                                onChange={(e) =>
                                    form.setData(
                                        'paddle_seller_id',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="paddle_client_side_token">
                                Client-side token
                            </Label>
                            <Input
                                id="paddle_client_side_token"
                                placeholder="live_…"
                                value={form.data.paddle_client_side_token}
                                onChange={(e) =>
                                    form.setData(
                                        'paddle_client_side_token',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="paddle_api_key">API key</Label>
                        <Input
                            id="paddle_api_key"
                            type="password"
                            placeholder={
                                paddle.api_key_set ? '•••• saved' : 'pdl_live_…'
                            }
                            value={form.data.paddle_api_key}
                            onChange={(e) =>
                                form.setData('paddle_api_key', e.target.value)
                            }
                        />
                        <InputError message={form.errors.paddle_api_key} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="paddle_webhook_secret">
                            Webhook secret
                        </Label>
                        <Input
                            id="paddle_webhook_secret"
                            type="password"
                            placeholder={
                                paddle.webhook_secret_set
                                    ? '•••• saved'
                                    : 'pdl_ntfset_…'
                            }
                            value={form.data.paddle_webhook_secret}
                            onChange={(e) =>
                                form.setData(
                                    'paddle_webhook_secret',
                                    e.target.value,
                                )
                            }
                        />
                        <p className="text-xs text-muted-foreground">
                            Webhook URL:{' '}
                            <code className="rounded bg-muted px-1 py-0.5 font-mono">
                                /paddle/webhook
                            </code>
                        </p>
                    </div>
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={form.data.paddle_sandbox === '1'}
                            onChange={(e) =>
                                form.setData(
                                    'paddle_sandbox',
                                    e.target.checked ? '1' : '0',
                                )
                            }
                        />
                        Sandbox (test) environment
                    </label>
                </section>

                <div>
                    <Button type="submit" disabled={form.processing}>
                        Save billing gateway
                    </Button>
                </div>
            </form>
        </>
    );
}
