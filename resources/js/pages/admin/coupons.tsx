import { Head, router, useForm } from '@inertiajs/react';
import { Tag, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, store, update } from '@/routes/admin/coupons';

type Coupon = {
    id: number;
    code: string;
    type: string;
    value: number;
    label: string;
    plan_id: string | null;
    max_redemptions: number | null;
    redeemed_count: number;
    expires_at: string | null;
    is_active: boolean;
    redeemable: boolean;
};

type Props = {
    coupons: Coupon[];
    plans: Array<{ id: string; name: string }>;
};

export default function AdminCoupons({ coupons, plans }: Props) {
    const form = useForm({
        code: '',
        type: 'percentage',
        duration: 'once',
        value: '',
        min_amount: '',
        plan_id: '',
        max_redemptions: '',
        expires_at: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(store().url, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    const toggle = (c: Coupon) => {
        router.patch(
            update(c.id).url,
            { is_active: !c.is_active },
            { preserveScroll: true },
        );
    };

    const remove = (c: Coupon) => {
        if (confirm(`Delete coupon ${c.code}?`)) {
            router.delete(destroy(c.id).url, { preserveScroll: true });
        }
    };

    const unit =
        form.data.type === 'percentage' ||
        form.data.type === 'lifetime_discount'
            ? '%'
            : form.data.type === 'fixed'
              ? '$'
              : 'days';

    const isMoney =
        form.data.type === 'percentage' ||
        form.data.type === 'fixed' ||
        form.data.type === 'lifetime_discount';

    return (
        <>
            <Head title="Coupons" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Coupons
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Discount codes applied at checkout.
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="grid gap-4 rounded-2xl border border-border bg-card p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-6"
                >
                    <div className="grid gap-1.5">
                        <Label htmlFor="code">Code</Label>
                        <Input
                            id="code"
                            placeholder="WELCOME50"
                            value={form.data.code}
                            onChange={(e) =>
                                form.setData(
                                    'code',
                                    e.target.value.toUpperCase(),
                                )
                            }
                        />
                        <InputError message={form.errors.code} />
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="type">Type</Label>
                        <select
                            id="type"
                            className="h-9 rounded-md border border-input bg-transparent px-2 text-sm"
                            value={form.data.type}
                            onChange={(e) =>
                                form.setData('type', e.target.value)
                            }
                        >
                            <option value="percentage">Percentage</option>
                            <option value="fixed">Fixed amount</option>
                            <option value="lifetime_discount">
                                Lifetime discount
                            </option>
                            <option value="trial_extension">Trial days</option>
                        </select>
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="value">Value ({unit})</Label>
                        <Input
                            id="value"
                            type="number"
                            min={1}
                            value={form.data.value}
                            onChange={(e) =>
                                form.setData('value', e.target.value)
                            }
                        />
                        <InputError message={form.errors.value} />
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="min_amount">Min purchase ($)</Label>
                        <Input
                            id="min_amount"
                            type="number"
                            min={0}
                            step="0.01"
                            placeholder="None"
                            value={form.data.min_amount}
                            onChange={(e) =>
                                form.setData('min_amount', e.target.value)
                            }
                        />
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="plan_id">Plan</Label>
                        <select
                            id="plan_id"
                            className="h-9 rounded-md border border-input bg-transparent px-2 text-sm"
                            value={form.data.plan_id}
                            onChange={(e) =>
                                form.setData('plan_id', e.target.value)
                            }
                        >
                            <option value="">Any plan</option>
                            {plans.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {p.name}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="max_redemptions">Max uses</Label>
                        <Input
                            id="max_redemptions"
                            type="number"
                            min={1}
                            placeholder="∞"
                            value={form.data.max_redemptions}
                            onChange={(e) =>
                                form.setData('max_redemptions', e.target.value)
                            }
                        />
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="expires_at">Expires</Label>
                        <Input
                            id="expires_at"
                            type="date"
                            value={form.data.expires_at}
                            onChange={(e) =>
                                form.setData('expires_at', e.target.value)
                            }
                        />
                    </div>
                    <div className="sm:col-span-2 lg:col-span-6">
                        <Button type="submit" disabled={form.processing}>
                            Create coupon
                        </Button>
                    </div>
                </form>

                {coupons.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-border py-16 text-center">
                        <Tag className="size-6 text-muted-foreground" />
                        <p className="text-sm text-muted-foreground">
                            No coupons yet. Create one above.
                        </p>
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-2xl border border-border bg-card">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Code
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Discount
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Plan
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Uses
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Expires
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Status
                                    </th>
                                    <th className="px-4 py-3" />
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {coupons.map((c) => (
                                    <tr
                                        key={c.id}
                                        className="hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3 font-mono font-medium">
                                            {c.code}
                                        </td>
                                        <td className="px-4 py-3">{c.label}</td>
                                        <td className="px-4 py-3 text-muted-foreground capitalize">
                                            {c.plan_id ?? 'Any'}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground tabular-nums">
                                            {c.redeemed_count}
                                            {c.max_redemptions
                                                ? ` / ${c.max_redemptions}`
                                                : ''}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {c.expires_at ?? '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <button
                                                onClick={() => toggle(c)}
                                                className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                                    c.is_active
                                                        ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'
                                                        : 'bg-muted text-muted-foreground'
                                                }`}
                                            >
                                                {c.is_active ? 'Active' : 'Off'}
                                            </button>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                onClick={() => remove(c)}
                                            >
                                                <Trash2 className="size-4 text-destructive" />
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}
