import { Head, useForm } from '@inertiajs/react';
import {
    Building2,
    Globe,
    HeartHandshake,
    Palette,
    Receipt,
    Trash2,
    Upload,
} from 'lucide-react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import {
    branding as brandingRoute,
    profile as profileRoute,
    receipts as receiptsRoute,
    regional as regionalRoute,
} from '@/routes/tenant/organization';

type Organization = {
    name: string;
    tagline: string | null;
    description: string | null;
    primary_color: string;
    logo_url: string | null;
    timezone: string;
    currency: string;
    hostname: string;
    receipts: {
        tax_id: string | null;
        statement: string | null;
        enabled: boolean;
    };
};

type Props = {
    canManage: boolean;
    organization: Organization;
    options: {
        currencies: Record<string, string>;
        timezones: string[];
    };
};

const controlClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring';

const TABS = [
    { key: 'profile', label: 'Profile', icon: Building2 },
    { key: 'branding', label: 'Branding', icon: Palette },
    { key: 'regional', label: 'Regional', icon: Globe },
    { key: 'receipts', label: 'Receipts', icon: Receipt },
] as const;

type TabKey = (typeof TABS)[number]['key'];

export default function Organization({
    canManage,
    organization,
    options,
}: Props) {
    const [tab, setTab] = useState<TabKey>('profile');

    return (
        <>
            <Head title="Organization settings" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Organization
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Manage your organization’s profile, branding, and
                        regional settings.
                    </p>
                </div>

                <div className="flex flex-col gap-6 md:flex-row">
                    {/* Tab rail */}
                    <nav className="flex gap-1 overflow-x-auto md:w-48 md:flex-col">
                        {TABS.map((t) => (
                            <button
                                key={t.key}
                                type="button"
                                onClick={() => setTab(t.key)}
                                className={cn(
                                    'flex items-center gap-2 rounded-md px-3 py-2 text-sm transition-colors',
                                    tab === t.key
                                        ? 'bg-muted font-medium text-foreground'
                                        : 'text-muted-foreground hover:bg-muted/60 hover:text-foreground',
                                )}
                            >
                                <t.icon className="size-4" />
                                {t.label}
                            </button>
                        ))}
                    </nav>

                    <div className="flex-1">
                        {tab === 'profile' && (
                            <ProfileTab
                                organization={organization}
                                canManage={canManage}
                            />
                        )}
                        {tab === 'branding' && (
                            <BrandingTab
                                organization={organization}
                                canManage={canManage}
                            />
                        )}
                        {tab === 'regional' && (
                            <RegionalTab
                                organization={organization}
                                options={options}
                                canManage={canManage}
                            />
                        )}
                        {tab === 'receipts' && (
                            <ReceiptsTab
                                organization={organization}
                                canManage={canManage}
                            />
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

function Card({ children }: { children: React.ReactNode }) {
    return (
        <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
            {children}
        </div>
    );
}

function ProfileTab({
    organization,
    canManage,
}: {
    organization: Organization;
    canManage: boolean;
}) {
    const form = useForm({
        name: organization.name,
        tagline: organization.tagline ?? '',
        description: organization.description ?? '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch(profileRoute().url, { preserveScroll: true });
    };

    return (
        <Card>
            <form onSubmit={submit} className="flex flex-col gap-4">
                <div className="grid gap-2">
                    <Label htmlFor="name">Organization name</Label>
                    <Input
                        id="name"
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                        disabled={!canManage}
                    />
                    <InputError message={form.errors.name} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="tagline">Tagline</Label>
                    <Input
                        id="tagline"
                        value={form.data.tagline}
                        onChange={(e) =>
                            form.setData('tagline', e.target.value)
                        }
                        placeholder="Clean water for every child."
                        disabled={!canManage}
                    />
                    <InputError message={form.errors.tagline} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="description">About</Label>
                    <textarea
                        id="description"
                        className={`${controlClass} h-28 py-2`}
                        value={form.data.description}
                        onChange={(e) =>
                            form.setData('description', e.target.value)
                        }
                        placeholder="Tell supporters who you are and what you do."
                        disabled={!canManage}
                    />
                    <InputError message={form.errors.description} />
                </div>
                {canManage && (
                    <Button
                        type="submit"
                        disabled={form.processing}
                        className="self-start"
                    >
                        Save profile
                    </Button>
                )}
            </form>
        </Card>
    );
}

function BrandingTab({
    organization,
    canManage,
}: {
    organization: Organization;
    canManage: boolean;
}) {
    const form = useForm<{
        primary_color: string;
        logo: File | null;
        remove_logo: boolean;
    }>({
        primary_color: organization.primary_color,
        logo: null,
        remove_logo: false,
    });
    const [preview, setPreview] = useState<string | null>(null);
    const inputRef = useRef<HTMLInputElement>(null);

    const pickLogo = (file: File | null) => {
        setPreview((prev) => {
            if (prev) {
URL.revokeObjectURL(prev);
}

            return file ? URL.createObjectURL(file) : null;
        });
        form.setData((d) => ({ ...d, logo: file, remove_logo: false }));
    };

    const removeLogo = () => {
        setPreview((prev) => {
            if (prev) {
URL.revokeObjectURL(prev);
}

            return null;
        });
        form.setData((d) => ({ ...d, logo: null, remove_logo: true }));

        if (inputRef.current) {
inputRef.current.value = '';
}
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch(brandingRoute().url, {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                setPreview(null);
                form.setData((d) => ({ ...d, logo: null, remove_logo: false }));
            },
        });
    };

    const color = form.data.primary_color;
    const logoSrc =
        preview ?? (form.data.remove_logo ? null : organization.logo_url);

    return (
        <div className="grid gap-6 lg:grid-cols-2">
            <Card>
                <form onSubmit={submit} className="flex flex-col gap-4">
                    <div className="grid gap-2">
                        <Label htmlFor="primary_color">Primary color</Label>
                        <div className="flex items-center gap-3">
                            <input
                                type="color"
                                aria-label="Primary color"
                                value={color}
                                onChange={(e) =>
                                    form.setData(
                                        'primary_color',
                                        e.target.value,
                                    )
                                }
                                disabled={!canManage}
                                className="size-10 shrink-0 cursor-pointer rounded-md border border-border bg-transparent"
                            />
                            <Input
                                id="primary_color"
                                value={color}
                                onChange={(e) =>
                                    form.setData(
                                        'primary_color',
                                        e.target.value,
                                    )
                                }
                                className="font-mono"
                                disabled={!canManage}
                            />
                        </div>
                        <InputError message={form.errors.primary_color} />
                    </div>
                    <div className="grid gap-2">
                        <Label>Logo</Label>
                        <div className="flex items-center gap-3">
                            <div className="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-muted/40">
                                {logoSrc ? (
                                    <img
                                        src={logoSrc}
                                        alt="Logo"
                                        className="size-full object-contain p-1"
                                    />
                                ) : (
                                    <span className="text-xs text-muted-foreground">
                                        None
                                    </span>
                                )}
                            </div>
                            {canManage && (
                                <div className="flex flex-col gap-1.5">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            inputRef.current?.click()
                                        }
                                    >
                                        <Upload className="size-4" />
                                        Upload logo
                                    </Button>
                                    {logoSrc && (
                                        <button
                                            type="button"
                                            onClick={removeLogo}
                                            className="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-destructive"
                                        >
                                            <Trash2 className="size-3.5" />
                                            Remove
                                        </button>
                                    )}
                                </div>
                            )}
                        </div>
                        <p className="text-xs text-muted-foreground">
                            PNG, SVG, JPG or WebP. Max 2MB.
                        </p>
                        <InputError message={form.errors.logo} />
                        <input
                            ref={inputRef}
                            type="file"
                            accept="image/*"
                            className="hidden"
                            onChange={(e) =>
                                pickLogo(e.target.files?.[0] ?? null)
                            }
                        />
                    </div>
                    {canManage && (
                        <Button
                            type="submit"
                            disabled={form.processing}
                            className="self-start"
                        >
                            Save branding
                        </Button>
                    )}
                </form>
            </Card>

            {/* Live preview */}
            <div className="flex flex-col gap-2">
                <span className="text-xs font-medium text-muted-foreground">
                    Live preview
                </span>
                <div className="overflow-hidden rounded-2xl border border-border bg-card shadow-sm">
                    <div className="h-2 w-full" style={{ background: color }} />
                    <div className="flex flex-col gap-4 p-5">
                        <div className="flex items-center gap-3">
                            {logoSrc ? (
                                <img
                                    src={logoSrc}
                                    alt=""
                                    className="size-9 rounded-md object-cover"
                                />
                            ) : (
                                <div
                                    className="flex size-9 items-center justify-center rounded-md text-sm font-semibold text-white"
                                    style={{ background: color }}
                                >
                                    {organization.name.charAt(0).toUpperCase()}
                                </div>
                            )}
                            <div className="text-sm font-semibold">
                                {organization.name}
                            </div>
                        </div>
                        <div>
                            <div className="text-base font-semibold">
                                Winter Appeal
                            </div>
                            <div className="mt-2 flex items-baseline justify-between text-sm">
                                <span className="font-semibold">$6,200</span>
                                <span className="text-muted-foreground">
                                    of $10,000
                                </span>
                            </div>
                            <div className="mt-1 h-2 w-full overflow-hidden rounded-full bg-muted">
                                <div
                                    className="h-full rounded-full"
                                    style={{ width: '62%', background: color }}
                                />
                            </div>
                        </div>
                        <button
                            type="button"
                            className="inline-flex h-9 items-center justify-center gap-2 rounded-md px-4 text-sm font-medium text-white"
                            style={{ background: color }}
                        >
                            <HeartHandshake className="size-4" />
                            Donate
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}

function RegionalTab({
    organization,
    options,
    canManage,
}: {
    organization: Organization;
    options: Props['options'];
    canManage: boolean;
}) {
    const form = useForm({
        timezone: organization.timezone,
        currency: organization.currency,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch(regionalRoute().url, { preserveScroll: true });
    };

    return (
        <Card>
            <form onSubmit={submit} className="flex flex-col gap-4">
                <div className="grid gap-2">
                    <Label htmlFor="currency">Currency</Label>
                    <select
                        id="currency"
                        className={controlClass}
                        value={form.data.currency}
                        onChange={(e) =>
                            form.setData('currency', e.target.value)
                        }
                        disabled={!canManage}
                    >
                        {Object.entries(options.currencies).map(
                            ([code, label]) => (
                                <option key={code} value={code}>
                                    {label}
                                </option>
                            ),
                        )}
                    </select>
                    <InputError message={form.errors.currency} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="timezone">Timezone</Label>
                    <select
                        id="timezone"
                        className={controlClass}
                        value={form.data.timezone}
                        onChange={(e) =>
                            form.setData('timezone', e.target.value)
                        }
                        disabled={!canManage}
                    >
                        {options.timezones.map((tz) => (
                            <option key={tz} value={tz}>
                                {tz.replace(/_/g, ' ')}
                            </option>
                        ))}
                    </select>
                    <InputError message={form.errors.timezone} />
                </div>
                {canManage && (
                    <Button
                        type="submit"
                        disabled={form.processing}
                        className="self-start"
                    >
                        Save regional settings
                    </Button>
                )}
            </form>
        </Card>
    );
}

function ReceiptsTab({
    organization,
    canManage,
}: {
    organization: Organization;
    canManage: boolean;
}) {
    const form = useForm({
        receipts_enabled: organization.receipts.enabled,
        tax_id: organization.receipts.tax_id ?? '',
        receipt_statement: organization.receipts.statement ?? '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch(receiptsRoute().url, { preserveScroll: true });
    };

    return (
        <Card>
            <form onSubmit={submit} className="flex flex-col gap-4">
                <label className="flex items-center gap-2 text-sm">
                    <Checkbox
                        checked={form.data.receipts_enabled}
                        onCheckedChange={(c) =>
                            form.setData('receipts_enabled', c === true)
                        }
                        disabled={!canManage}
                    />
                    Issue tax receipts for donations
                </label>
                <div className="grid gap-2">
                    <Label htmlFor="tax_id">Tax / charity ID</Label>
                    <Input
                        id="tax_id"
                        value={form.data.tax_id}
                        onChange={(e) => form.setData('tax_id', e.target.value)}
                        placeholder="e.g. 12-3456789"
                        disabled={!canManage}
                    />
                    <InputError message={form.errors.tax_id} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="receipt_statement">Receipt statement</Label>
                    <textarea
                        id="receipt_statement"
                        className={`${controlClass} h-28 py-2`}
                        value={form.data.receipt_statement}
                        onChange={(e) =>
                            form.setData('receipt_statement', e.target.value)
                        }
                        placeholder="No goods or services were provided in exchange for this contribution…"
                        disabled={!canManage}
                    />
                    <InputError message={form.errors.receipt_statement} />
                </div>
                {canManage && (
                    <Button
                        type="submit"
                        disabled={form.processing}
                        className="self-start"
                    >
                        Save receipt settings
                    </Button>
                )}
            </form>
        </Card>
    );
}
