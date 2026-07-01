import { Head } from '@inertiajs/react';
import { Building2, CreditCard, Ban, Clock } from 'lucide-react';

type Props = {
    metrics: {
        tenants: number;
        active_subscriptions: number;
        on_trial: number;
        suspended: number;
    };
    recentTenants: Array<{
        id: string;
        name: string;
        hostname: string;
        created_at: string | null;
    }>;
};

export default function AdminDashboard({ metrics, recentTenants }: Props) {
    const cards = [
        { label: 'Workspaces', value: metrics.tenants, icon: Building2 },
        {
            label: 'Active subscriptions',
            value: metrics.active_subscriptions,
            icon: CreditCard,
        },
        { label: 'On trial', value: metrics.on_trial, icon: Clock },
        { label: 'Suspended', value: metrics.suspended, icon: Ban },
    ];

    return (
        <>
            <Head title="Admin" />

            <div className="flex flex-col gap-8">
                <h1 className="text-2xl font-semibold">Platform overview</h1>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {cards.map((card) => (
                        <div
                            key={card.label}
                            className="rounded-xl border border-border p-5"
                        >
                            <div className="flex items-center gap-2 text-muted-foreground">
                                <card.icon className="size-4" />
                                <span className="text-sm">{card.label}</span>
                            </div>
                            <div className="mt-2 text-3xl font-semibold">
                                {card.value}
                            </div>
                        </div>
                    ))}
                </div>

                <div>
                    <h2 className="mb-3 font-medium">Recent workspaces</h2>
                    <div className="overflow-hidden rounded-xl border border-border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">Name</th>
                                    <th className="px-4 py-3 font-medium">URL</th>
                                    <th className="px-4 py-3 font-medium">
                                        Created
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {recentTenants.map((tenant) => (
                                    <tr key={tenant.id}>
                                        <td className="px-4 py-3 font-medium">
                                            {tenant.name}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {tenant.hostname}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {tenant.created_at ?? '—'}
                                        </td>
                                    </tr>
                                ))}
                                {recentTenants.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={3}
                                            className="px-4 py-8 text-center text-muted-foreground"
                                        >
                                            No workspaces yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </>
    );
}
