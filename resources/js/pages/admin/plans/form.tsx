import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store, update } from '@/routes/admin/plans';

type CatalogueItem = { key: string; label: string };

type Catalogue = {
    flags: CatalogueItem[];
    limits: CatalogueItem[];
    permissions: CatalogueItem[];
};

type ExistingPlan = {
    id: string;
    name: string;
    description: string | null;
    price: number;
    currency: string;
    interval: string;
    stripe_price_id: string | null;
    trial_days: number;
    features: string[];
    flags: Record<string, boolean>;
    limits: Record<string, number | null>;
    permissions: string[];
    is_active: boolean;
    sort_order: number;
};

type Props = {
    plan: ExistingPlan | null;
    catalogue: Catalogue;
};

const selectClass =
    'h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring';

export default function PlanForm({ plan, catalogue }: Props) {
    const editing = plan !== null;

    const form = useForm({
        name: plan?.name ?? '',
        description: plan?.description ?? '',
        price: plan ? String(plan.price) : '0',
        currency: plan?.currency ?? 'usd',
        interval: plan?.interval ?? 'month',
        stripe_price_id: plan?.stripe_price_id ?? '',
        trial_days: plan ? String(plan.trial_days) : '14',
        features: (plan?.features ?? []).join('\n'),
        flags: catalogue.flags.reduce<Record<string, boolean>>((acc, f) => {
            acc[f.key] = plan?.flags?.[f.key] ?? false;
            return acc;
        }, {}),
        limits: catalogue.limits.reduce<Record<string, string>>((acc, l) => {
            const value = plan?.limits?.[l.key];
            acc[l.key] = value === null || value === undefined ? '' : String(value);
            return acc;
        }, {}),
        permissions: plan?.permissions ?? catalogue.permissions.map((p) => p.key),
        is_active: plan?.is_active ?? true,
        sort_order: plan ? String(plan.sort_order) : '0',
    });

    const { data, setData, errors, processing } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        form.transform((current) => ({
            ...current,
            features: (current.features as string)
                .split('\n')
                .map((line) => line.trim())
                .filter(Boolean),
        }));

        if (editing && plan) {
            form.put(update(plan.id).url);
        } else {
            form.post(store().url);
        }
    };

    const togglePermission = (key: string) => {
        setData(
            'permissions',
            data.permissions.includes(key)
                ? data.permissions.filter((p) => p !== key)
                : [...data.permissions, key],
        );
    };

    return (
        <>
            <Head title={editing ? `Edit ${plan?.name}` : 'New plan'} />

            <div className="mx-auto flex max-w-2xl flex-col gap-6">
                <Link
                    href={index()}
                    className="flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    Back to plans
                </Link>

                <h1 className="text-2xl font-semibold">
                    {editing ? `Edit ${plan?.name}` : 'New plan'}
                </h1>

                <form onSubmit={submit} className="flex flex-col gap-8">
                    {/* Basics */}
                    <section className="flex flex-col gap-4 rounded-xl border border-border p-5">
                        <h2 className="font-medium">Details</h2>

                        <div className="grid gap-2">
                            <Label htmlFor="name">Name</Label>
                            <Input
                                id="name"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                            />
                            <InputError message={errors.name} />
                            {editing && (
                                <p className="text-xs text-muted-foreground">
                                    Slug{' '}
                                    <code className="font-mono">{plan?.id}</code>{' '}
                                    can't be changed.
                                </p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="description">Description</Label>
                            <textarea
                                id="description"
                                className={`${selectClass} h-20 py-2`}
                                value={data.description}
                                onChange={(e) =>
                                    setData('description', e.target.value)
                                }
                            />
                            <InputError message={errors.description} />
                        </div>

                        <div className="grid grid-cols-2 gap-4">
                            <div className="grid gap-2">
                                <Label htmlFor="price">Price (major units)</Label>
                                <Input
                                    id="price"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    value={data.price}
                                    onChange={(e) =>
                                        setData('price', e.target.value)
                                    }
                                />
                                <InputError message={errors.price} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="currency">Currency</Label>
                                <Input
                                    id="currency"
                                    maxLength={3}
                                    value={data.currency}
                                    onChange={(e) =>
                                        setData('currency', e.target.value)
                                    }
                                />
                                <InputError message={errors.currency} />
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-4">
                            <div className="grid gap-2">
                                <Label htmlFor="interval">Billing interval</Label>
                                <select
                                    id="interval"
                                    className={selectClass}
                                    value={data.interval}
                                    onChange={(e) =>
                                        setData('interval', e.target.value)
                                    }
                                >
                                    <option value="month">Monthly</option>
                                    <option value="year">Yearly</option>
                                </select>
                                <InputError message={errors.interval} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="trial_days">Trial days</Label>
                                <Input
                                    id="trial_days"
                                    type="number"
                                    min="0"
                                    value={data.trial_days}
                                    onChange={(e) =>
                                        setData('trial_days', e.target.value)
                                    }
                                />
                                <InputError message={errors.trial_days} />
                            </div>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="stripe_price_id">
                                Stripe price ID
                            </Label>
                            <Input
                                id="stripe_price_id"
                                placeholder="price_..."
                                value={data.stripe_price_id}
                                onChange={(e) =>
                                    setData('stripe_price_id', e.target.value)
                                }
                            />
                            <InputError message={errors.stripe_price_id} />
                            <p className="text-xs text-muted-foreground">
                                Leave blank to show the plan without allowing
                                checkout.
                            </p>
                        </div>

                        <div className="grid grid-cols-2 gap-4">
                            <div className="grid gap-2">
                                <Label htmlFor="sort_order">Sort order</Label>
                                <Input
                                    id="sort_order"
                                    type="number"
                                    min="0"
                                    value={data.sort_order}
                                    onChange={(e) =>
                                        setData('sort_order', e.target.value)
                                    }
                                />
                                <InputError message={errors.sort_order} />
                            </div>
                            <label className="mt-6 flex items-center gap-2 text-sm">
                                <Checkbox
                                    checked={data.is_active}
                                    onCheckedChange={(checked) =>
                                        setData('is_active', checked === true)
                                    }
                                />
                                Active (visible for checkout)
                            </label>
                        </div>
                    </section>

                    {/* Marketing features */}
                    <section className="flex flex-col gap-4 rounded-xl border border-border p-5">
                        <div>
                            <h2 className="font-medium">Marketing features</h2>
                            <p className="text-sm text-muted-foreground">
                                One bullet per line — shown on the pricing page.
                            </p>
                        </div>
                        <textarea
                            className={`${selectClass} h-28 py-2`}
                            value={data.features}
                            onChange={(e) => setData('features', e.target.value)}
                            placeholder={'Up to 25 members\n50 GB storage'}
                        />
                    </section>

                    {/* Entitlements */}
                    <section className="flex flex-col gap-5 rounded-xl border border-border p-5">
                        <div>
                            <h2 className="font-medium">Entitlements</h2>
                            <p className="text-sm text-muted-foreground">
                                What tenants on this plan can actually do.
                            </p>
                        </div>

                        <div className="flex flex-col gap-3">
                            <h3 className="text-sm font-medium">Feature flags</h3>
                            {catalogue.flags.map((flag) => (
                                <label
                                    key={flag.key}
                                    className="flex items-center gap-2 text-sm"
                                >
                                    <Checkbox
                                        checked={data.flags[flag.key] ?? false}
                                        onCheckedChange={(checked) =>
                                            setData('flags', {
                                                ...data.flags,
                                                [flag.key]: checked === true,
                                            })
                                        }
                                    />
                                    {flag.label}
                                </label>
                            ))}
                        </div>

                        <div className="flex flex-col gap-3">
                            <h3 className="text-sm font-medium">Usage limits</h3>
                            <p className="text-xs text-muted-foreground">
                                Leave blank for unlimited.
                            </p>
                            <div className="grid grid-cols-2 gap-4">
                                {catalogue.limits.map((limit) => (
                                    <div key={limit.key} className="grid gap-2">
                                        <Label htmlFor={`limit-${limit.key}`}>
                                            {limit.label}
                                        </Label>
                                        <Input
                                            id={`limit-${limit.key}`}
                                            type="number"
                                            min="0"
                                            placeholder="Unlimited"
                                            value={data.limits[limit.key] ?? ''}
                                            onChange={(e) =>
                                                setData('limits', {
                                                    ...data.limits,
                                                    [limit.key]: e.target.value,
                                                })
                                            }
                                        />
                                    </div>
                                ))}
                            </div>
                        </div>

                        <div className="flex flex-col gap-3">
                            <h3 className="text-sm font-medium">
                                Plan-gated permissions
                            </h3>
                            <p className="text-xs text-muted-foreground">
                                A permission works only if the member's role AND
                                the plan both grant it.
                            </p>
                            {catalogue.permissions.map((permission) => (
                                <label
                                    key={permission.key}
                                    className="flex items-center gap-2 text-sm"
                                >
                                    <Checkbox
                                        checked={data.permissions.includes(
                                            permission.key,
                                        )}
                                        onCheckedChange={() =>
                                            togglePermission(permission.key)
                                        }
                                    />
                                    {permission.label}
                                </label>
                            ))}
                        </div>
                    </section>

                    <div className="flex items-center gap-3">
                        <Button type="submit" disabled={processing}>
                            {editing ? 'Save changes' : 'Create plan'}
                        </Button>
                        <Link href={index()}>
                            <Button type="button" variant="ghost">
                                Cancel
                            </Button>
                        </Link>
                    </div>
                </form>
            </div>
        </>
    );
}
