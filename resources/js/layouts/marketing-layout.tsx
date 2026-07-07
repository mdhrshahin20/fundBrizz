import { Link, usePage } from '@inertiajs/react';
import { Menu, Sprout, X } from 'lucide-react';
import { type ReactNode, useState } from 'react';
import { primaryCta } from '@/components/marketing';
import { dashboard, login, register } from '@/routes';
import { cn } from '@/lib/utils';

type MarketingPageProps = {
    auth: { user: unknown | null };
};

const NAV = [
    { label: 'Product', href: '/product' },
    { label: 'Features', href: '/features' },
    { label: 'Pricing', href: '/pricing' },
    { label: 'Blog', href: '/blog' },
    { label: 'Security', href: '/security' },
];

const FOOTER: { title: string; links: { label: string; href: string }[] }[] = [
    {
        title: 'Product',
        links: [
            { label: 'Features', href: '/features' },
            { label: 'Pricing', href: '/pricing' },
            { label: 'Integrations', href: '/integrations' },
            { label: 'Comparison', href: '/compare' },
        ],
    },
    {
        title: 'Use cases',
        links: [
            { label: 'Nonprofits', href: '/use-cases' },
            { label: 'Schools', href: '/use-cases' },
            { label: 'Faith', href: '/use-cases' },
            { label: 'Individuals', href: '/use-cases' },
        ],
    },
    {
        title: 'Company',
        links: [
            { label: 'About', href: '/about' },
            { label: 'Blog', href: '/blog' },
            { label: 'Security', href: '/security' },
            { label: 'Contact', href: '/contact' },
        ],
    },
];

function Wordmark() {
    return (
        <Link href="/" className="flex items-center gap-2">
            <span className="flex size-8 items-center justify-center rounded-lg bg-emerald-600 text-white">
                <Sprout className="size-5" />
            </span>
            <span className="text-lg font-semibold tracking-tight">Bloom</span>
        </Link>
    );
}

function Nav() {
    const { auth } = usePage<MarketingPageProps>().props;
    const { url } = usePage();
    const [open, setOpen] = useState(false);

    return (
        <header className="sticky top-0 z-50 border-b border-border/60 bg-background/80 backdrop-blur-md">
            <div className="mx-auto flex h-16 w-full max-w-6xl items-center justify-between px-6">
                <div className="flex items-center gap-8">
                    <Wordmark />
                    <nav className="hidden items-center gap-6 md:flex">
                        {NAV.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                className={cn(
                                    'text-sm font-medium text-muted-foreground transition hover:text-foreground',
                                    url.startsWith(item.href) &&
                                        'text-foreground',
                                )}
                            >
                                {item.label}
                            </Link>
                        ))}
                    </nav>
                </div>

                <div className="hidden items-center gap-3 md:flex">
                    {auth.user ? (
                        <Link
                            href={dashboard()}
                            className="text-sm font-medium text-muted-foreground transition hover:text-foreground"
                        >
                            Dashboard
                        </Link>
                    ) : (
                        <Link
                            href={login()}
                            className="text-sm font-medium text-muted-foreground transition hover:text-foreground"
                        >
                            Sign in
                        </Link>
                    )}
                    <Link href={register()} className={primaryCta}>
                        Start free
                    </Link>
                </div>

                <button
                    type="button"
                    onClick={() => setOpen((v) => !v)}
                    className="flex size-9 items-center justify-center rounded-lg text-muted-foreground hover:bg-muted md:hidden"
                    aria-label="Toggle menu"
                >
                    {open ? <X className="size-5" /> : <Menu className="size-5" />}
                </button>
            </div>

            {open && (
                <div className="border-t border-border bg-background md:hidden">
                    <div className="mx-auto flex max-w-6xl flex-col gap-1 px-6 py-4">
                        {NAV.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                onClick={() => setOpen(false)}
                                className="rounded-lg px-3 py-2 text-sm font-medium text-muted-foreground hover:bg-muted hover:text-foreground"
                            >
                                {item.label}
                            </Link>
                        ))}
                        <div className="mt-2 flex flex-col gap-2 border-t border-border pt-3">
                            <Link
                                href={login()}
                                className="rounded-lg px-3 py-2 text-sm font-medium text-muted-foreground hover:bg-muted"
                            >
                                Sign in
                            </Link>
                            <Link
                                href={register()}
                                className={cn(primaryCta, 'justify-center')}
                            >
                                Start free
                            </Link>
                        </div>
                    </div>
                </div>
            )}
        </header>
    );
}

function Footer() {
    return (
        <footer className="border-t border-border bg-muted/30">
            <div className="mx-auto w-full max-w-6xl px-6 py-16">
                <div className="grid gap-10 md:grid-cols-[1.5fr_repeat(3,1fr)]">
                    <div className="flex flex-col gap-4">
                        <Wordmark />
                        <p className="max-w-xs text-sm text-muted-foreground">
                            Raise more, manage less. The all-in-one fundraising
                            platform — your gateway, your funds, your donors'
                            trust, protected.
                        </p>
                    </div>
                    {FOOTER.map((col) => (
                        <div key={col.title} className="flex flex-col gap-3">
                            <h3 className="text-sm font-semibold">{col.title}</h3>
                            <ul className="flex flex-col gap-2">
                                {col.links.map((link) => (
                                    <li key={link.label}>
                                        <Link
                                            href={link.href}
                                            className="text-sm text-muted-foreground transition hover:text-foreground"
                                        >
                                            {link.label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </div>
                <div className="mt-12 flex flex-col items-start justify-between gap-3 border-t border-border pt-6 text-sm text-muted-foreground sm:flex-row sm:items-center">
                    <span>
                        © {new Date().getFullYear()} Bloom. Built for people
                        doing good.
                    </span>
                    <span>Your gateway. Your funds. Your data.</span>
                </div>
            </div>
        </footer>
    );
}

export default function MarketingLayout({ children }: { children: ReactNode }) {
    return (
        <div className="flex min-h-screen flex-col bg-background text-foreground">
            <Nav />
            <main className="flex-1">{children}</main>
            <Footer />
        </div>
    );
}
