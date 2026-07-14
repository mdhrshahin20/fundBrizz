import { Head, Link, useForm } from '@inertiajs/react';
import { Mail, Upload } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { email, logo, update } from '@/routes/admin/settings';

type Props = {
    settings: Record<string, string>;
    logoUrl: string | null;
    currencies: Record<string, string>;
    timezones: string[];
};

const selectClass =
    'h-9 rounded-md border border-input bg-transparent px-2 text-sm';
const TRIAL_PRESETS = ['7', '14', '30'];

export default function AdminSettings({
    settings,
    logoUrl,
    currencies,
    timezones,
}: Props) {
    const form = useForm({
        platform_name: settings.platform_name ?? '',
        support_email: settings.support_email ?? '',
        default_currency: (settings.default_currency ?? 'usd').toUpperCase(),
        default_timezone: settings.default_timezone ?? 'UTC',
        default_trial_days: settings.default_trial_days ?? '14',
        trial_reminder_days: settings.trial_reminder_days ?? '3,1',
        invoice_prefix: settings.invoice_prefix ?? 'INV',
        google_analytics_id: settings.google_analytics_id ?? '',
        facebook_pixel_id: settings.facebook_pixel_id ?? '',
        maintenance_mode: settings.maintenance_mode === '1' ? '1' : '0',
    });

    const logoForm = useForm<{ logo: File | null }>({ logo: null });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.put(update().url, { preserveScroll: true });
    };

    const uploadLogo = (e: React.FormEvent) => {
        e.preventDefault();
        logoForm.post(logo().url, {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => logoForm.reset(),
        });
    };

    const maintenanceOn = form.data.maintenance_mode === '1';

    return (
        <>
            <Head title="Global settings" />

            <div className="flex flex-col gap-6">
                <div className="flex items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Global settings
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Platform-wide branding, regional defaults,
                            analytics, and maintenance.
                        </p>
                    </div>
                    <Link href={email()}>
                        <Button variant="outline" size="sm">
                            <Mail className="size-4" />
                            Email settings
                        </Button>
                    </Link>
                </div>

                {/* Logo */}
                <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <div>
                        <h2 className="text-sm font-medium">Platform logo</h2>
                        <p className="text-xs text-muted-foreground">
                            PNG, JPG, SVG or WebP, up to 2 MB.
                        </p>
                    </div>
                    <form
                        onSubmit={uploadLogo}
                        className="flex flex-wrap items-center gap-4"
                    >
                        <div className="flex size-16 items-center justify-center overflow-hidden rounded-xl border border-border bg-muted">
                            {logoUrl ? (
                                <img
                                    src={logoUrl}
                                    alt="Platform logo"
                                    className="size-full object-contain"
                                />
                            ) : (
                                <Upload className="size-5 text-muted-foreground" />
                            )}
                        </div>
                        <Input
                            type="file"
                            accept="image/png,image/jpeg,image/svg+xml,image/webp"
                            className="max-w-xs"
                            onChange={(e) =>
                                logoForm.setData(
                                    'logo',
                                    e.target.files?.[0] ?? null,
                                )
                            }
                        />
                        <Button
                            type="submit"
                            size="sm"
                            disabled={
                                !logoForm.data.logo || logoForm.processing
                            }
                        >
                            Upload
                        </Button>
                    </form>
                    <InputError message={logoForm.errors.logo} />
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
                                    form.setData(
                                        'platform_name',
                                        e.target.value,
                                    )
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
                                    form.setData(
                                        'support_email',
                                        e.target.value,
                                    )
                                }
                            />
                            <InputError message={form.errors.support_email} />
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <Label htmlFor="default_currency">
                                Default currency
                            </Label>
                            <select
                                id="default_currency"
                                className={selectClass}
                                value={form.data.default_currency}
                                onChange={(e) =>
                                    form.setData(
                                        'default_currency',
                                        e.target.value,
                                    )
                                }
                            >
                                {Object.entries(currencies).map(
                                    ([code, label]) => (
                                        <option key={code} value={code}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </select>
                            <InputError
                                message={form.errors.default_currency}
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="default_timezone">
                                Default timezone
                            </Label>
                            <select
                                id="default_timezone"
                                className={selectClass}
                                value={form.data.default_timezone}
                                onChange={(e) =>
                                    form.setData(
                                        'default_timezone',
                                        e.target.value,
                                    )
                                }
                            >
                                {timezones.map((tz) => (
                                    <option key={tz} value={tz}>
                                        {tz}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={form.errors.default_timezone}
                            />
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-3">
                        <div className="grid gap-1.5">
                            <Label htmlFor="default_trial_days">
                                Trial days
                            </Label>
                            <div className="flex items-center gap-2">
                                <Input
                                    id="default_trial_days"
                                    type="number"
                                    min={0}
                                    max={365}
                                    className="w-20"
                                    value={form.data.default_trial_days}
                                    onChange={(e) =>
                                        form.setData(
                                            'default_trial_days',
                                            e.target.value,
                                        )
                                    }
                                />
                                <div className="flex gap-1">
                                    {TRIAL_PRESETS.map((preset) => (
                                        <button
                                            key={preset}
                                            type="button"
                                            onClick={() =>
                                                form.setData(
                                                    'default_trial_days',
                                                    preset,
                                                )
                                            }
                                            className={`rounded-md px-2 py-1 text-xs font-medium transition ${
                                                form.data.default_trial_days ===
                                                preset
                                                    ? 'bg-foreground text-background'
                                                    : 'bg-muted text-muted-foreground hover:text-foreground'
                                            }`}
                                        >
                                            {preset}d
                                        </button>
                                    ))}
                                </div>
                            </div>
                            <InputError
                                message={form.errors.default_trial_days}
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="trial_reminder_days">
                                Trial reminders
                            </Label>
                            <Input
                                id="trial_reminder_days"
                                placeholder="3,1"
                                value={form.data.trial_reminder_days}
                                onChange={(e) =>
                                    form.setData(
                                        'trial_reminder_days',
                                        e.target.value,
                                    )
                                }
                            />
                            <InputError
                                message={form.errors.trial_reminder_days}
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

                    {/* Analytics */}
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <Label htmlFor="google_analytics_id">
                                Google Analytics ID
                            </Label>
                            <Input
                                id="google_analytics_id"
                                placeholder="G-XXXXXXXXXX"
                                value={form.data.google_analytics_id}
                                onChange={(e) =>
                                    form.setData(
                                        'google_analytics_id',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="facebook_pixel_id">
                                Facebook Pixel ID
                            </Label>
                            <Input
                                id="facebook_pixel_id"
                                placeholder="0000000000"
                                value={form.data.facebook_pixel_id}
                                onChange={(e) =>
                                    form.setData(
                                        'facebook_pixel_id',
                                        e.target.value,
                                    )
                                }
                            />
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
