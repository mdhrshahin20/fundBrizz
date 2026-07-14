import { Head, Link, router } from '@inertiajs/react';
import { Copy, Pencil, Plus, Trash2 } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, destroy, duplicate, edit, toggle } from '@/routes/admin/plans';

type Plan = {
    id: string;
    name: string;
    price: number;
    currency: string;
    interval: string;
    monthly_price: number | null;
    yearly_price: number | null;
    lifetime_price: number | null;
    is_active: boolean;
    is_popular: boolean;
    is_recommended: boolean;
    tenants_count: number;
};

type Props = {
    plans: Plan[];
};

const money = (cents: number, currency: string) =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency.toUpperCase(),
    }).format(cents / 100);

const periodPrices = (plan: Plan) => {
    const parts: string[] = [];

    if (plan.monthly_price !== null) {
        parts.push(`${money(plan.monthly_price, plan.currency)}/mo`);
    }

    if (plan.yearly_price !== null) {
        parts.push(`${money(plan.yearly_price, plan.currency)}/yr`);
    }

    if (plan.lifetime_price !== null) {
        parts.push(`${money(plan.lifetime_price, plan.currency)} lifetime`);
    }

    return parts;
};

export default function AdminPlans({ plans }: Props) {
    const remove = (plan: Plan) => {
        if (plan.tenants_count > 0) {
            alert(
                `${plan.name} has ${plan.tenants_count} workspace(s) on it. Deactivate it instead of deleting.`,
            );

            return;
        }

        if (confirm(`Delete the ${plan.name} plan?`)) {
            router.delete(destroy(plan.id).url, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Plans" />

            <div className="flex flex-col gap-6">
                <div className="flex items-center justify-between">
                    <h1 className="text-2xl font-semibold">Plans</h1>
                    <Link href={create()}>
                        <Button size="sm">
                            <Plus className="size-4" />
                            New plan
                        </Button>
                    </Link>
                </div>

                <div className="overflow-hidden rounded-xl border border-border bg-card">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 font-medium">Plan</th>
                                <th className="px-4 py-3 font-medium">Price</th>
                                <th className="px-4 py-3 font-medium">
                                    Workspaces
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {plans.map((plan) => (
                                <tr key={plan.id}>
                                    <td className="px-4 py-3">
                                        <div className="flex items-center gap-2">
                                            <span className="font-medium">
                                                {plan.name}
                                            </span>
                                            {plan.is_popular && (
                                                <Badge variant="secondary">
                                                    Popular
                                                </Badge>
                                            )}
                                            {plan.is_recommended && (
                                                <Badge className="bg-emerald-600 hover:bg-emerald-600">
                                                    Recommended
                                                </Badge>
                                            )}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {plan.id}
                                        </div>
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex flex-col text-xs">
                                            {periodPrices(plan).map((p) => (
                                                <span key={p}>{p}</span>
                                            ))}
                                        </div>
                                    </td>
                                    <td className="px-4 py-3 text-muted-foreground">
                                        {plan.tenants_count}
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex flex-wrap gap-1">
                                            {plan.is_active ? (
                                                <Badge>Active</Badge>
                                            ) : (
                                                <Badge variant="outline">
                                                    Inactive
                                                </Badge>
                                            )}
                                        </div>
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex items-center justify-end gap-2">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={() =>
                                                    router.post(
                                                        toggle(plan.id).url,
                                                        {},
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                {plan.is_active
                                                    ? 'Deactivate'
                                                    : 'Activate'}
                                            </Button>
                                            <Link href={edit(plan.id)}>
                                                <Button
                                                    variant="outline"
                                                    size="icon"
                                                    title="Edit plan"
                                                >
                                                    <Pencil className="size-4" />
                                                </Button>
                                            </Link>
                                            <Button
                                                variant="outline"
                                                size="icon"
                                                title="Duplicate plan"
                                                onClick={() =>
                                                    router.post(
                                                        duplicate(plan.id).url,
                                                    )
                                                }
                                            >
                                                <Copy className="size-4" />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                title="Delete plan"
                                                onClick={() => remove(plan)}
                                            >
                                                <Trash2 className="size-4 text-destructive" />
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {plans.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-4 py-8 text-center text-muted-foreground"
                                    >
                                        No plans yet. Create your first one.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}
