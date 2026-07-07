import { Link } from '@inertiajs/react';
import { Check, HeartHandshake, Repeat, Sparkles, Sprout } from 'lucide-react';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

const BRAND = 'Bloom';

const HIGHLIGHTS = [
    'Accept donations worldwide in minutes',
    'Donor CRM, recurring gifts & automated receipts',
    'Your payment gateway, your funds — always',
];

export default function AuthBrandLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="grid min-h-svh lg:grid-cols-2">
            {/* Brand panel */}
            <div className="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-emerald-600 via-emerald-600 to-teal-700 p-10 text-white lg:flex">
                {/* Animated ambience */}
                <div aria-hidden className="pointer-events-none absolute inset-0">
                    <div className="animate-glow absolute -top-24 -left-24 size-96 rounded-full bg-emerald-300/30 blur-3xl" />
                    <div className="animate-glow absolute right-[-4rem] bottom-[-6rem] size-96 rounded-full bg-teal-900/40 blur-3xl [animation-delay:2s]" />
                    <div className="absolute inset-0 bg-[radial-gradient(white_1px,transparent_1px)] opacity-[0.07] [background-size:22px_22px]" />
                </div>

                <Link
                    href={home()}
                    className="relative z-10 flex items-center gap-2 text-lg font-semibold"
                >
                    <span className="flex size-9 items-center justify-center rounded-xl bg-white/15 backdrop-blur">
                        <Sprout className="size-5" />
                    </span>
                    {BRAND}
                </Link>

                <div className="relative z-10 flex flex-col gap-8">
                    <h2 className="max-w-md text-4xl leading-tight font-semibold tracking-tight text-balance">
                        Fundraising that feels effortless.
                    </h2>
                    <ul className="flex flex-col gap-3">
                        {HIGHLIGHTS.map((h) => (
                            <li key={h} className="flex items-center gap-3">
                                <span className="flex size-6 shrink-0 items-center justify-center rounded-full bg-white/15 ring-1 ring-white/20">
                                    <Check className="size-3.5" />
                                </span>
                                <span className="text-sm text-emerald-50">
                                    {h}
                                </span>
                            </li>
                        ))}
                    </ul>

                    {/* Floating glass product snippets */}
                    <div className="relative mt-2 h-40 max-w-md">
                        <div className="animate-float absolute left-0 top-0 w-64 rounded-2xl border border-white/15 bg-white/10 p-4 shadow-xl backdrop-blur-md">
                            <div className="mb-2 flex items-center justify-between text-xs text-emerald-50/90">
                                <span className="font-medium text-white">
                                    Clean water fund
                                </span>
                                <span>74%</span>
                            </div>
                            <div className="h-2 w-full overflow-hidden rounded-full bg-white/20">
                                <div className="h-full w-3/4 rounded-full bg-white" />
                            </div>
                            <div className="mt-2 text-sm font-semibold text-white">
                                $18,420 raised
                            </div>
                        </div>
                        <div className="animate-float-slow absolute right-0 top-16 flex items-center gap-2 rounded-2xl border border-white/15 bg-white/10 px-4 py-3 shadow-xl backdrop-blur-md [animation-delay:1s]">
                            <span className="flex size-8 items-center justify-center rounded-full bg-white/20">
                                <Repeat className="size-4" />
                            </span>
                            <div className="text-xs">
                                <div className="text-emerald-50/80">
                                    New monthly gift
                                </div>
                                <div className="font-semibold text-white">
                                    Ada L. · $50/mo
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <blockquote className="relative z-10 max-w-md text-sm text-emerald-50/90">
                    <HeartHandshake className="mb-2 size-5 text-emerald-100/80" />
                    “We moved off three tools and a spreadsheet. {BRAND} does all of
                    it.”
                    <footer className="mt-2 text-emerald-100/70">
                        — Director of Development, national nonprofit
                    </footer>
                </blockquote>
            </div>

            {/* Form panel */}
            <div className="relative flex flex-col items-center justify-center bg-background p-6 md:p-10">
                <div
                    aria-hidden
                    className="pointer-events-none absolute inset-0 bg-[radial-gradient(var(--color-border)_1px,transparent_1px)] opacity-60 [background-size:24px_24px] [mask-image:radial-gradient(ellipse_at_center,black,transparent_70%)]"
                />
                <div className="animate-rise relative w-full max-w-sm">
                    {/* Mobile brand */}
                    <Link
                        href={home()}
                        className="mb-8 flex items-center justify-center gap-2 font-semibold lg:hidden"
                    >
                        <span className="flex size-9 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-md shadow-emerald-600/25">
                            <Sprout className="size-5" />
                        </span>
                        {BRAND}
                    </Link>

                    <div className="mb-6 flex flex-col gap-2 text-center lg:text-left">
                        <div className="mx-auto mb-1 hidden size-11 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500/15 to-teal-500/10 text-emerald-600 ring-1 ring-emerald-500/20 lg:flex lg:mx-0 dark:text-emerald-400">
                            <Sparkles className="size-5" />
                        </div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {title}
                        </h1>
                        {description && (
                            <p className="text-sm text-balance text-muted-foreground">
                                {description}
                            </p>
                        )}
                    </div>

                    {children}
                </div>
            </div>
        </div>
    );
}
