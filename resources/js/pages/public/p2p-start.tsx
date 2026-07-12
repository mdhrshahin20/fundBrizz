import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, HeartHandshake } from 'lucide-react';
import InputError from '@/components/input-error';
import { BrandAssets } from '@/components/public-ui';
import type { PublicBranding } from '@/components/public-ui';

type Props = {
    tenant: { name: string; branding: PublicBranding };
    campaign: { title: string; slug: string; image_url: string | null };
};

const controlClass =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus:outline-none focus:ring-2';

export default function P2PStart({ tenant, campaign }: Props) {
    const brand = tenant.branding.primary_color;
    const form = useForm({
        fundraiser_name: '',
        fundraiser_email: '',
        title: '',
        goal_amount: '',
        story: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(`/c/${campaign.slug}/start`, { preserveScroll: true });
    };

    const ring = { ['--tw-ring-color' as string]: brand };

    return (
        <div
            className="min-h-screen bg-muted/30 text-foreground"
            style={{ fontFamily: tenant.branding.font_stack }}
        >
            <Head title={`Start a fundraiser · ${tenant.name}`} />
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

            <main className="mx-auto max-w-2xl px-4 py-10">
                <Link
                    href={`/c/${campaign.slug}`}
                    className="mb-4 inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    Back to {campaign.title}
                </Link>

                <div className="mb-6">
                    <span
                        className="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                        style={{ background: `${brand}1a`, color: brand }}
                    >
                        <HeartHandshake className="size-3.5" />
                        Peer-to-peer fundraiser
                    </span>
                    <h1 className="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">
                        Start your own page for {campaign.title}
                    </h1>
                    <p className="mt-1 text-muted-foreground">
                        Rally your friends and family — every gift on your page
                        counts toward the campaign.
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="flex flex-col gap-5 rounded-2xl border border-border bg-card p-6 shadow-sm"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Your name
                            </label>
                            <input
                                className={controlClass}
                                style={ring}
                                value={form.data.fundraiser_name}
                                onChange={(e) =>
                                    form.setData(
                                        'fundraiser_name',
                                        e.target.value,
                                    )
                                }
                            />
                            <InputError message={form.errors.fundraiser_name} />
                        </div>
                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">Email</label>
                            <input
                                type="email"
                                className={controlClass}
                                style={ring}
                                value={form.data.fundraiser_email}
                                onChange={(e) =>
                                    form.setData(
                                        'fundraiser_email',
                                        e.target.value,
                                    )
                                }
                            />
                            <InputError
                                message={form.errors.fundraiser_email}
                            />
                        </div>
                    </div>

                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">
                            Page title
                        </label>
                        <input
                            className={controlClass}
                            style={ring}
                            placeholder="e.g. Run for Clean Water"
                            value={form.data.title}
                            onChange={(e) =>
                                form.setData('title', e.target.value)
                            }
                        />
                        <InputError message={form.errors.title} />
                    </div>

                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">
                            Your goal ({tenant.name} accepts gifts in the
                            campaign currency)
                        </label>
                        <div className="relative">
                            <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-muted-foreground">
                                $
                            </span>
                            <input
                                type="number"
                                min="1"
                                step="1"
                                className={`${controlClass} pl-7`}
                                style={ring}
                                placeholder="500"
                                value={form.data.goal_amount}
                                onChange={(e) =>
                                    form.setData('goal_amount', e.target.value)
                                }
                            />
                        </div>
                        <InputError message={form.errors.goal_amount} />
                    </div>

                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">
                            Why you're fundraising{' '}
                            <span className="text-muted-foreground">
                                (optional)
                            </span>
                        </label>
                        <textarea
                            rows={4}
                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:outline-none"
                            style={ring}
                            value={form.data.story}
                            onChange={(e) =>
                                form.setData('story', e.target.value)
                            }
                        />
                        <InputError message={form.errors.story} />
                    </div>

                    <button
                        type="submit"
                        disabled={form.processing}
                        className="inline-flex h-11 items-center justify-center gap-2 self-start rounded-full px-7 text-sm font-semibold text-white shadow-sm transition-transform hover:scale-[1.02] disabled:opacity-60"
                        style={{
                            backgroundImage: `linear-gradient(135deg, ${brand}, ${brand}cc)`,
                        }}
                    >
                        <HeartHandshake className="size-4" />
                        Create my page
                    </button>
                </form>
            </main>
        </div>
    );
}
