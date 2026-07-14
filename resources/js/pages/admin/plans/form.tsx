import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store, update } from '@/routes/admin/plans';

type CatalogueItem = { key: string; label: string };
type LimitItem = CatalogueItem & { unit: string };

type Catalogue = {
    flags: CatalogueItem[];
    limits: LimitItem[];
    permissions: CatalogueItem[];
};

type ExistingPlan = {
    id: string;
    name: string;
    description: string | null;
    monthly_price: number | null;
    yearly_price: number | null;
    lifetime_price: number | null;
    currency: string;
    trial_days: number;
    features: string[];
    flags: Record<string, boolean>;
    limits: Record<string, number | null>;
    permissions: string[];
    is_active: boolean;
    is_popular: boolean;
    is_recommended: boolean;
    sort_order: number;
};

type Props = {
    plan: ExistingPlan | null;
    catalogue: Catalogue;
};

const selectClass =
    'h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring';

const priceOrEmpty = (v: number | null | undefined) =>
    v === null || v === undefined ? '' : String(v);

export default function PlanForm({ plan, catalogue }: Props) {
    const editing = plan !== null;

    const form = useForm({
        name: plan?.name ?? '',
        description: plan?.description ?? '',
        monthly_price: priceOrEmpty(plan?.monthly_price),
        yearly_price: priceOrEmpty(plan?.yearly_price),
        lifetime_price: priceOrEmpty(plan?.lifetime_price),
        currency: plan?.currency ?? 'usd',
        trial_days: plan ? String(plan.trial_days) : '14',
        features: (plan?.features ?? []).join('\n'),
        flags: catalogue.flags.reduce<Record<string, boolean>>((acc, f) => {
            acc[f.key] = plan?.flags?.[f.key] ?? false;

            return acc;
        }, {}),
        limits: catalogue.limits.reduce<Record<string, string>>((acc, l) => {
            const value = plan?.limits?.[l.key];
            acc[l.key] =
                value === null || value === undefined ? '' : String(value);

            return acc;
        }, {}),
        permissions:
            plan?.permissions ?? catalogue.permissions.map((p) => p.key),
        is_active: plan?.is_active ?? true,
        is_popular: plan?.is_popular ?? false,
        is_recommended: plan?.is_recommended ?? false,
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

            <div className="flex flex-col gap-6">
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
                    {/* Details */}
                    <section className="flex flex-col gap-4 rounded-xl border border-border p-5">
                        <h2 className="font-medium">Details</h2>

                        <div className="grid gap-2">
                            <Label htmlFor="name">Name</Label>
                            <Input
                                id="name"
                                value={data.name}
                                onChange={(e) =>
                                    setData('name', e.target.value)
                                }
                            />
                            <InputError message={errors.name} />
                            {editing && (
                                <p className="text-xs text-muted-foreground">
                                    Slug{' '}
                                    <code className="font-mono">
                                        {plan?.id}
                                    </code>{' '}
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

                        <div className="flex flex-wrap gap-6">
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    checked={data.is_popular}
                                    onCheckedChange={(checked) =>
                                        setData('is_popular', checked === true)
                                    }
                                />
                                Popular badge
                            </label>
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    checked={data.is_recommended}
                                    onCheckedChange={(checked) =>
                                        setData(
                                            'is_recommended',
                                            checked === true,
                                        )
                                    }
                                />
                                Recommended badge
                            </label>
                        </div>
                    </section>

                    {/* Pricing */}
                    <section className="flex flex-col gap-4 rounded-xl border border-border p-5">
                        <div>
                            <h2 className="font-medium">Pricing</h2>
                            <p className="text-sm text-muted-foreground">
                                Set the periods you offer (major units). Leave a
                                field blank to not offer that period.
                            </p>
                        </div>
                        <div className="grid grid-cols-3 gap-4">
                            <div className="grid gap-2">
                                <Label htmlFor="monthly_price">Monthly</Label>
                                <Input
                                    id="monthly_price"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    placeholder="—"
                                    value={data.monthly_price}
                                    onChange={(e) =>
                                        setData('monthly_price', e.target.value)
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="yearly_price">Yearly</Label>
                                <Input
                                    id="yearly_price"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    placeholder="—"
                                    value={data.yearly_price}
                                    onChange={(e) =>
                                        setData('yearly_price', e.target.value)
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="lifetime_price">Lifetime</Label>
                                <Input
                                    id="lifetime_price"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    placeholder="—"
                                    value={data.lifetime_price}
                                    onChange={(e) =>
                                        setData(
                                            'lifetime_price',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>
                        <InputError message={errors.monthly_price} />
                        <div className="rounded-lg border border-border bg-muted/30 p-3 text-xs text-muted-foreground">
                            Prices are managed here. The matching gateway
                            product & price are created automatically
                            (Stripe/Paddle) the first time a period is purchased
                            — no price IDs to copy.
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
                            onChange={(e) =>
                                setData('features', e.target.value)
                            }
                            placeholder={'Up to 25 members\n50 GB storage'}
                        />
                    </section>

                    {/* Limits */}
                    <section className="flex flex-col gap-4 rounded-xl border border-border p-5">
                        <div>
                            <h2 className="font-medium">Usage limits</h2>
                            <p className="text-sm text-muted-foreground">
                                Leave blank for unlimited.
                            </p>
                        </div>
                        <div className="grid grid-cols-2 gap-4 sm:grid-cols-3">
                            {catalogue.limits.map((limit) => (
                                <div key={limit.key} className="grid gap-2">
                                    <Label htmlFor={`limit-${limit.key}`}>
                                        {limit.label}
                                        {limit.unit && (
                                            <span className="ml-1 text-xs text-muted-foreground">
                                                ({limit.unit})
                                            </span>
                                        )}
                                    </Label>
                                    <Input
                                        id={`limit-${limit.key}`}
                                        type="number"
                                        min="0"
                                        placeholder="∞"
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
                    </section>

                    {/* Feature flags + permissions */}
                    <section className="flex flex-col gap-5 rounded-xl border border-border p-5">
                        <div>
                            <h2 className="font-medium">
                                Features & permissions
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                What tenants on this plan can actually do.
                            </p>
                        </div>

                        <div className="flex flex-col gap-3">
                            <h3 className="text-sm font-medium">
                                Feature flags
                            </h3>
                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                {catalogue.flags.map((flag) => (
                                    <label
                                        key={flag.key}
                                        className="flex items-center gap-2 text-sm"
                                    >
                                        <Checkbox
                                            checked={
                                                data.flags[flag.key] ?? false
                                            }
                                            onCheckedChange={(checked) =>
                                                setData('flags', {
                                                    ...data.flags,
                                                    [flag.key]:
                                                        checked === true,
                                                })
                                            }
                                        />
                                        {flag.label}
                                    </label>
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
