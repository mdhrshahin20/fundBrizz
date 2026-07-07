import { Head, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Building2,
    Calendar,
    Check,
    Church,
    Cross,
    DollarSign,
    Facebook,
    Globe,
    GraduationCap,
    HeartHandshake,
    Instagram,
    Landmark,
    Linkedin,
    LocateFixed,
    Megaphone,
    MoreHorizontal,
    Newspaper,
    Rocket,
    Search,
    Sparkles,
    TrendingUp,
    Trophy,
    User,
    UserPlus,
    Users,
    Youtube,
} from 'lucide-react';
import type { ComponentType } from 'react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { store } from '@/routes/tenant/onboarding';

type Option = { value: string; label: string; icon: ComponentType<{ className?: string }> };

type Props = {
    organization: {
        name: string;
        tagline: string | null;
        primary_color: string;
        logo_url: string | null;
        currency: string;
        timezone: string;
        country: string | null;
        language: string | null;
        org_type: string | null;
        team_size: string | null;
        expected_raise: string | null;
        referral_source: string | null;
    };
    options: {
        currencies: Record<string, string>;
        timezones: string[];
        countries: Record<string, string>;
        languages: Record<string, string>;
    };
};

const controlClass =
    'h-10 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring';

const ORG_TYPES: Option[] = [
    { value: 'charity', label: 'Charity', icon: HeartHandshake },
    { value: 'ngo', label: 'NGO', icon: Globe },
    { value: 'school', label: 'School', icon: GraduationCap },
    { value: 'mosque', label: 'Mosque', icon: Building2 },
    { value: 'church', label: 'Church', icon: Church },
    { value: 'hospital', label: 'Hospital', icon: Cross },
    { value: 'personal', label: 'Personal', icon: User },
    { value: 'political', label: 'Political', icon: Megaphone },
    { value: 'community', label: 'Community', icon: Users },
    { value: 'foundation', label: 'Foundation', icon: Landmark },
    { value: 'startup', label: 'Startup', icon: Rocket },
    { value: 'other', label: 'Other', icon: MoreHorizontal },
];

const TEAM_SIZES: Option[] = [
    { value: 'just_me', label: 'Just me', icon: User },
    { value: '2_5', label: '2–5', icon: Users },
    { value: '6_20', label: '6–20', icon: Users },
    { value: '20_plus', label: '20+', icon: Users },
];

const RAISE_BANDS: Option[] = [
    { value: 'under_10k', label: 'Under $10k', icon: DollarSign },
    { value: '10k_100k', label: '$10k – $100k', icon: DollarSign },
    { value: '100k_1m', label: '$100k – $1M', icon: TrendingUp },
    { value: '1m_plus', label: '$1M+', icon: Trophy },
];

const REFERRAL_SOURCES: Option[] = [
    { value: 'google', label: 'Google', icon: Search },
    { value: 'facebook', label: 'Facebook', icon: Facebook },
    { value: 'instagram', label: 'Instagram', icon: Instagram },
    { value: 'twitter', label: 'X / Twitter', icon: Megaphone },
    { value: 'linkedin', label: 'LinkedIn', icon: Linkedin },
    { value: 'youtube', label: 'YouTube', icon: Youtube },
    { value: 'friend', label: 'A friend', icon: UserPlus },
    { value: 'event', label: 'An event', icon: Calendar },
    { value: 'blog', label: 'A blog', icon: Newspaper },
    { value: 'ai_assistant', label: 'AI assistant', icon: Sparkles },
    { value: 'other', label: 'Other', icon: MoreHorizontal },
];

const STEPS = [
    'About you',
    'Your team',
    'Your goal',
    'Organization',
    'Branding',
    'Location',
    'Referral',
];

function money(amount: number, currency: string): string {
    try {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency,
            maximumFractionDigits: 0,
        }).format(amount);
    } catch {
        return `${currency} ${amount}`;
    }
}

/** A radio card grid — the core of the discovery questions. */
function ChoiceGrid({
    options,
    value,
    onChange,
    brand,
    columns = 3,
}: {
    options: Option[];
    value: string;
    onChange: (v: string) => void;
    brand: string;
    columns?: number;
}) {
    return (
        <div
            className={cn(
                'grid gap-3',
                columns === 2 ? 'grid-cols-2' : 'grid-cols-2 sm:grid-cols-3',
            )}
        >
            {options.map((o) => {
                const active = value === o.value;
                return (
                    <button
                        key={o.value}
                        type="button"
                        onClick={() => onChange(o.value)}
                        className={cn(
                            'flex flex-col items-center gap-2 rounded-xl border p-4 text-center text-sm font-medium transition-all',
                            active
                                ? 'text-foreground shadow-sm'
                                : 'border-border text-muted-foreground hover:border-foreground/20 hover:bg-muted/50',
                        )}
                        style={
                            active
                                ? {
                                      borderColor: brand,
                                      background: `${brand}12`,
                                  }
                                : undefined
                        }
                    >
                        <o.icon
                            className="size-5"
                            style={active ? { color: brand } : undefined}
                        />
                        {o.label}
                    </button>
                );
            })}
        </div>
    );
}

export default function Onboarding({ organization, options }: Props) {
    const [step, setStep] = useState(0);
    const form = useForm({
        org_type: organization.org_type ?? '',
        team_size: organization.team_size ?? '',
        expected_raise: organization.expected_raise ?? '',
        name: organization.name,
        tagline: organization.tagline ?? '',
        primary_color: organization.primary_color,
        logo_url: organization.logo_url ?? '',
        currency: organization.currency,
        timezone: organization.timezone,
        country: organization.country ?? '',
        language: organization.language ?? 'en',
        referral_source: organization.referral_source ?? '',
    });
    const { data, setData, errors, processing } = form;
    const brand = data.primary_color;

    const canNext = [
        data.org_type !== '',
        data.team_size !== '',
        data.expected_raise !== '',
        data.name.trim().length > 0,
        true,
        true,
        true,
    ][step];
    const isLast = step === STEPS.length - 1;

    const next = () => setStep((s) => Math.min(s + 1, STEPS.length - 1));
    const back = () => setStep((s) => Math.max(s - 1, 0));

    /** Best-effort geo defaults from the browser. */
    const autoDetect = () => {
        try {
            const tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
            if (tz && options.timezones.includes(tz)) {
                setData('timezone', tz);
            }
            const lang = navigator.language?.split('-')[0];
            if (lang && options.languages[lang]) {
                setData('language', lang);
            }
            const region = navigator.language?.split('-')[1]?.toUpperCase();
            if (region && options.countries[region]) {
                setData('country', region);
            }
        } catch {
            /* ignore */
        }
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(store().url);
    };

    return (
        <div className="min-h-screen bg-muted/30">
            <Head title="Welcome — set up your organization" />

            <div className="mx-auto grid min-h-screen max-w-6xl lg:grid-cols-2">
                {/* Wizard */}
                <div className="flex flex-col justify-center px-6 py-10 md:px-12">
                    <div className="mx-auto w-full max-w-lg">
                        <div className="mb-6 flex items-center gap-2 text-sm font-medium text-muted-foreground">
                            <Sparkles className="size-4" style={{ color: brand }} />
                            Let’s get you set up
                        </div>

                        {/* Progress bar */}
                        <div className="mb-2 flex items-center justify-between text-xs text-muted-foreground">
                            <span>
                                Step {step + 1} of {STEPS.length}
                            </span>
                            <span>
                                {Math.round(((step + 1) / STEPS.length) * 100)}%
                            </span>
                        </div>
                        <div className="mb-8 h-1.5 w-full overflow-hidden rounded-full bg-muted">
                            <div
                                className="h-full rounded-full transition-all duration-300"
                                style={{
                                    width: `${((step + 1) / STEPS.length) * 100}%`,
                                    background: brand,
                                }}
                            />
                        </div>

                        <form onSubmit={submit} className="flex flex-col gap-6">
                            <div>
                                <h1 className="text-2xl font-semibold tracking-tight">
                                    {step === 0 && 'What best describes you?'}
                                    {step === 1 && 'How many people work with you?'}
                                    {step === 2 && 'How much do you expect to raise?'}
                                    {step === 3 && 'What’s your organization called?'}
                                    {step === 4 && 'Make it yours'}
                                    {step === 5 && 'Where are you located?'}
                                    {step === 6 && 'How did you hear about us?'}
                                </h1>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {step === 0 &&
                                        'We’ll tailor your workspace to fit.'}
                                    {step === 1 &&
                                        'This helps us recommend the right plan.'}
                                    {step === 2 &&
                                        'A rough estimate is fine — it just guides setup.'}
                                    {step === 3 &&
                                        'This appears on your donor pages and receipts.'}
                                    {step === 4 &&
                                        'Pick a color and logo — your page updates live.'}
                                    {step === 5 &&
                                        'Sets the currency, timezone and language.'}
                                    {step === 6 &&
                                        'Optional — it helps us reach more organizations like yours.'}
                                </p>
                            </div>

                            {step === 0 && (
                                <ChoiceGrid
                                    options={ORG_TYPES}
                                    value={data.org_type}
                                    onChange={(v) => setData('org_type', v)}
                                    brand={brand}
                                />
                            )}
                            {step === 1 && (
                                <ChoiceGrid
                                    options={TEAM_SIZES}
                                    value={data.team_size}
                                    onChange={(v) => setData('team_size', v)}
                                    brand={brand}
                                    columns={2}
                                />
                            )}
                            {step === 2 && (
                                <ChoiceGrid
                                    options={RAISE_BANDS}
                                    value={data.expected_raise}
                                    onChange={(v) =>
                                        setData('expected_raise', v)
                                    }
                                    brand={brand}
                                    columns={2}
                                />
                            )}

                            {step === 3 && (
                                <div className="flex flex-col gap-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">
                                            Organization name
                                        </Label>
                                        <Input
                                            id="name"
                                            value={data.name}
                                            onChange={(e) =>
                                                setData('name', e.target.value)
                                            }
                                            placeholder="Hope Foundation"
                                            autoFocus
                                        />
                                        <InputError message={errors.name} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="tagline">Tagline</Label>
                                        <Input
                                            id="tagline"
                                            value={data.tagline}
                                            onChange={(e) =>
                                                setData('tagline', e.target.value)
                                            }
                                            placeholder="Clean water for every child."
                                        />
                                    </div>
                                </div>
                            )}

                            {step === 4 && (
                                <div className="flex flex-col gap-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="primary_color">
                                            Primary color
                                        </Label>
                                        <div className="flex items-center gap-3">
                                            <input
                                                type="color"
                                                aria-label="Primary color"
                                                value={brand}
                                                onChange={(e) =>
                                                    setData(
                                                        'primary_color',
                                                        e.target.value,
                                                    )
                                                }
                                                className="size-10 shrink-0 cursor-pointer rounded-md border border-border bg-transparent"
                                            />
                                            <Input
                                                id="primary_color"
                                                value={brand}
                                                onChange={(e) =>
                                                    setData(
                                                        'primary_color',
                                                        e.target.value,
                                                    )
                                                }
                                                className="font-mono"
                                            />
                                        </div>
                                        <InputError
                                            message={errors.primary_color}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="logo_url">
                                            Logo URL{' '}
                                            <span className="text-muted-foreground">
                                                (optional)
                                            </span>
                                        </Label>
                                        <Input
                                            id="logo_url"
                                            value={data.logo_url}
                                            onChange={(e) =>
                                                setData('logo_url', e.target.value)
                                            }
                                            placeholder="https://…/logo.png"
                                        />
                                        <InputError message={errors.logo_url} />
                                    </div>
                                </div>
                            )}

                            {step === 5 && (
                                <div className="flex flex-col gap-4">
                                    <button
                                        type="button"
                                        onClick={autoDetect}
                                        className="inline-flex w-fit items-center gap-1.5 rounded-full border border-border px-3 py-1.5 text-xs font-medium text-muted-foreground hover:bg-muted"
                                    >
                                        <LocateFixed className="size-3.5" />
                                        Auto-detect from my browser
                                    </button>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="country">Country</Label>
                                            <select
                                                id="country"
                                                className={controlClass}
                                                value={data.country}
                                                onChange={(e) =>
                                                    setData(
                                                        'country',
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                <option value="">Select…</option>
                                                {Object.entries(
                                                    options.countries,
                                                ).map(([code, label]) => (
                                                    <option
                                                        key={code}
                                                        value={code}
                                                    >
                                                        {label}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="language">
                                                Language
                                            </Label>
                                            <select
                                                id="language"
                                                className={controlClass}
                                                value={data.language}
                                                onChange={(e) =>
                                                    setData(
                                                        'language',
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                {Object.entries(
                                                    options.languages,
                                                ).map(([code, label]) => (
                                                    <option
                                                        key={code}
                                                        value={code}
                                                    >
                                                        {label}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="currency">
                                                Currency
                                            </Label>
                                            <select
                                                id="currency"
                                                className={controlClass}
                                                value={data.currency}
                                                onChange={(e) =>
                                                    setData(
                                                        'currency',
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                {Object.entries(
                                                    options.currencies,
                                                ).map(([code, label]) => (
                                                    <option
                                                        key={code}
                                                        value={code}
                                                    >
                                                        {label}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="timezone">
                                                Timezone
                                            </Label>
                                            <select
                                                id="timezone"
                                                className={controlClass}
                                                value={data.timezone}
                                                onChange={(e) =>
                                                    setData(
                                                        'timezone',
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                {options.timezones.map((tz) => (
                                                    <option key={tz} value={tz}>
                                                        {tz.replace(/_/g, ' ')}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            )}

                            {step === 6 && (
                                <ChoiceGrid
                                    options={REFERRAL_SOURCES}
                                    value={data.referral_source}
                                    onChange={(v) =>
                                        setData('referral_source', v)
                                    }
                                    brand={brand}
                                />
                            )}

                            <div className="flex items-center justify-between pt-2">
                                {step > 0 ? (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        onClick={back}
                                    >
                                        <ArrowLeft className="size-4" />
                                        Back
                                    </Button>
                                ) : (
                                    <span />
                                )}

                                {isLast ? (
                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        className="text-white"
                                        style={{ background: brand }}
                                    >
                                        Finish setup
                                        <Check className="size-4" />
                                    </Button>
                                ) : (
                                    <Button
                                        type="button"
                                        onClick={next}
                                        disabled={!canNext}
                                        className="text-white"
                                        style={{ background: brand }}
                                    >
                                        Continue
                                        <ArrowRight className="size-4" />
                                    </Button>
                                )}
                            </div>
                        </form>
                    </div>
                </div>

                {/* Live preview */}
                <div className="hidden items-center justify-center border-l border-border bg-background p-10 lg:flex">
                    <div className="w-full max-w-sm">
                        <div className="mb-3 text-xs font-medium text-muted-foreground">
                            Live preview of your donor page
                        </div>
                        <div className="overflow-hidden rounded-2xl border border-border shadow-sm">
                            <div className="flex items-center gap-2 border-b border-border px-4 py-3">
                                {data.logo_url ? (
                                    <img
                                        src={data.logo_url}
                                        alt=""
                                        className="size-7 rounded-md object-cover"
                                    />
                                ) : (
                                    <span
                                        className="flex size-7 items-center justify-center rounded-md text-sm font-semibold text-white"
                                        style={{ background: brand }}
                                    >
                                        {(data.name || 'W').charAt(0).toUpperCase()}
                                    </span>
                                )}
                                <span className="text-sm font-semibold">
                                    {data.name || 'Your organization'}
                                </span>
                            </div>
                            <div className="flex flex-col gap-4 p-5">
                                <div>
                                    <div className="text-lg font-bold tracking-tight">
                                        Winter Appeal
                                    </div>
                                    {data.tagline && (
                                        <div className="text-sm text-muted-foreground">
                                            {data.tagline}
                                        </div>
                                    )}
                                </div>
                                <div>
                                    <div className="flex items-baseline justify-between text-sm">
                                        <span className="font-bold">
                                            {money(6200, data.currency)}
                                        </span>
                                        <span className="text-muted-foreground">
                                            of {money(10000, data.currency)}
                                        </span>
                                    </div>
                                    <div className="mt-2 h-2 w-full overflow-hidden rounded-full bg-muted">
                                        <div
                                            className="h-full rounded-full"
                                            style={{
                                                width: '62%',
                                                background: brand,
                                            }}
                                        />
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    className="inline-flex h-10 items-center justify-center gap-2 rounded-md text-sm font-medium text-white"
                                    style={{ background: brand }}
                                >
                                    <HeartHandshake className="size-4" />
                                    Donate
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
