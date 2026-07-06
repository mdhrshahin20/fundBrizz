import { Link } from '@inertiajs/react';
import { Check, Sprout } from 'lucide-react';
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
            <div className="relative hidden flex-col justify-between overflow-hidden bg-emerald-600 p-10 text-white lg:flex">
                <div
                    aria-hidden
                    className="pointer-events-none absolute inset-0"
                >
                    <div className="absolute -left-24 -top-24 size-96 rounded-full bg-emerald-400/30 blur-3xl" />
                    <div className="absolute bottom-[-6rem] right-[-4rem] size-96 rounded-full bg-emerald-800/40 blur-3xl" />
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
                    <h2 className="max-w-md text-balance text-3xl font-semibold leading-tight tracking-tight">
                        Fundraising that feels effortless.
                    </h2>
                    <ul className="flex flex-col gap-3">
                        {HIGHLIGHTS.map((h) => (
                            <li key={h} className="flex items-center gap-3">
                                <span className="flex size-6 shrink-0 items-center justify-center rounded-full bg-white/15">
                                    <Check className="size-3.5" />
                                </span>
                                <span className="text-sm text-emerald-50">
                                    {h}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>

                <blockquote className="relative z-10 max-w-md text-sm text-emerald-50/90">
                    “We moved off three tools and a spreadsheet. {BRAND} does all of
                    it.”
                    <footer className="mt-2 text-emerald-100/70">
                        — Director of Development, national nonprofit
                    </footer>
                </blockquote>
            </div>

            {/* Form panel */}
            <div className="flex flex-col items-center justify-center bg-background p-6 md:p-10">
                <div className="w-full max-w-sm">
                    {/* Mobile brand */}
                    <Link
                        href={home()}
                        className="mb-8 flex items-center justify-center gap-2 font-semibold lg:hidden"
                    >
                        <span className="flex size-9 items-center justify-center rounded-xl bg-emerald-600 text-white">
                            <Sprout className="size-5" />
                        </span>
                        {BRAND}
                    </Link>

                    <div className="mb-6 flex flex-col gap-2 text-center lg:text-left">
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
