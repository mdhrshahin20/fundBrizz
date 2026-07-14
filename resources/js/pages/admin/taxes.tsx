import { Head, router, useForm } from '@inertiajs/react';
import { Percent, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, store, stripe } from '@/routes/admin/taxes';

type Rate = {
    id: number;
    name: string;
    country: string | null;
    type: string;
    percent: number;
    reverse_charge: boolean;
    is_active: boolean;
};

type Props = {
    rates: Rate[];
    stripeTax: boolean;
};

export default function AdminTaxes({ rates, stripeTax }: Props) {
    const form = useForm({
        name: '',
        country: '',
        type: 'vat',
        percent: '',
        reverse_charge: false as boolean,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(store().url, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <>
            <Head title="Taxes" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Taxes
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Tax rates applied to subscription invoices.
                    </p>
                </div>

                {/* Stripe Tax toggle */}
                <label className="flex items-start justify-between gap-4 rounded-2xl border border-border bg-card p-5 shadow-sm">
                    <span>
                        <span className="text-sm font-medium">
                            Use Stripe Tax
                        </span>
                        <span className="mt-1 block text-xs text-muted-foreground">
                            Let Stripe calculate tax automatically. When off,
                            your configured rates below apply.
                        </span>
                    </span>
                    <button
                        type="button"
                        onClick={() =>
                            router.put(
                                stripe().url,
                                { enabled: !stripeTax },
                                { preserveScroll: true },
                            )
                        }
                        className={`relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center rounded-full transition ${
                            stripeTax ? 'bg-emerald-600' : 'bg-muted'
                        }`}
                    >
                        <span
                            className={`inline-block size-5 rounded-full bg-white shadow transition ${
                                stripeTax ? 'translate-x-5' : 'translate-x-0.5'
                            }`}
                        />
                    </button>
                </label>

                {/* Add rate */}
                <form
                    onSubmit={submit}
                    className="grid gap-4 rounded-2xl border border-border bg-card p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-5"
                >
                    <div className="grid gap-1.5">
                        <Label htmlFor="name">Name</Label>
                        <Input
                            id="name"
                            placeholder="UK VAT"
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                        />
                        <InputError message={form.errors.name} />
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="country">Country</Label>
                        <Input
                            id="country"
                            maxLength={2}
                            placeholder="GB"
                            className="uppercase"
                            value={form.data.country}
                            onChange={(e) =>
                                form.setData('country', e.target.value)
                            }
                        />
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="type">Type</Label>
                        <select
                            id="type"
                            className="h-9 rounded-md border border-input bg-transparent px-2 text-sm uppercase"
                            value={form.data.type}
                            onChange={(e) =>
                                form.setData('type', e.target.value)
                            }
                        >
                            <option value="vat">VAT</option>
                            <option value="gst">GST</option>
                            <option value="sales">Sales</option>
                        </select>
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="percent">Rate (%)</Label>
                        <Input
                            id="percent"
                            type="number"
                            step="0.01"
                            min={0}
                            max={100}
                            value={form.data.percent}
                            onChange={(e) =>
                                form.setData('percent', e.target.value)
                            }
                        />
                        <InputError message={form.errors.percent} />
                    </div>
                    <div className="flex items-end gap-3">
                        <label className="flex items-center gap-2 text-xs text-muted-foreground">
                            <input
                                type="checkbox"
                                checked={form.data.reverse_charge}
                                onChange={(e) =>
                                    form.setData(
                                        'reverse_charge',
                                        e.target.checked,
                                    )
                                }
                            />
                            Reverse charge
                        </label>
                    </div>
                    <div className="lg:col-span-5">
                        <Button type="submit" disabled={form.processing}>
                            Add rate
                        </Button>
                    </div>
                </form>

                {rates.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-border py-12 text-center">
                        <Percent className="size-6 text-muted-foreground" />
                        <p className="text-sm text-muted-foreground">
                            No tax rates configured.
                        </p>
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-2xl border border-border bg-card">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Name
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Country
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Type
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Rate
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Reverse charge
                                    </th>
                                    <th className="px-4 py-3" />
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {rates.map((r) => (
                                    <tr
                                        key={r.id}
                                        className="hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            {r.name}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {r.country ?? 'Default'}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground uppercase">
                                            {r.type}
                                        </td>
                                        <td className="px-4 py-3 tabular-nums">
                                            {r.percent}%
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {r.reverse_charge ? 'Yes' : 'No'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                onClick={() =>
                                                    router.delete(
                                                        destroy(r.id).url,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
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
