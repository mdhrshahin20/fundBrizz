import { Head, router } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { update } from '@/routes/admin/notifications';

type Notification = {
    key: string;
    name: string;
    trigger: string;
    enabled: boolean;
};

type Props = {
    notifications: Notification[];
};

export default function AdminNotifications({ notifications }: Props) {
    const toggle = (n: Notification) => {
        router.put(
            update().url,
            { key: n.key, enabled: !n.enabled },
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Notifications" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Notifications
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Transactional emails the platform sends. Toggle any off.
                    </p>
                </div>

                <div className="overflow-hidden rounded-2xl border border-border bg-card">
                    <ul className="divide-y divide-border">
                        {notifications.map((n) => (
                            <li
                                key={n.key}
                                className="flex items-center justify-between gap-4 bg-card px-5 py-4"
                            >
                                <div className="flex items-center gap-3">
                                    <div className="flex size-9 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                        <Bell className="size-4" />
                                    </div>
                                    <div>
                                        <div className="text-sm font-medium">
                                            {n.name}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {n.trigger}
                                        </div>
                                    </div>
                                </div>
                                <button
                                    onClick={() => toggle(n)}
                                    className={`relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition ${
                                        n.enabled
                                            ? 'bg-emerald-600'
                                            : 'bg-muted'
                                    }`}
                                >
                                    <span
                                        className={`inline-block size-5 rounded-full bg-white shadow transition ${
                                            n.enabled
                                                ? 'translate-x-5'
                                                : 'translate-x-0.5'
                                        }`}
                                    />
                                </button>
                            </li>
                        ))}
                    </ul>
                </div>
            </div>
        </>
    );
}
