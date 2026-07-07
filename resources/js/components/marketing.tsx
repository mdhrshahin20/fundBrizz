import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import type { ComponentType, ReactNode } from 'react';
import { ConfettiDecor, OrbitArt } from '@/components/illustrations';
import { cn } from '@/lib/utils';

/** Shared building blocks for the Bloom marketing site. Emerald brand accent,
 *  neutral surfaces, dark-mode aware. */

export const primaryCta =
    'group inline-flex items-center justify-center gap-2 rounded-full bg-gradient-to-br from-emerald-500 to-teal-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-600/25 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-emerald-600/35 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 focus-visible:ring-offset-background';

export const secondaryCta =
    'inline-flex items-center justify-center gap-2 rounded-full border border-border bg-background/60 px-6 py-3 text-sm font-semibold text-foreground backdrop-blur transition-all duration-200 hover:-translate-y-0.5 hover:border-emerald-500/40 hover:bg-muted';

/** A soft, animated radial-glow field for section/hero backgrounds. */
export function GlowField({
    className,
    variant = 'default',
}: {
    className?: string;
    variant?: 'default' | 'top' | 'hero';
}) {
    return (
        <div
            aria-hidden
            className={cn(
                'pointer-events-none absolute inset-0 -z-10 overflow-hidden',
                className,
            )}
        >
            {variant === 'hero' ? (
                <>
                    <div className="animate-glow absolute -top-32 left-1/4 size-[36rem] rounded-full bg-emerald-500/20 blur-[100px]" />
                    <div className="animate-glow absolute -top-20 right-1/4 size-[30rem] rounded-full bg-teal-400/15 blur-[100px] [animation-delay:2s]" />
                    <div className="absolute inset-0 bg-[radial-gradient(closest-side,transparent,var(--color-background))]" />
                </>
            ) : (
                <div
                    className={cn(
                        'animate-glow absolute left-1/2 size-[36rem] -translate-x-1/2 rounded-full bg-emerald-500/10 blur-3xl',
                        variant === 'top' ? 'top-[-30%]' : 'top-[-10%]',
                    )}
                />
            )}
        </div>
    );
}

/** A faint dotted grid, fading toward the edges. Decorative only. */
export function GridPattern({ className }: { className?: string }) {
    return (
        <div
            aria-hidden
            className={cn(
                'pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(var(--color-border)_1px,transparent_1px)] [background-size:22px_22px] [mask-image:radial-gradient(ellipse_at_center,black,transparent_75%)]',
                className,
            )}
        />
    );
}

export function Container({
    className,
    children,
}: {
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('mx-auto w-full max-w-6xl px-6', className)}>
            {children}
        </div>
    );
}

export function Eyebrow({ children }: { children: ReactNode }) {
    return (
        <span className="inline-flex items-center gap-2 rounded-full border border-emerald-600/20 bg-emerald-500/10 py-1 pr-3 pl-2.5 text-xs font-semibold tracking-wide text-emerald-700 uppercase dark:text-emerald-400">
            <span className="relative flex size-1.5">
                <span className="absolute inline-flex size-full animate-ping rounded-full bg-emerald-500 opacity-75" />
                <span className="relative inline-flex size-1.5 rounded-full bg-emerald-500" />
            </span>
            {children}
        </span>
    );
}

export function SectionHeading({
    eyebrow,
    title,
    subtitle,
    center = false,
    className,
}: {
    eyebrow?: string;
    title: ReactNode;
    subtitle?: ReactNode;
    center?: boolean;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'flex flex-col gap-4',
                center && 'items-center text-center',
                className,
            )}
        >
            {eyebrow && <Eyebrow>{eyebrow}</Eyebrow>}
            <h2 className="max-w-3xl text-balance text-3xl font-semibold tracking-tight sm:text-4xl">
                {title}
            </h2>
            {subtitle && (
                <p
                    className={cn(
                        'max-w-2xl text-lg text-muted-foreground',
                        center && 'mx-auto',
                    )}
                >
                    {subtitle}
                </p>
            )}
        </div>
    );
}

export function Section({
    className,
    children,
    muted = false,
}: {
    className?: string;
    children: ReactNode;
    muted?: boolean;
}) {
    return (
        <section
            className={cn(
                'py-20 sm:py-28',
                muted && 'bg-muted/40',
                className,
            )}
        >
            <Container>{children}</Container>
        </section>
    );
}

export function PageHero({
    eyebrow,
    title,
    subtitle,
    children,
}: {
    eyebrow: string;
    title: ReactNode;
    subtitle?: ReactNode;
    children?: ReactNode;
}) {
    return (
        <section className="relative overflow-hidden border-b border-border/60">
            <GlowField variant="top" />
            <GridPattern className="opacity-40" />
            <ConfettiDecor className="hidden opacity-70 md:block" />
            <Container className="relative flex flex-col items-center gap-5 py-20 text-center sm:py-28">
                <div className="animate-rise">
                    <Eyebrow>{eyebrow}</Eyebrow>
                </div>
                <h1 className="animate-rise max-w-3xl text-4xl font-semibold tracking-tight text-balance [animation-delay:60ms] sm:text-5xl">
                    {title}
                </h1>
                {subtitle && (
                    <p className="animate-rise max-w-2xl text-lg text-muted-foreground [animation-delay:120ms]">
                        {subtitle}
                    </p>
                )}
                {children}
            </Container>
        </section>
    );
}

export function FeatureIcon({
    icon: Icon,
}: {
    icon: ComponentType<{ className?: string }>;
}) {
    return (
        <div className="flex size-11 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500/15 to-teal-500/10 text-emerald-600 ring-1 ring-emerald-500/20 dark:text-emerald-400">
            <Icon className="size-5" />
        </div>
    );
}

export function TextLink({
    href,
    children,
}: {
    href: string;
    children: ReactNode;
}) {
    return (
        <Link
            href={href}
            className="inline-flex items-center gap-1 text-sm font-semibold text-emerald-700 transition hover:gap-2 dark:text-emerald-400"
        >
            {children}
            <ArrowRight className="size-4" />
        </Link>
    );
}

export function CTABand({
    headline,
    subhead,
    primaryLabel,
    primaryHref,
    secondaryLabel,
    secondaryHref,
}: {
    headline: string;
    subhead: string;
    primaryLabel: string;
    primaryHref: string;
    secondaryLabel?: string;
    secondaryHref?: string;
}) {
    return (
        <section className="py-20 sm:py-28">
            <Container>
                <div className="relative overflow-hidden rounded-3xl border border-emerald-600/20 bg-gradient-to-br from-emerald-600 to-teal-700 px-6 py-16 text-center shadow-xl sm:px-16">
                    <div
                        aria-hidden
                        className="pointer-events-none absolute -right-16 -top-16 size-64 rounded-full bg-white/10 blur-3xl"
                    />
                    <div
                        aria-hidden
                        className="pointer-events-none absolute -bottom-20 -left-16 size-64 rounded-full bg-white/10 blur-3xl"
                    />
                    {/* Vector art flanking the CTA */}
                    <OrbitArt
                        tone="light"
                        className="pointer-events-none absolute -left-16 top-1/2 hidden w-64 -translate-y-1/2 opacity-30 lg:block"
                    />
                    <OrbitArt
                        tone="light"
                        className="pointer-events-none absolute -right-16 top-1/2 hidden w-64 -translate-y-1/2 opacity-30 lg:block"
                    />
                    <div className="relative mx-auto flex max-w-2xl flex-col items-center gap-6">
                        <h2 className="text-balance text-3xl font-semibold tracking-tight text-white sm:text-4xl">
                            {headline}
                        </h2>
                        <p className="text-lg text-emerald-50">{subhead}</p>
                        <div className="flex flex-wrap items-center justify-center gap-3">
                            <Link
                                href={primaryHref}
                                className="inline-flex items-center justify-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-emerald-700 shadow-sm transition hover:bg-emerald-50"
                            >
                                {primaryLabel}
                                <ArrowRight className="size-4" />
                            </Link>
                            {secondaryLabel && secondaryHref && (
                                <Link
                                    href={secondaryHref}
                                    className="inline-flex items-center justify-center gap-2 rounded-full border border-white/30 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/10"
                                >
                                    {secondaryLabel}
                                </Link>
                            )}
                        </div>
                    </div>
                </div>
            </Container>
        </section>
    );
}
