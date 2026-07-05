import { Head, router, usePage } from '@inertiajs/react';
import { CheckCircle2, Pause, Play, Repeat, X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { update } from '@/routes/public/recurring';

type Branding = { primary_color: string; logo_url: string | null };

type Props = {
    tenant: { name: string; branding: Branding };
    token: string;
    recurring: {
        donor: string | null;
        campaign: string | null;
        amount: number;
        currency: string;
        frequency: string;
        status: string;
        next_charge_at: string | null;
    };
};

function money(cents: number, currency: string): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
        maximumFractionDigits: cents % 100 === 0 ? 0 : 2,
    }).format(cents / 100);
}

export default function PublicRecurring({ tenant, token, recurring }: Props) {
    const brand = tenant.branding.primary_color;
    const { props } = usePage<{ flash: { status: string | null } }>();
    const [amount, setAmount] = useState(String(recurring.amount / 100));

    const act = (action: string, extra?: Record<string, unknown>) =>
        router.patch(update(token).url, { action, ...extra }, { preserveScroll: true });

    const cancelled = recurring.status === 'cancelled';
    const paused = recurring.status === 'paused';

    return (
        <div className="min-h-screen bg-muted/30 text-foreground">
            <Head title={`Manage your gift — ${tenant.name}`} />

            <header className="border-b border-border bg-background">
                <div className="mx-auto flex h-14 max-w-xl items-center gap-2 px-4">
                    {tenant.branding.logo_url ? (
                        <img
                            src={tenant.branding.logo_url}
                            alt=""
                            className="size-7 rounded-md object-cover"
                        />
                    ) : (
                        <span
                            className="flex size-7 items-center justify-center rounded-md text-sm font-semibold text-white"
                            style={{ background: brand }}
                        >
                            {tenant.name.charAt(0).toUpperCase()}
                        </span>
                    )}
                    <span className="font-semibold">{tenant.name}</span>
                </div>
            </header>

            <main className="mx-auto flex max-w-xl flex-col gap-6 px-4 py-10">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Your recurring gift
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {recurring.donor ? `Thanks, ${recurring.donor}. ` : ''}
                        Manage your support for{' '}
                        <strong>{recurring.campaign}</strong> below.
                    </p>
                </div>

                {props.flash.status && (
                    <div className="flex items-center gap-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-5 py-4 text-sm text-emerald-700 dark:text-emerald-400">
                        <CheckCircle2 className="size-5 shrink-0" />
                        {props.flash.status}
                    </div>
                )}

                <div className="flex flex-col gap-5 rounded-2xl border border-border bg-background p-6 shadow-sm">
                    <div className="flex items-center justify-between">
                        <div className="flex items-center gap-3">
                            <div
                                className="flex size-10 items-center justify-center rounded-lg text-white"
                                style={{ background: brand }}
                            >
                                <Repeat className="size-5" />
                            </div>
                            <div>
                                <div className="text-lg font-semibold">
                                    {money(recurring.amount, recurring.currency)}
                                    <span className="text-sm font-normal text-muted-foreground">
                                        {' '}
                                        / {recurring.frequency}
                                    </span>
                                </div>
                                <div className="text-sm capitalize text-muted-foreground">
                                    {recurring.status}
                                    {recurring.next_charge_at && !cancelled
                                        ? ` · next ${new Date(recurring.next_charge_at).toLocaleDateString()}`
                                        : ''}
                                </div>
                            </div>
                        </div>
                    </div>

                    {cancelled ? (
                        <div className="rounded-lg border border-border bg-muted/40 px-4 py-3 text-sm text-muted-foreground">
                            This recurring gift has been cancelled. Thank you for
                            your support.
                        </div>
                    ) : (
                        <>
                            <div className="grid gap-2 border-t border-border pt-5">
                                <Label htmlFor="amount">Change amount</Label>
                                <div className="flex items-center gap-2">
                                    <div className="relative flex-1">
                                        <span className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-muted-foreground">
                                            $
                                        </span>
                                        <Input
                                            id="amount"
                                            type="number"
                                            min="1"
                                            step="0.01"
                                            className="h-10 pl-7"
                                            value={amount}
                                            onChange={(e) =>
                                                setAmount(e.target.value)
                                            }
                                        />
                                    </div>
                                    <Button
                                        type="button"
                                        className="text-white"
                                        style={{ background: brand }}
                                        onClick={() =>
                                            act('set_amount', {
                                                amount: parseFloat(amount),
                                            })
                                        }
                                    >
                                        Update
                                    </Button>
                                </div>
                            </div>

                            <div className="flex items-center gap-2">
                                {paused ? (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="flex-1"
                                        onClick={() => act('resume')}
                                    >
                                        <Play className="size-4" />
                                        Resume
                                    </Button>
                                ) : (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="flex-1"
                                        onClick={() => act('pause')}
                                    >
                                        <Pause className="size-4" />
                                        Pause
                                    </Button>
                                )}
                                <Button
                                    type="button"
                                    variant="ghost"
                                    className="text-destructive"
                                    onClick={() =>
                                        confirm(
                                            'Cancel your recurring gift?',
                                        ) && act('cancel')
                                    }
                                >
                                    <X className="size-4" />
                                    Cancel gift
                                </Button>
                            </div>
                        </>
                    )}
                </div>
            </main>
        </div>
    );
}

PublicRecurring.layout = null;
