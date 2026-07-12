import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, HandHelping } from 'lucide-react';
import InputError from '@/components/input-error';
import { BrandAssets, PublicFooter } from '@/components/public-ui';
import type { PublicBranding } from '@/components/public-ui';

type Props = {
    tenant: { name: string; branding: PublicBranding };
    availabilityOptions: string[];
};

const controlClass =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus:outline-none focus:ring-2';

export default function Volunteer({ tenant, availabilityOptions }: Props) {
    const brand = tenant.branding.primary_color;
    const ring = { ['--tw-ring-color' as string]: brand };
    const { flash } = usePage<{ flash: { status: string | null } }>().props;

    const form = useForm<{
        name: string;
        email: string;
        phone: string;
        skills: string;
        availability: string[];
        message: string;
    }>({
        name: '',
        email: '',
        phone: '',
        skills: '',
        availability: [],
        message: '',
    });
    const { data, setData, errors, processing } = form;

    const toggleAvailability = (option: string) => {
        setData(
            'availability',
            data.availability.includes(option)
                ? data.availability.filter((a) => a !== option)
                : [...data.availability, option],
        );
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({
            ...d,
            skills: d.skills
                .split(',')
                .map((s) => s.trim())
                .filter(Boolean),
        }));
        form.post('/volunteer', { preserveScroll: true });
    };

    return (
        <div
            className="flex min-h-screen flex-col bg-muted/30 text-foreground"
            style={{ fontFamily: tenant.branding.font_stack }}
        >
            <Head title={`Volunteer · ${tenant.name}`} />
            <BrandAssets branding={tenant.branding} />

            <header className="border-b border-border bg-background">
                <div className="mx-auto flex h-14 max-w-2xl items-center gap-2 px-4">
                    <Link href="/" className="flex items-center gap-2">
                        {tenant.branding.logo_url ? (
                            <img
                                src={tenant.branding.logo_url}
                                alt=""
                                className="size-7 rounded-md object-cover"
                            />
                        ) : (
                            <span
                                className="flex size-7 items-center justify-center rounded-md text-sm font-semibold text-white"
                                style={{ background: brand }}
                            >
                                {tenant.name.charAt(0).toUpperCase()}
                            </span>
                        )}
                        <span className="font-semibold">{tenant.name}</span>
                    </Link>
                </div>
            </header>

            <main className="mx-auto w-full max-w-2xl flex-1 px-4 py-10">
                {flash.status ? (
                    <div className="rounded-3xl border border-border bg-card p-8 text-center shadow-sm">
                        <span
                            className="mx-auto flex size-14 items-center justify-center rounded-full"
                            style={{ background: `${brand}1a`, color: brand }}
                        >
                            <CheckCircle2 className="size-7" />
                        </span>
                        <h1 className="mt-5 text-xl font-bold tracking-tight">
                            You're on the list!
                        </h1>
                        <p className="mt-2 text-sm text-muted-foreground">
                            {flash.status}
                        </p>
                    </div>
                ) : (
                    <>
                        <div className="mb-6">
                            <span
                                className="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                                style={{
                                    background: `${brand}1a`,
                                    color: brand,
                                }}
                            >
                                <HandHelping className="size-3.5" />
                                Volunteer
                            </span>
                            <h1 className="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">
                                Lend {tenant.name} a hand
                            </h1>
                            <p className="mt-1 text-muted-foreground">
                                Tell us a little about you and how you'd like to
                                help.
                            </p>
                        </div>

                        <form
                            onSubmit={submit}
                            className="flex flex-col gap-5 rounded-2xl border border-border bg-card p-6 shadow-sm"
                        >
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-1.5">
                                    <label className="text-sm font-medium">
                                        Name
                                    </label>
                                    <input
                                        className={controlClass}
                                        style={ring}
                                        value={data.name}
                                        onChange={(e) =>
                                            setData('name', e.target.value)
                                        }
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-1.5">
                                    <label className="text-sm font-medium">
                                        Email
                                    </label>
                                    <input
                                        type="email"
                                        className={controlClass}
                                        style={ring}
                                        value={data.email}
                                        onChange={(e) =>
                                            setData('email', e.target.value)
                                        }
                                    />
                                    <InputError message={errors.email} />
                                </div>
                            </div>

                            <div className="grid gap-1.5">
                                <label className="text-sm font-medium">
                                    Phone{' '}
                                    <span className="text-muted-foreground">
                                        (optional)
                                    </span>
                                </label>
                                <input
                                    className={controlClass}
                                    style={ring}
                                    value={data.phone}
                                    onChange={(e) =>
                                        setData('phone', e.target.value)
                                    }
                                />
                            </div>

                            <div className="grid gap-1.5">
                                <label className="text-sm font-medium">
                                    Skills{' '}
                                    <span className="text-muted-foreground">
                                        (comma separated)
                                    </span>
                                </label>
                                <input
                                    className={controlClass}
                                    style={ring}
                                    placeholder="e.g. Driving, Event setup, Admin"
                                    value={data.skills}
                                    onChange={(e) =>
                                        setData('skills', e.target.value)
                                    }
                                />
                            </div>

                            <div className="grid gap-1.5">
                                <label className="text-sm font-medium">
                                    Availability
                                </label>
                                <div className="flex flex-wrap gap-2">
                                    {availabilityOptions.map((option) => (
                                        <label
                                            key={option}
                                            className="flex cursor-pointer items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm"
                                        >
                                            <input
                                                type="checkbox"
                                                checked={data.availability.includes(
                                                    option,
                                                )}
                                                onChange={() =>
                                                    toggleAvailability(option)
                                                }
                                                className="size-4 accent-current"
                                                style={{ accentColor: brand }}
                                            />
                                            {option}
                                        </label>
                                    ))}
                                </div>
                            </div>

                            <div className="grid gap-1.5">
                                <label className="text-sm font-medium">
                                    Anything else?{' '}
                                    <span className="text-muted-foreground">
                                        (optional)
                                    </span>
                                </label>
                                <textarea
                                    rows={3}
                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:outline-none"
                                    style={ring}
                                    value={data.message}
                                    onChange={(e) =>
                                        setData('message', e.target.value)
                                    }
                                />
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="inline-flex h-11 items-center justify-center gap-2 self-start rounded-full px-7 text-sm font-semibold text-white shadow-sm transition-transform hover:scale-[1.02] disabled:opacity-60"
                                style={{
                                    backgroundImage: `linear-gradient(135deg, ${brand}, ${brand}cc)`,
                                }}
                            >
                                <HandHelping className="size-4" />
                                Sign me up
                            </button>
                        </form>
                    </>
                )}
            </main>

            <PublicFooter tenant={tenant} />
        </div>
    );
}
