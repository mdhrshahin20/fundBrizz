import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, HeartHandshake, LayoutGrid } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { cn } from '@/lib/utils';

export type PublicBranding = {
    primary_color: string;
    secondary_color?: string | null;
    logo_url: string | null;
    banner_url?: string | null;
    favicon_url: string | null;
    font_stack: string;
    font_google: string | null;
    tagline?: string | null;
};

export type PublicTenant = { name: string; branding: PublicBranding };

export type PublicCampaign = {
    title: string;
    slug: string;
    summary: string | null;
    goal_amount: number;
    currency: string;
    status?: string;
    image_url: string | null;
    raised: number;
    donations_count: number;
    deadline?: string | null;
};

export function money(
    cents: number,
    currency = 'USD',
    compact = false,
): string {
    return new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency,
        notation: compact ? 'compact' : 'standard',
        maximumFractionDigits: compact ? 1 : 0,
    }).format(cents / 100);
}

export function percentFunded(
    c: Pick<PublicCampaign, 'raised' | 'goal_amount'>,
): number {
    return c.goal_amount > 0
        ? Math.min(100, Math.round((c.raised / c.goal_amount) * 100))
        : 0;
}

/** Whether a workspace staff member is signed in (drives the Dashboard shortcut). */
export function useStaff(): boolean {
    return Boolean(
        usePage<{ auth: { user: { id: number } | null } }>().props.auth?.user,
    );
}

/** Fires `onEnter` once when the element first scrolls into view. */
function useInView<T extends HTMLElement>(
    onEnter: () => void,
    threshold = 0.2,
) {
    const ref = useRef<T>(null);
    useEffect(() => {
        const el = ref.current;

        if (!el || typeof IntersectionObserver === 'undefined') {
            onEnter();

            return;
        }

        const io = new IntersectionObserver(
            (entries) => {
                if (entries[0]?.isIntersecting) {
                    onEnter();
                    io.disconnect();
                }
            },
            { threshold },
        );
        io.observe(el);

        return () => io.disconnect();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    return ref;
}

/** Head assets shared by every public page: favicon + web font. */
export function BrandAssets({ branding }: { branding: PublicBranding }) {
    return (
        <Head>
            {branding.favicon_url && (
                <link rel="icon" href={branding.favicon_url} />
            )}
            {branding.font_google && (
                <link
                    rel="stylesheet"
                    href={`https://fonts.googleapis.com/css2?family=${branding.font_google}&display=swap`}
                />
            )}
        </Head>
    );
}

/** Number that eases from 0 to `value` when scrolled into view. */
export function CountUp({
    value,
    format,
    className,
}: {
    value: number;
    format?: (n: number) => string;
    className?: string;
}) {
    const [n, setN] = useState(0);
    const ref = useInView<HTMLSpanElement>(() => {
        const start = performance.now();
        const dur = 1100;
        const tick = (t: number) => {
            const p = Math.min(1, (t - start) / dur);
            const eased = 1 - Math.pow(1 - p, 3);
            setN(Math.round(value * eased));

            if (p < 1) {
                requestAnimationFrame(tick);
            }
        };
        requestAnimationFrame(tick);
    }, 0.4);

    return (
        <span ref={ref} className={className}>
            {format ? format(n) : n.toLocaleString()}
        </span>
    );
}

/** Fades + rises its children into view on scroll. */
export function Reveal({
    children,
    delay = 0,
    className,
}: {
    children: React.ReactNode;
    delay?: number;
    className?: string;
}) {
    const [visible, setVisible] = useState(false);
    const ref = useInView<HTMLDivElement>(() => setVisible(true), 0.12);

    return (
        <div
            ref={ref}
            style={{ transitionDelay: `${delay}ms` }}
            className={cn(
                'transition-all duration-700 ease-out',
                visible
                    ? 'translate-y-0 opacity-100'
                    : 'translate-y-6 opacity-0',
                className,
            )}
        >
            {children}
        </div>
    );
}

/** Progress bar that grows from 0 to `value`% when scrolled into view. */
export function Progress({
    value,
    brand,
    className,
}: {
    value: number;
    brand: string;
    className?: string;
}) {
    const [w, setW] = useState(0);
    const ref = useInView<HTMLDivElement>(() => setW(value), 0.2);

    return (
        <div
            ref={ref}
            className={cn(
                'h-2 w-full overflow-hidden rounded-full bg-black/5 dark:bg-white/10',
                className,
            )}
        >
            <div
                className="h-full rounded-full transition-[width] duration-1000 ease-out"
                style={{
                    width: `${w}%`,
                    backgroundImage: `linear-gradient(90deg, ${brand}, ${brand}bb)`,
                }}
            />
        </div>
    );
}

function NavLink({
    href,
    active,
    children,
}: {
    href: string;
    active?: boolean;
    children: React.ReactNode;
}) {
    return (
        <Link
            href={href}
            className={cn(
                'rounded-full px-3 py-1.5 text-sm font-medium transition-colors',
                active
                    ? 'bg-muted text-foreground'
                    : 'text-muted-foreground hover:text-foreground',
            )}
        >
            {children}
        </Link>
    );
}

/** Sticky, blurred public navigation shared across the tenant's public pages. */
export function PublicNav({
    tenant,
    campaignsUrl,
    active,
    donateHref,
}: {
    tenant: PublicTenant;
    campaignsUrl: string;
    active?: 'home' | 'campaigns';
    donateHref?: string;
}) {
    const staff = useStaff();
    const brand = tenant.branding.primary_color;

    return (
        <header className="sticky top-0 z-20 border-b border-border/60 bg-background/70 backdrop-blur-xl">
            <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4">
                <Link href="/" className="flex items-center gap-2.5">
                    {tenant.branding.logo_url ? (
                        <img
                            src={tenant.branding.logo_url}
                            alt=""
                            className="size-8 rounded-lg object-cover"
                        />
                    ) : (
                        <span
                            className="flex size-8 items-center justify-center rounded-lg text-sm font-bold text-white"
                            style={{ background: brand }}
                        >
                            {tenant.name.charAt(0).toUpperCase()}
                        </span>
                    )}
                    <span className="font-semibold tracking-tight">
                        {tenant.name}
                    </span>
                </Link>

                <nav className="hidden items-center gap-1 sm:flex">
                    <NavLink href="/" active={active === 'home'}>
                        Home
                    </NavLink>
                    <NavLink
                        href={campaignsUrl}
                        active={active === 'campaigns'}
                    >
                        Campaigns
                    </NavLink>
                </nav>

                <div className="flex items-center gap-2">
                    {staff && (
                        <Link
                            href="/dashboard"
                            className="inline-flex h-9 items-center gap-1.5 rounded-full border border-input px-3.5 text-sm font-medium hover:bg-muted"
                        >
                            <LayoutGrid className="size-4" />
                            <span className="hidden sm:inline">Dashboard</span>
                        </Link>
                    )}
                    <Link
                        href={donateHref ?? campaignsUrl}
                        className="inline-flex h-9 items-center gap-1.5 rounded-full px-4 text-sm font-semibold text-white shadow-sm transition-transform hover:scale-[1.03]"
                        style={{
                            backgroundImage: `linear-gradient(135deg, ${brand}, ${brand}cc)`,
                        }}
                    >
                        <HeartHandshake className="size-4" />
                        Donate
                    </Link>
                </div>
            </div>
        </header>
    );
}

/** A modern campaign card with image zoom, funded badge and animated progress. */
export function CampaignCard({
    campaign,
    brand,
}: {
    campaign: PublicCampaign;
    brand: string;
}) {
    const pct = percentFunded(campaign);
    const done = campaign.status === 'completed';

    return (
        <Link
            href={`/c/${campaign.slug}`}
            className="group flex flex-col overflow-hidden rounded-3xl border border-border/70 bg-card shadow-sm transition-all duration-300 hover:-translate-y-1.5 hover:shadow-2xl"
        >
            <div className="relative aspect-[16/10] overflow-hidden">
                {campaign.image_url ? (
                    <img
                        src={campaign.image_url}
                        alt=""
                        className="size-full object-cover transition-transform duration-500 group-hover:scale-105"
                    />
                ) : (
                    <div
                        className="size-full"
                        style={{
                            backgroundImage: `linear-gradient(135deg, ${brand}, ${brand}22)`,
                        }}
                    />
                )}
                <span
                    className="absolute top-3 left-3 rounded-full bg-white/90 px-2.5 py-1 text-xs font-bold shadow-sm backdrop-blur"
                    style={{ color: brand }}
                >
                    {pct}% funded
                </span>
                {done && (
                    <span className="absolute top-3 right-3 rounded-full bg-black/70 px-2.5 py-1 text-xs font-medium text-white backdrop-blur">
                        Completed
                    </span>
                )}
                <div className="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-black/30 to-transparent" />
            </div>

            <div className="flex flex-1 flex-col gap-3 p-5">
                <h3 className="leading-snug font-semibold tracking-tight">
                    {campaign.title}
                </h3>
                {campaign.summary && (
                    <p className="line-clamp-2 text-sm text-muted-foreground">
                        {campaign.summary}
                    </p>
                )}
                <div className="mt-auto flex flex-col gap-2 pt-1">
                    <Progress value={pct} brand={brand} />
                    <div className="flex items-baseline justify-between text-sm">
                        <span className="font-semibold tabular-nums">
                            {money(campaign.raised, campaign.currency)}
                            <span className="ml-1 font-normal text-muted-foreground">
                                raised
                            </span>
                        </span>
                        <span className="text-xs text-muted-foreground">
                            {money(campaign.goal_amount, campaign.currency)}{' '}
                            goal
                        </span>
                    </div>
                    <div className="flex items-center justify-between border-t border-border/60 pt-3 text-xs text-muted-foreground">
                        <span className="flex items-center gap-1">
                            <HeartHandshake className="size-3.5" />
                            {campaign.donations_count}{' '}
                            {campaign.donations_count === 1 ? 'gift' : 'gifts'}
                        </span>
                        <span
                            className="inline-flex items-center gap-1 font-semibold transition-all group-hover:gap-2"
                            style={{ color: brand }}
                        >
                            {done ? 'View' : 'Donate'}
                            <ArrowRight className="size-3.5" />
                        </span>
                    </div>
                </div>
            </div>
        </Link>
    );
}

/** Shared footer. */
export function PublicFooter({ tenant }: { tenant: PublicTenant }) {
    return (
        <footer className="border-t border-border/60 py-10">
            <div className="mx-auto flex max-w-6xl flex-col items-center gap-1 px-4 text-center">
                <span className="text-sm font-medium">{tenant.name}</span>
                <span className="text-xs text-muted-foreground">
                    © {tenant.name} · Every gift makes a difference
                </span>
            </div>
        </footer>
    );
}
