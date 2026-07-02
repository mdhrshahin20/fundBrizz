import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store } from '@/routes/tenant/donations';

type CampaignOption = { id: number; title: string; currency: string };
type DonorOption = { id: number; name: string };

type Props = {
    campaigns: CampaignOption[];
    donors: DonorOption[];
};

const controlClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring';

export default function DonationForm({ campaigns, donors }: Props) {
    const form = useForm({
        campaign_id: campaigns[0]?.id ? String(campaigns[0].id) : '',
        donor_id: '',
        amount: '',
        currency: campaigns[0]?.currency ?? 'USD',
        frequency: 'one_time',
        status: 'completed',
        payment_method: 'offline',
        message: '',
        donated_at: '',
    });

    const { data, setData, errors, processing } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(store().url);
    };

    return (
        <>
            <Head title="Record donation" />

            <div className="mx-auto flex max-w-xl flex-col gap-6">
                <Link
                    href={index()}
                    className="flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    Back to donations
                </Link>

                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Record a donation
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Log an offline gift (cash, cheque, bank transfer) against
                        a campaign.
                    </p>
                </div>

                {campaigns.length === 0 ? (
                    <div className="rounded-2xl border border-dashed border-border px-4 py-10 text-center text-sm text-muted-foreground">
                        Create a campaign first — donations are always tied to a
                        campaign.
                    </div>
                ) : (
                    <form
                        onSubmit={submit}
                        className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="campaign_id">Campaign</Label>
                            <select
                                id="campaign_id"
                                className={controlClass}
                                value={data.campaign_id}
                                onChange={(e) => {
                                    const c = campaigns.find(
                                        (x) => String(x.id) === e.target.value,
                                    );
                                    setData((prev) => ({
                                        ...prev,
                                        campaign_id: e.target.value,
                                        currency: c?.currency ?? prev.currency,
                                    }));
                                }}
                            >
                                {campaigns.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.title}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.campaign_id} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="donor_id">Donor</Label>
                            <select
                                id="donor_id"
                                className={controlClass}
                                value={data.donor_id}
                                onChange={(e) =>
                                    setData('donor_id', e.target.value)
                                }
                            >
                                <option value="">Anonymous</option>
                                {donors.map((d) => (
                                    <option key={d.id} value={d.id}>
                                        {d.name}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.donor_id} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="amount">Amount</Label>
                                <div className="relative">
                                    <span className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-muted-foreground">
                                        $
                                    </span>
                                    <Input
                                        id="amount"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        className="pl-7"
                                        value={data.amount}
                                        onChange={(e) =>
                                            setData('amount', e.target.value)
                                        }
                                        placeholder="50.00"
                                    />
                                </div>
                                <InputError message={errors.amount} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="currency">Currency</Label>
                                <Input
                                    id="currency"
                                    maxLength={3}
                                    className="uppercase"
                                    value={data.currency}
                                    onChange={(e) =>
                                        setData(
                                            'currency',
                                            e.target.value.toUpperCase(),
                                        )
                                    }
                                />
                                <InputError message={errors.currency} />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="frequency">Frequency</Label>
                                <select
                                    id="frequency"
                                    className={controlClass}
                                    value={data.frequency}
                                    onChange={(e) =>
                                        setData('frequency', e.target.value)
                                    }
                                >
                                    <option value="one_time">One-time</option>
                                    <option value="weekly">Weekly</option>
                                    <option value="monthly">Monthly</option>
                                    <option value="yearly">Yearly</option>
                                </select>
                                <InputError message={errors.frequency} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="status">Status</Label>
                                <select
                                    id="status"
                                    className={controlClass}
                                    value={data.status}
                                    onChange={(e) =>
                                        setData('status', e.target.value)
                                    }
                                >
                                    <option value="completed">Completed</option>
                                    <option value="pending">Pending</option>
                                    <option value="failed">Failed</option>
                                    <option value="refunded">Refunded</option>
                                </select>
                                <InputError message={errors.status} />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="payment_method">
                                    Payment method
                                </Label>
                                <Input
                                    id="payment_method"
                                    value={data.payment_method}
                                    onChange={(e) =>
                                        setData(
                                            'payment_method',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="offline, cash, cheque…"
                                />
                                <InputError message={errors.payment_method} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="donated_at">
                                    Date{' '}
                                    <span className="text-muted-foreground">
                                        (optional)
                                    </span>
                                </Label>
                                <Input
                                    id="donated_at"
                                    type="date"
                                    value={data.donated_at}
                                    onChange={(e) =>
                                        setData('donated_at', e.target.value)
                                    }
                                />
                                <InputError message={errors.donated_at} />
                            </div>
                        </div>

                        <div className="grid gap-2">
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
                                    setData('message', e.target.value)
                                }
                                placeholder="A note from or about the donor…"
                            />
                            <InputError message={errors.message} />
                        </div>

                        <div className="flex items-center gap-3">
                            <Button type="submit" disabled={processing}>
                                Record donation
                            </Button>
                            <Link href={index()}>
                                <Button type="button" variant="ghost">
                                    Cancel
                                </Button>
                            </Link>
                        </div>
                    </form>
                )}
            </div>
        </>
    );
}

