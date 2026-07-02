import { Head, useForm } from '@inertiajs/react';
import {
    CalendarDays,
    CheckCircle2,
    HeartHandshake,
    Lock,
    XCircle,
} from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { donate } from '@/routes/public/campaign';

type Campaign = {
    title: string;
    slug: string;
    summary: string | null;
    story: string | null;
    goal_amount: number;
    currency: string;
    status: string;
    deadline: string | null;
};

type Props = {
    tenant: { name: string };
    campaign: Campaign;
    raised: number;
    donationsCount: number;
    acceptsDonations: boolean;
    paymentMode: 'stripe' | 'demo';
    justDonated: { amount: number; currency: string } | null;
    cancelled: boolean;
};

const PRESETS = [2500, 5000, 10000, 25000];

const controlClass =
    'h-10 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring';

function money(cents: number, currency = 'USD'): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
        maximumFractionDigits: 0,
    }).format(cents / 100);
}

export default function PublicCampaign({
    tenant,
    campaign,
    raised,
    donationsCount,
    acceptsDonations,
    paymentMode,
    justDonated,
    cancelled,
}: Props) {
    const [preset, setPreset] = useState<number | null>(PRESETS[1]);

    const form = useForm({
        amount: String(PRESETS[1] / 100),
        frequency: 'one_time',
        is_anonymous: false as boolean,
        name: '',
        email: '',
        message: '',
    });
    const { data, setData, errors, processing } = form;

    const pct =
        campaign.goal_amount > 0
            ? Math.min(100, Math.round((raised / campaign.goal_amount) * 100))
            : 0;

    const choosePreset = (cents: number) => {
        setPreset(cents);
        setData('amount', String(cents / 100));
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(donate(campaign.slug).url, { preserveScroll: true });
    };

    return (
        <div className="min-h-screen bg-muted/30 text-foreground">
            <Head title={`${campaign.title} — ${tenant.name}`} />

            {/* Top bar */}
            <header className="border-b border-border bg-background">
                <div className="mx-auto flex h-14 max-w-5xl items-center gap-2 px-4">
                    <span className="flex size-7 items-center justify-center rounded-md bg-primary text-sm font-semibold text-primary-foreground">
                        {tenant.name.charAt(0).toUpperCase()}
                    </span>
                    <span className="font-semibold">{tenant.name}</span>
                </div>
            </header>

            <main className="mx-auto max-w-5xl px-4 py-8">
                {justDonated && (
                    <div className="mb-6 flex items-center gap-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-5 py-4 text-emerald-700 dark:text-emerald-400">
                        <CheckCircle2 className="size-5 shrink-0" />
                        <p className="text-sm">
                            Thank you! Your gift of{' '}
                            <strong>
                                {money(
                                    justDonated.amount,
                                    justDonated.currency,
                                )}
                            </strong>{' '}
                            was received.
                        </p>
                    </div>
                )}

                {cancelled && !justDonated && (
                    <div className="mb-6 flex items-center gap-3 rounded-2xl border border-border bg-muted/50 px-5 py-4 text-muted-foreground">
                        <XCircle className="size-5 shrink-0" />
                        <p className="text-sm">
                            Your payment was cancelled — no charge was made. You
                            can try again whenever you're ready.
                        </p>
                    </div>
                )}

                <div className="grid gap-8 lg:grid-cols-[1fr_400px]">
                    {/* Story */}
                    <div className="flex flex-col gap-6">
                        <div>
                            <h1 className="text-3xl font-bold tracking-tight">
                                {campaign.title}
                            </h1>
                            {campaign.summary && (
                                <p className="mt-2 text-lg text-muted-foreground">
                                    {campaign.summary}
                                </p>
                            )}
                        </div>

                        <div className="aspect-[16/7] w-full rounded-2xl bg-gradient-to-br from-emerald-400/30 via-primary/20 to-blue-400/30" />

                        {campaign.story && (
                            <div className="prose prose-sm max-w-none whitespace-pre-line leading-relaxed text-foreground/90">
                                {campaign.story}
                            </div>
                        )}
                    </div>

                    {/* Donation panel */}
                    <div className="lg:sticky lg:top-8 lg:self-start">
                        <div className="flex flex-col gap-5 rounded-2xl border border-border bg-background p-6 shadow-sm">
                            <div>
                                <div className="flex items-baseline justify-between">
                                    <span className="text-2xl font-bold tracking-tight">
                                        {money(raised, campaign.currency)}
                                    </span>
                                    <span className="text-sm text-muted-foreground">
                                        of{' '}
                                        {money(
                                            campaign.goal_amount,
                                            campaign.currency,
                                        )}
                                    </span>
                                </div>
                                <div className="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-muted">
                                    <div
                                        className="h-full rounded-full bg-emerald-500 transition-all"
                                        style={{ width: `${pct}%` }}
                                    />
                                </div>
                                <div className="mt-2 flex items-center justify-between text-xs text-muted-foreground">
                                    <span className="flex items-center gap-1">
                                        <HeartHandshake className="size-3.5" />
                                        {donationsCount}{' '}
                                        {donationsCount === 1
                                            ? 'donation'
                                            : 'donations'}
                                    </span>
                                    {campaign.deadline && (
                                        <span className="flex items-center gap-1">
                                            <CalendarDays className="size-3.5" />
                                            {new Date(
                                                campaign.deadline,
                                            ).toLocaleDateString()}
                                        </span>
                                    )}
                                </div>
                            </div>

                            {acceptsDonations ? (
                                <form
                                    onSubmit={submit}
                                    className="flex flex-col gap-4 border-t border-border pt-5"
                                >
                                    <div className="grid grid-cols-2 gap-2">
                                        {PRESETS.map((cents) => (
                                            <button
                                                key={cents}
                                                type="button"
                                                onClick={() =>
                                                    choosePreset(cents)
                                                }
                                                className={`rounded-lg border py-2 text-sm font-medium transition-colors ${
                                                    preset === cents
                                                        ? 'border-primary bg-primary text-primary-foreground'
                                                        : 'border-border hover:bg-muted'
                                                }`}
                                            >
                                                {money(cents, campaign.currency)}
                                            </button>
                                        ))}
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="amount">
                                            Or enter an amount
                                        </Label>
                                        <div className="relative">
                                            <span className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-muted-foreground">
                                                $
                                            </span>
                                            <Input
                                                id="amount"
                                                type="number"
                                                min="1"
                                                step="0.01"
                                                className="h-10 pl-7"
                                                value={data.amount}
                                                onChange={(e) => {
                                                    setPreset(null);
                                                    setData(
                                                        'amount',
                                                        e.target.value,
                                                    );
                                                }}
                                            />
                                        </div>
                                        <InputError message={errors.amount} />
                                    </div>

                                    <div className="flex rounded-lg border border-border p-1 text-sm">
                                        {[
                                            {
                                                v: 'one_time',
                                                label: 'One-time',
                                            },
                                            { v: 'monthly', label: 'Monthly' },
                                        ].map((opt) => (
                                            <button
                                                key={opt.v}
                                                type="button"
                                                onClick={() =>
                                                    setData(
                                                        'frequency',
                                                        opt.v,
                                                    )
                                                }
                                                className={`flex-1 rounded-md py-1.5 font-medium transition-colors ${
                                                    data.frequency === opt.v
                                                        ? 'bg-muted text-foreground'
                                                        : 'text-muted-foreground'
                                                }`}
                                            >
                                                {opt.label}
                                            </button>
                                        ))}
                                    </div>

                                    {!data.is_anonymous && (
                                        <div className="grid gap-3">
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="name">Name</Label>
                                                <Input
                                                    id="name"
                                                    className="h-10"
                                                    value={data.name}
                                                    onChange={(e) =>
                                                        setData(
                                                            'name',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={errors.name}
                                                />
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="email">
                                                    Email
                                                </Label>
                                                <Input
                                                    id="email"
                                                    type="email"
                                                    className="h-10"
                                                    value={data.email}
                                                    onChange={(e) =>
                                                        setData(
                                                            'email',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={errors.email}
                                                />
                                            </div>
                                        </div>
                                    )}

                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox
                                            checked={data.is_anonymous}
                                            onCheckedChange={(checked) =>
                                                setData(
                                                    'is_anonymous',
                                                    checked === true,
                                                )
                                            }
                                        />
                                        Give anonymously
                                    </label>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="message">
                                            Message{' '}
                                            <span className="text-muted-foreground">
                                                (optional)
                                            </span>
                                        </Label>
                                        <textarea
                                            id="message"
                                            className={`${controlClass} h-20 py-2`}
                                            value={data.message}
                                            onChange={(e) =>
                                                setData(
                                                    'message',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>

                                    <Button
                                        type="submit"
                                        size="lg"
                                        disabled={processing}
                                    >
                                        {paymentMode === 'stripe' && (
                                            <Lock className="size-4" />
                                        )}
                                        {paymentMode === 'stripe'
                                            ? 'Continue to payment'
                                            : 'Donate'}{' '}
                                        {money(
                                            Math.round(
                                                (parseFloat(data.amount) || 0) *
                                                    100,
                                            ),
                                            campaign.currency,
                                        )}
                                    </Button>
                                    <p className="text-center text-xs text-muted-foreground">
                                        {paymentMode === 'stripe'
                                            ? 'Secure payment powered by Stripe.'
                                            : 'Demo only — no real payment is processed.'}
                                    </p>
                                </form>
                            ) : (
                                <div className="border-t border-border pt-5 text-center text-sm text-muted-foreground">
                                    This campaign has ended. Thank you to everyone
                                    who gave!
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </main>
        </div>
    );
}

PublicCampaign.layout = null;
