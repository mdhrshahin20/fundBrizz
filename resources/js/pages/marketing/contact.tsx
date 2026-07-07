import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, Rocket } from 'lucide-react';
import { useState } from 'react';
import { Container, PageHero, primaryCta } from '@/components/marketing';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { register } from '@/routes';

export default function Contact() {
    const [submitted, setSubmitted] = useState(false);

    return (
        <>
            <Head title="Contact & demo — Bloom" />

            <PageHero
                eyebrow="Get started"
                title="Let’s get you raising."
                subtitle="Start free in minutes, or book a walkthrough with our team."
            />

            <section className="pb-20 sm:pb-28">
                <Container>
                    <div className="grid gap-6 lg:grid-cols-[1fr_1.2fr]">
                        {/* Just start */}
                        <div className="flex flex-col gap-5 rounded-2xl border border-border bg-card p-8 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:border-emerald-500/30 hover:shadow-xl hover:shadow-emerald-600/5">
                            <div className="flex size-11 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                <Rocket className="size-5" />
                            </div>
                            <div>
                                <h2 className="text-xl font-semibold">
                                    Just start
                                </h2>
                                <p className="mt-2 text-muted-foreground">
                                    No demo needed. Sign up and publish today —
                                    it takes about five minutes.
                                </p>
                            </div>
                            <Link
                                href={register()}
                                className={`${primaryCta} self-start`}
                            >
                                Start free
                            </Link>
                        </div>

                        {/* Book a demo */}
                        <div className="flex flex-col gap-5 rounded-2xl border border-border bg-card p-8 shadow-sm">
                            <div>
                                <h2 className="text-xl font-semibold">
                                    Want a walkthrough?
                                </h2>
                                <p className="mt-2 text-muted-foreground">
                                    See Bloom on your own campaign, live.
                                </p>
                            </div>

                            {submitted ? (
                                <div className="flex items-start gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-sm text-emerald-700 dark:text-emerald-400">
                                    <CheckCircle2 className="mt-0.5 size-5 shrink-0" />
                                    <p>
                                        Thanks — we’ll be in touch within one
                                        business day. In the meantime, you can{' '}
                                        <Link
                                            href={register()}
                                            className="font-semibold underline"
                                        >
                                            start free
                                        </Link>
                                        .
                                    </p>
                                </div>
                            ) : (
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        setSubmitted(true);
                                    }}
                                    className="flex flex-col gap-4"
                                >
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="name">Name</Label>
                                            <Input id="name" required />
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="email">
                                                Work email
                                            </Label>
                                            <Input
                                                id="email"
                                                type="email"
                                                required
                                            />
                                        </div>
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="org">Organization</Label>
                                        <Input id="org" required />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="raising">
                                            What are you raising for?
                                        </Label>
                                        <Input id="raising" />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="volume">
                                            Expected monthly volume{' '}
                                            <span className="text-muted-foreground">
                                                (optional)
                                            </span>
                                        </Label>
                                        <Input id="volume" />
                                    </div>
                                    <Button
                                        type="submit"
                                        className="self-start bg-emerald-600 text-white hover:bg-emerald-700"
                                    >
                                        Request my demo
                                    </Button>
                                </form>
                            )}
                        </div>
                    </div>
                </Container>
            </section>
        </>
    );
}
