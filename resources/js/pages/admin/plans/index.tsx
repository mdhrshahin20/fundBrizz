import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, destroy, edit, toggle } from '@/routes/admin/plans';

type Plan = {
    id: string;
    name: string;
    price: number;
    currency: string;
    interval: string;
    is_active: boolean;
    purchasable: boolean;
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

                <div className="overflow-hidden rounded-xl border border-border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 font-medium">Plan</th>
                                <th className="px-4 py-3 font-medium">Price</th>
                                <th className="px-4 py-3 font-medium">
                                    Workspaces
                                </th>
                                <th className="px-4 py-3 font-medium">Status</th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {plans.map((plan) => (
                                <tr key={plan.id}>
                                    <td className="px-4 py-3">
                                        <div className="font-medium">
                                            {plan.name}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {plan.id}
                                        </div>
                                    </td>
                                    <td className="px-4 py-3">
                                        {money(plan.price, plan.currency)}
                                        <span className="text-muted-foreground">
                                            {' '}
                                            / {plan.interval}
                                        </span>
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
                                            {!plan.purchasable && (
                                                <Badge variant="secondary">
                                                    No Stripe price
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
                                                        { preserveScroll: true },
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
