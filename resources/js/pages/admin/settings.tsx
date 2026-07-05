import { Head, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { update } from '@/routes/admin/settings';

type Props = {
    settings: Record<string, string>;
};

export default function AdminSettings({ settings }: Props) {
    const form = useForm({
        platform_name: settings.platform_name ?? '',
        support_email: settings.support_email ?? '',
        default_currency: settings.default_currency ?? 'usd',
        default_trial_days: settings.default_trial_days ?? '14',
        invoice_prefix: settings.invoice_prefix ?? 'INV',
        maintenance_mode: settings.maintenance_mode === '1' ? '1' : '0',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.put(update().url, { preserveScroll: true });
    };

    const maintenanceOn = form.data.maintenance_mode === '1';

    return (
        <>
            <Head title="Global settings" />

            <div className="mx-auto flex max-w-2xl flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Global settings
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Platform-wide branding, billing defaults, and maintenance.
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="flex flex-col gap-6 rounded-2xl border border-border bg-card p-6 shadow-sm"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <Label htmlFor="platform_name">Platform name</Label>
                            <Input
                                id="platform_name"
                                value={form.data.platform_name}
                                onChange={(e) =>
                                    form.setData('platform_name', e.target.value)
                                }
                            />
                            <InputError message={form.errors.platform_name} />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="support_email">Support email</Label>
                            <Input
                                id="support_email"
                                type="email"
                                value={form.data.support_email}
                                onChange={(e) =>
                                    form.setData('support_email', e.target.value)
                                }
                            />
                            <InputError message={form.errors.support_email} />
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-3">
                        <div className="grid gap-1.5">
                            <Label htmlFor="default_currency">
                                Default currency
                            </Label>
                            <Input
                                id="default_currency"
                                maxLength={3}
                                className="uppercase"
                                value={form.data.default_currency}
                                onChange={(e) =>
                                    form.setData(
                                        'default_currency',
                                        e.target.value,
                                    )
                                }
                            />
                            <InputError message={form.errors.default_currency} />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="default_trial_days">
                                Trial days
                            </Label>
                            <Input
                                id="default_trial_days"
                                type="number"
                                min={0}
                                max={365}
                                value={form.data.default_trial_days}
                                onChange={(e) =>
                                    form.setData(
                                        'default_trial_days',
                                        e.target.value,
                                    )
                                }
                            />
                            <InputError
                                message={form.errors.default_trial_days}
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="invoice_prefix">
                                Invoice prefix
                            </Label>
                            <Input
                                id="invoice_prefix"
                                value={form.data.invoice_prefix}
                                onChange={(e) =>
                                    form.setData(
                                        'invoice_prefix',
                                        e.target.value,
                                    )
                                }
                            />
                            <InputError message={form.errors.invoice_prefix} />
                        </div>
                    </div>

                    <label className="flex items-start justify-between gap-4 rounded-xl border border-border p-4">
                        <span>
                            <span className="text-sm font-medium">
                                Maintenance mode
                            </span>
                            <span className="mt-1 block text-xs text-muted-foreground">
                                Show a maintenance page to tenants and visitors.
                                Super-admins keep full access.
                            </span>
                        </span>
                        <button
                            type="button"
                            onClick={() =>
                                form.setData(
                                    'maintenance_mode',
                                    maintenanceOn ? '0' : '1',
                                )
                            }
                            className={`relative mt-0.5 inline-flex h-6 w-11 shrink-0 items-center rounded-full transition ${
                                maintenanceOn ? 'bg-emerald-600' : 'bg-muted'
                            }`}
                        >
                            <span
                                className={`inline-block size-5 rounded-full bg-white shadow transition ${
                                    maintenanceOn
                                        ? 'translate-x-5'
                                        : 'translate-x-0.5'
                                }`}
                            />
                        </button>
                    </label>

                    <div>
                        <Button type="submit" disabled={form.processing}>
                            Save settings
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}
