import { Head, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Building2,
    Check,
    Globe,
    HeartHandshake,
    Palette,
    Sparkles,
} from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { store } from '@/routes/tenant/onboarding';

type Props = {
    organization: {
        name: string;
        tagline: string | null;
        primary_color: string;
        logo_url: string | null;
        currency: string;
        timezone: string;
    };
    options: {
        currencies: Record<string, string>;
        timezones: string[];
    };
};

const controlClass =
    'h-10 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring';

const STEPS = [
    { title: 'Organization', icon: Building2 },
    { title: 'Branding', icon: Palette },
    { title: 'Regional', icon: Globe },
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

export default function Onboarding({ organization, options }: Props) {
    const [step, setStep] = useState(0);
    const form = useForm({
        name: organization.name,
        tagline: organization.tagline ?? '',
        primary_color: organization.primary_color,
        logo_url: organization.logo_url ?? '',
        currency: organization.currency,
        timezone: organization.timezone,
    });
    const { data, setData, errors, processing } = form;
    const brand = data.primary_color;

    const canNext = step === 0 ? data.name.trim().length > 0 : true;
    const isLast = step === STEPS.length - 1;

    const next = () => setStep((s) => Math.min(s + 1, STEPS.length - 1));
    const back = () => setStep((s) => Math.max(s - 1, 0));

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
                    <div className="mx-auto w-full max-w-md">
                        <div className="mb-8 flex items-center gap-2 text-sm font-medium text-muted-foreground">
                            <Sparkles className="size-4" style={{ color: brand }} />
                            Let’s set up your organization
                        </div>

                        {/* Step indicator */}
                        <div className="mb-8 flex items-center gap-2">
                            {STEPS.map((s, i) => {
                                const done = i < step;
                                const active = i === step;
                                return (
                                    <div
                                        key={s.title}
                                        className="flex flex-1 items-center gap-2"
                                    >
                                        <div
                                            className={cn(
                                                'flex size-8 shrink-0 items-center justify-center rounded-full border text-sm font-medium transition-colors',
                                                active || done
                                                    ? 'border-transparent text-white'
                                                    : 'border-border text-muted-foreground',
                                            )}
                                            style={
                                                active || done
                                                    ? { background: brand }
                                                    : undefined
                                            }
                                        >
                                            {done ? (
                                                <Check className="size-4" />
                                            ) : (
                                                i + 1
                                            )}
                                        </div>
                                        {i < STEPS.length - 1 && (
                                            <div
                                                className="h-0.5 flex-1 rounded-full bg-muted"
                                                style={
                                                    done
                                                        ? { background: brand }
                                                        : undefined
                                                }
                                            />
                                        )}
                                    </div>
                                );
                            })}
                        </div>

                        <form onSubmit={submit} className="flex flex-col gap-6">
                            <div>
                                <h1 className="text-2xl font-semibold tracking-tight">
                                    {step === 0 && 'What’s your organization called?'}
                                    {step === 1 && 'Make it yours'}
                                    {step === 2 && 'Where are you based?'}
                                </h1>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {step === 0 &&
                                        'This appears on your donor pages and receipts.'}
                                    {step === 1 &&
                                        'Pick a color and logo — your pages update live.'}
                                    {step === 2 &&
                                        'Sets the currency and timezone for donations.'}
                                </p>
                            </div>

                            {step === 0 && (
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
                                                setData(
                                                    'tagline',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="Clean water for every child."
                                        />
                                        <InputError message={errors.tagline} />
                                    </div>
                                </div>
                            )}

                            {step === 1 && (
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
                                                setData(
                                                    'logo_url',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="https://…/logo.png"
                                        />
                                        <InputError message={errors.logo_url} />
                                    </div>
                                </div>
                            )}

                            {step === 2 && (
                                <div className="flex flex-col gap-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="currency">Currency</Label>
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
                                                <option key={code} value={code}>
                                                    {label}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError message={errors.currency} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="timezone">Timezone</Label>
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
                                        <InputError message={errors.timezone} />
                                    </div>
                                </div>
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
                                        {(data.name || 'W')
                                            .charAt(0)
                                            .toUpperCase()}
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
