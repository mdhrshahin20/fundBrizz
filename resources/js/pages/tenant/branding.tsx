import { Head, useForm } from '@inertiajs/react';
import { Image as ImageIcon, Trash2, Upload } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { update as brandingUpdate } from '@/routes/tenant/branding';

type Branding = {
    name: string;
    tagline: string | null;
    primary_color: string;
    secondary_color: string | null;
    font: string;
    dark_mode: boolean;
    logo_url: string | null;
    banner_url: string | null;
    favicon_url: string | null;
    email_header_url: string | null;
    social_preview_url: string | null;
};

type Font = {
    key: string;
    label: string;
    stack: string;
    google: string | null;
};

type Props = {
    canManage: boolean;
    branding: Branding;
    fonts: Font[];
};

type AssetKey =
    'logo' | 'banner' | 'favicon' | 'email_header' | 'social_preview';

const ASSETS: {
    key: AssetKey;
    label: string;
    hint: string;
    urlKey: keyof Branding;
    aspect: string;
}[] = [
    {
        key: 'logo',
        label: 'Logo',
        hint: 'PNG, SVG or WebP, transparent. Max 4MB.',
        urlKey: 'logo_url',
        aspect: 'aspect-square',
    },
    {
        key: 'banner',
        label: 'Banner',
        hint: 'Wide hero image. Max 4MB.',
        urlKey: 'banner_url',
        aspect: 'aspect-[3/1]',
    },
    {
        key: 'favicon',
        label: 'Favicon',
        hint: 'Square PNG/ICO. Max 512KB.',
        urlKey: 'favicon_url',
        aspect: 'aspect-square',
    },
    {
        key: 'email_header',
        label: 'Email header',
        hint: 'Shown atop receipts. Max 4MB.',
        urlKey: 'email_header_url',
        aspect: 'aspect-[3/1]',
    },
    {
        key: 'social_preview',
        label: 'Social preview',
        hint: 'Open Graph card, 1200×630. Max 4MB.',
        urlKey: 'social_preview_url',
        aspect: 'aspect-[1200/630]',
    },
];

export default function Branding({ canManage, branding, fonts }: Props) {
    const form = useForm<{
        primary_color: string;
        secondary_color: string;
        font: string;
        dark_mode: boolean;
        logo: File | null;
        banner: File | null;
        favicon: File | null;
        email_header: File | null;
        social_preview: File | null;
        remove: AssetKey[];
    }>({
        primary_color: branding.primary_color,
        secondary_color: branding.secondary_color ?? '',
        font: branding.font,
        dark_mode: branding.dark_mode,
        logo: null,
        banner: null,
        favicon: null,
        email_header: null,
        social_preview: null,
        remove: [],
    });

    // Local object-URL previews for freshly picked files.
    const [previews, setPreviews] = useState<Partial<Record<AssetKey, string>>>(
        {},
    );

    const pickFile = (key: AssetKey, file: File | null) => {
        setPreviews((prev) => {
            const next = { ...prev };

            if (next[key]) {
                URL.revokeObjectURL(next[key] as string);
            }

            if (file) {
                next[key] = URL.createObjectURL(file);
            } else {
                delete next[key];
            }

            return next;
        });
        form.setData((data) => ({
            ...data,
            [key]: file,
            remove: data.remove.filter((k) => k !== key),
        }));
    };

    const removeAsset = (key: AssetKey) => {
        setPreviews((prev) => {
            const next = { ...prev };

            if (next[key]) {
                URL.revokeObjectURL(next[key] as string);
                delete next[key];
            }

            return next;
        });
        form.setData((data) => ({
            ...data,
            [key]: null,
            remove: data.remove.includes(key)
                ? data.remove
                : [...data.remove, key],
        }));
    };

    // Effective URL for a slot: a freshly picked preview, else the stored URL
    // unless it's flagged for removal.
    const assetUrl = (key: AssetKey, urlKey: keyof Branding): string | null => {
        if (previews[key]) {
            return previews[key] as string;
        }

        if (form.data.remove.includes(key)) {
            return null;
        }

        return (branding[urlKey] as string | null) ?? null;
    };

    const selectedFont = useMemo(
        () => fonts.find((f) => f.key === form.data.font) ?? fonts[0],
        [fonts, form.data.font],
    );

    // Load the chosen Google Font so the preview renders with the real face.
    useEffect(() => {
        const g = selectedFont?.google;

        if (!g) {
            return;
        }

        const href = `https://fonts.googleapis.com/css2?family=${g}&display=swap`;

        if (document.querySelector(`link[href="${href}"]`)) {
            return;
        }

        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = href;
        document.head.appendChild(link);
    }, [selectedFont]);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            dark_mode: data.dark_mode ? 1 : 0,
            secondary_color: data.secondary_color || '',
        }));
        form.post(brandingUpdate().url, {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                setPreviews({});
                form.reset(
                    'logo',
                    'banner',
                    'favicon',
                    'email_header',
                    'social_preview',
                    'remove',
                );
            },
        });
    };

    return (
        <>
            <Head title="Branding studio" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Branding studio
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Upload your assets and tune colours, typography, and
                        dark mode. The preview updates instantly.
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_380px]"
                >
                    {/* Controls */}
                    <div className="flex flex-col gap-6">
                        <section className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                            <h2 className="text-sm font-medium">Assets</h2>
                            <div className="grid gap-4 sm:grid-cols-2">
                                {ASSETS.map((asset) => (
                                    <AssetTile
                                        key={asset.key}
                                        label={asset.label}
                                        hint={asset.hint}
                                        aspect={asset.aspect}
                                        url={assetUrl(asset.key, asset.urlKey)}
                                        disabled={!canManage}
                                        error={form.errors[asset.key]}
                                        onPick={(file) =>
                                            pickFile(asset.key, file)
                                        }
                                        onRemove={() => removeAsset(asset.key)}
                                    />
                                ))}
                            </div>
                        </section>

                        <section className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                            <h2 className="text-sm font-medium">
                                Colours & typography
                            </h2>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <ColorField
                                    label="Primary color"
                                    value={form.data.primary_color}
                                    disabled={!canManage}
                                    error={form.errors.primary_color}
                                    onChange={(v) =>
                                        form.setData('primary_color', v)
                                    }
                                />
                                <ColorField
                                    label="Secondary color"
                                    value={
                                        form.data.secondary_color || '#64748b'
                                    }
                                    disabled={!canManage}
                                    error={form.errors.secondary_color}
                                    onChange={(v) =>
                                        form.setData('secondary_color', v)
                                    }
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="font">Font</Label>
                                <select
                                    id="font"
                                    value={form.data.font}
                                    disabled={!canManage}
                                    onChange={(e) =>
                                        form.setData('font', e.target.value)
                                    }
                                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm focus:ring-1 focus:ring-ring focus:outline-none"
                                >
                                    {fonts.map((f) => (
                                        <option key={f.key} value={f.key}>
                                            {f.label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={form.errors.font} />
                            </div>

                            <label className="flex items-center justify-between gap-3 rounded-lg border border-border px-4 py-3">
                                <span className="flex flex-col">
                                    <span className="text-sm font-medium">
                                        Dark mode
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        Render public pages on a dark canvas.
                                    </span>
                                </span>
                                <input
                                    type="checkbox"
                                    className="size-4"
                                    checked={form.data.dark_mode}
                                    disabled={!canManage}
                                    onChange={(e) =>
                                        form.setData(
                                            'dark_mode',
                                            e.target.checked,
                                        )
                                    }
                                />
                            </label>
                        </section>

                        {canManage && (
                            <div className="flex items-center gap-3">
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                >
                                    {form.processing
                                        ? 'Saving…'
                                        : 'Save branding'}
                                </Button>
                                {form.recentlySuccessful && (
                                    <span className="text-sm text-muted-foreground">
                                        Saved.
                                    </span>
                                )}
                            </div>
                        )}
                    </div>

                    {/* Live preview */}
                    <LivePreview
                        name={branding.name}
                        tagline={branding.tagline}
                        primary={form.data.primary_color}
                        secondary={form.data.secondary_color || '#64748b'}
                        fontStack={
                            selectedFont?.stack ?? 'system-ui, sans-serif'
                        }
                        dark={form.data.dark_mode}
                        logoUrl={assetUrl('logo', 'logo_url')}
                        bannerUrl={assetUrl('banner', 'banner_url')}
                    />
                </form>
            </div>
        </>
    );
}

function AssetTile({
    label,
    hint,
    aspect,
    url,
    disabled,
    error,
    onPick,
    onRemove,
}: {
    label: string;
    hint: string;
    aspect: string;
    url: string | null;
    disabled: boolean;
    error?: string;
    onPick: (file: File | null) => void;
    onRemove: () => void;
}) {
    const inputRef = useRef<HTMLInputElement>(null);

    return (
        <div className="flex flex-col gap-2">
            <div className="flex items-center justify-between">
                <span className="text-sm font-medium">{label}</span>
                {url && !disabled && (
                    <button
                        type="button"
                        onClick={onRemove}
                        className="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-destructive"
                    >
                        <Trash2 className="size-3.5" />
                        Remove
                    </button>
                )}
            </div>
            <button
                type="button"
                disabled={disabled}
                onClick={() => inputRef.current?.click()}
                className={cn(
                    'group relative flex w-full items-center justify-center overflow-hidden rounded-xl border border-dashed border-input bg-muted/30 transition-colors hover:border-ring',
                    aspect,
                    disabled && 'cursor-not-allowed opacity-60',
                )}
            >
                {url ? (
                    <img
                        src={url}
                        alt={label}
                        className="size-full object-contain p-2"
                    />
                ) : (
                    <span className="flex flex-col items-center gap-1 text-muted-foreground">
                        <ImageIcon className="size-6" />
                        <span className="inline-flex items-center gap-1 text-xs">
                            <Upload className="size-3" />
                            Upload
                        </span>
                    </span>
                )}
            </button>
            <p className="text-xs text-muted-foreground">{hint}</p>
            <InputError message={error} />
            <input
                ref={inputRef}
                type="file"
                accept="image/*"
                className="hidden"
                onChange={(e) => onPick(e.target.files?.[0] ?? null)}
            />
        </div>
    );
}

function ColorField({
    label,
    value,
    disabled,
    error,
    onChange,
}: {
    label: string;
    value: string;
    disabled: boolean;
    error?: string;
    onChange: (value: string) => void;
}) {
    return (
        <div className="grid gap-2">
            <Label>{label}</Label>
            <div className="flex items-center gap-2">
                <input
                    type="color"
                    value={value}
                    disabled={disabled}
                    onChange={(e) => onChange(e.target.value)}
                    className="h-9 w-12 cursor-pointer rounded-md border border-input bg-transparent p-1"
                />
                <input
                    type="text"
                    value={value}
                    disabled={disabled}
                    onChange={(e) => onChange(e.target.value)}
                    className="h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 font-mono text-sm shadow-sm focus:ring-1 focus:ring-ring focus:outline-none"
                />
            </div>
            <InputError message={error} />
        </div>
    );
}

function LivePreview({
    name,
    tagline,
    primary,
    secondary,
    fontStack,
    dark,
    logoUrl,
    bannerUrl,
}: {
    name: string;
    tagline: string | null;
    primary: string;
    secondary: string;
    fontStack: string;
    dark: boolean;
    logoUrl: string | null;
    bannerUrl: string | null;
}) {
    return (
        <div className="flex flex-col gap-3">
            <span className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                Live preview
            </span>
            <div
                className={cn(
                    'overflow-hidden rounded-2xl border shadow-sm',
                    dark
                        ? 'border-white/10 bg-neutral-950 text-neutral-100'
                        : 'border-border bg-white text-neutral-900',
                )}
                style={{ fontFamily: fontStack }}
            >
                <div
                    className="flex h-28 items-center justify-center bg-cover bg-center"
                    style={{
                        backgroundImage: bannerUrl
                            ? `url(${bannerUrl})`
                            : undefined,
                        backgroundColor: bannerUrl ? undefined : primary,
                    }}
                >
                    {!bannerUrl && (
                        <span className="text-sm font-medium text-white/80">
                            Banner
                        </span>
                    )}
                </div>

                <div className="flex flex-col gap-4 p-5">
                    <div className="flex items-center gap-3">
                        <div
                            className={cn(
                                'flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl',
                                dark ? 'bg-white/10' : 'bg-neutral-100',
                            )}
                        >
                            {logoUrl ? (
                                <img
                                    src={logoUrl}
                                    alt="Logo"
                                    className="size-full object-contain"
                                />
                            ) : (
                                <span
                                    className="text-lg font-bold"
                                    style={{ color: primary }}
                                >
                                    {name.charAt(0).toUpperCase()}
                                </span>
                            )}
                        </div>
                        <div className="min-w-0">
                            <p className="truncate text-base font-semibold">
                                {name}
                            </p>
                            {tagline && (
                                <p
                                    className={cn(
                                        'truncate text-xs',
                                        dark
                                            ? 'text-neutral-400'
                                            : 'text-neutral-500',
                                    )}
                                >
                                    {tagline}
                                </p>
                            )}
                        </div>
                    </div>

                    <div
                        className={cn(
                            'rounded-xl p-4',
                            dark ? 'bg-white/5' : 'bg-neutral-50',
                        )}
                    >
                        <div className="flex items-center justify-between text-xs">
                            <span
                                className={
                                    dark
                                        ? 'text-neutral-400'
                                        : 'text-neutral-500'
                                }
                            >
                                Raised
                            </span>
                            <span className="font-semibold">$8,240</span>
                        </div>
                        <div
                            className={cn(
                                'mt-2 h-2 overflow-hidden rounded-full',
                                dark ? 'bg-white/10' : 'bg-neutral-200',
                            )}
                        >
                            <div
                                className="h-full rounded-full"
                                style={{
                                    width: '68%',
                                    backgroundColor: secondary,
                                }}
                            />
                        </div>
                    </div>

                    <button
                        type="button"
                        className="w-full rounded-lg py-2.5 text-sm font-semibold text-white"
                        style={{ backgroundColor: primary }}
                    >
                        Donate now
                    </button>
                    <button
                        type="button"
                        className="w-full rounded-lg border py-2 text-sm font-medium"
                        style={{ borderColor: secondary, color: secondary }}
                    >
                        Share campaign
                    </button>
                </div>
            </div>
        </div>
    );
}
