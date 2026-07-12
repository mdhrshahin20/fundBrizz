import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Check, Copy, ExternalLink, Users } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import {
    BrandAssets,
    money,
    Progress,
    PublicFooter,
} from '@/components/public-ui';
import type { PublicBranding } from '@/components/public-ui';

type Props = {
    tenant: { name: string; branding: PublicBranding };
    token: string;
    page: {
        title: string;
        fundraiser_name: string;
        story: string | null;
        goal_amount: number;
        raised: number;
        status: string;
        currency: string;
        public_url: string;
        donations_count: number;
    };
    campaign: { title: string; slug: string };
    donors: {
        name: string | null;
        amount: number;
        currency: string;
        donated_at: string | null;
    }[];
};

const controlClass =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus:outline-none focus:ring-2';

export default function P2PManage({
    tenant,
    token,
    page,
    campaign,
    donors,
}: Props) {
    const brand = tenant.branding.primary_color;
    const { flash } = usePage<{ flash: { status: string | null } }>().props;
    const pct =
        page.goal_amount > 0
            ? Math.min(100, Math.round((page.raised / page.goal_amount) * 100))
            : 0;
    const ring = { ['--tw-ring-color' as string]: brand };
    const [copied, setCopied] = useState(false);

    const form = useForm({
        title: page.title,
        goal_amount: String(page.goal_amount / 100),
        story: page.story ?? '',
        status: page.status,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch(`/fundraiser/${token}`, { preserveScroll: true });
    };

    const copyLink = () => {
        navigator.clipboard?.writeText(page.public_url).then(() => {
            setCopied(true);
            setTimeout(() => setCopied(false), 1500);
        });
    };

    return (
        <div
            className="min-h-screen bg-muted/30 text-foreground"
            style={{ fontFamily: tenant.branding.font_stack }}
        >
            <Head title={`Manage your page · ${tenant.name}`}>
                <meta name="robots" content="noindex" />
            </Head>
            <BrandAssets branding={tenant.branding} />

            <header className="border-b border-border bg-background">
                <div className="mx-auto flex h-14 max-w-3xl items-center gap-2 px-4">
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

            <main className="mx-auto flex max-w-3xl flex-col gap-6 px-4 py-8">
                <div>
                    <p className="text-sm text-muted-foreground">
                        Fundraiser dashboard
                    </p>
                    <h1 className="text-2xl font-bold tracking-tight">
                        Hi {page.fundraiser_name} 👋
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        You're raising money for{' '}
                        <Link
                            href={`/c/${campaign.slug}`}
                            className="font-medium hover:underline"
                            style={{ color: brand }}
                        >
                            {campaign.title}
                        </Link>
                        .
                    </p>
                </div>

                {flash.status && (
                    <div className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                        {flash.status}
                    </div>
                )}

                {/* Progress + share */}
                <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <div className="flex items-baseline justify-between">
                        <span className="text-2xl font-bold tabular-nums">
                            {money(page.raised, page.currency)}
                        </span>
                        <span className="text-sm text-muted-foreground">
                            of {money(page.goal_amount, page.currency)} · {pct}%
                        </span>
                    </div>
                    <Progress value={pct} brand={brand} className="h-2.5" />
                    <span className="flex items-center gap-1 text-xs text-muted-foreground">
                        <Users className="size-3.5" />
                        {page.donations_count}{' '}
                        {page.donations_count === 1
                            ? 'supporter'
                            : 'supporters'}
                    </span>

                    <div className="mt-1 flex flex-col gap-2 rounded-xl border border-dashed border-border p-4">
                        <span className="text-sm font-medium">
                            Share your page
                        </span>
                        <div className="flex flex-wrap gap-2">
                            <input
                                readOnly
                                value={page.public_url}
                                className={`${controlClass} flex-1 font-mono text-xs`}
                                onFocus={(e) => e.currentTarget.select()}
                            />
                            <button
                                type="button"
                                onClick={copyLink}
                                className="inline-flex h-10 items-center gap-1.5 rounded-md px-4 text-sm font-medium text-white"
                                style={{ background: brand }}
                            >
                                {copied ? (
                                    <Check className="size-4" />
                                ) : (
                                    <Copy className="size-4" />
                                )}
                                {copied ? 'Copied' : 'Copy link'}
                            </button>
                            <a
                                href={page.public_url}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex h-10 items-center gap-1.5 rounded-md border border-input px-4 text-sm font-medium hover:bg-muted"
                            >
                                <ExternalLink className="size-4" />
                                View
                            </a>
                        </div>
                    </div>
                </div>

                {/* Edit */}
                <form
                    onSubmit={submit}
                    className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm"
                >
                    <h2 className="text-sm font-medium">Edit your page</h2>
                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">
                            Page title
                        </label>
                        <input
                            className={controlClass}
                            style={ring}
                            value={form.data.title}
                            onChange={(e) =>
                                form.setData('title', e.target.value)
                            }
                        />
                        <InputError message={form.errors.title} />
                    </div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Your goal
                            </label>
                            <div className="relative">
                                <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-muted-foreground">
                                    $
                                </span>
                                <input
                                    type="number"
                                    min="1"
                                    className={`${controlClass} pl-7`}
                                    style={ring}
                                    value={form.data.goal_amount}
                                    onChange={(e) =>
                                        form.setData(
                                            'goal_amount',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <InputError message={form.errors.goal_amount} />
                        </div>
                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Status
                            </label>
                            <select
                                className={controlClass}
                                style={ring}
                                value={form.data.status}
                                onChange={(e) =>
                                    form.setData('status', e.target.value)
                                }
                            >
                                <option value="active">Active</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                    </div>
                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">
                            Your story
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
                    <div>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="inline-flex h-10 items-center rounded-full px-6 text-sm font-semibold text-white disabled:opacity-60"
                            style={{ background: brand }}
                        >
                            Save changes
                        </button>
                    </div>
                </form>

                {/* Donors */}
                <div className="rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <h2 className="mb-3 text-sm font-medium">
                        Your supporters ({donors.length})
                    </h2>
                    {donors.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No gifts yet — share your link to get started.
                        </p>
                    ) : (
                        <ul className="divide-y divide-border">
                            {donors.map((d, i) => (
                                <li
                                    key={i}
                                    className="flex items-center justify-between py-2.5 text-sm"
                                >
                                    <span className="font-medium">
                                        {d.name ?? 'Anonymous'}
                                    </span>
                                    <span className="flex items-center gap-3">
                                        <span className="tabular-nums">
                                            {money(d.amount, d.currency)}
                                        </span>
                                        {d.donated_at && (
                                            <span className="text-xs text-muted-foreground">
                                                {d.donated_at}
                                            </span>
                                        )}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </main>

            <PublicFooter tenant={tenant} />
        </div>
    );
}
