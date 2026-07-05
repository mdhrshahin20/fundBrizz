import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import type { ComponentType, ReactNode } from 'react';
import { cn } from '@/lib/utils';

/** Shared building blocks for the Bloom marketing site. Emerald brand accent,
 *  neutral surfaces, dark-mode aware. */

export const primaryCta =
    'inline-flex items-center justify-center gap-2 rounded-full bg-emerald-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 focus-visible:ring-offset-background';

export const secondaryCta =
    'inline-flex items-center justify-center gap-2 rounded-full border border-border bg-background px-6 py-3 text-sm font-semibold text-foreground transition hover:bg-muted';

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
        <span className="inline-flex items-center gap-2 rounded-full border border-emerald-600/20 bg-emerald-500/10 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-400">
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
            <div aria-hidden className="pointer-events-none absolute inset-0 -z-10">
                <div className="absolute left-1/2 top-[-30%] size-[36rem] -translate-x-1/2 rounded-full bg-emerald-500/10 blur-3xl" />
            </div>
            <Container className="flex flex-col items-center gap-5 py-20 text-center sm:py-28">
                <Eyebrow>{eyebrow}</Eyebrow>
                <h1 className="max-w-3xl text-balance text-4xl font-semibold tracking-tight sm:text-5xl">
                    {title}
                </h1>
                {subtitle && (
                    <p className="max-w-2xl text-lg text-muted-foreground">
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
        <div className="flex size-11 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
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
