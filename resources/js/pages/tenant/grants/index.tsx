import { Head } from '@inertiajs/react';
import { Check, Copy, FileText, Loader2, Sparkles } from 'lucide-react';
import { useState } from 'react';
import { grant as grantRoute } from '@/routes/tenant/ai';

type CampaignOption = { id: number; title: string };

type Section = { heading: string; body: string };

type Proposal = { title?: string; sections?: Section[] };

type Props = {
    aiAvailable: boolean;
    campaigns: CampaignOption[];
};

const controlClass =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-ring';

const textareaClass =
    'w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none';

/** Read Laravel's XSRF-TOKEN cookie for the CSRF header. */
function xsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function proposalToText(proposal: Proposal): string {
    const parts: string[] = [];

    if (proposal.title) {
        parts.push(proposal.title.toUpperCase(), '');
    }

    (proposal.sections ?? []).forEach((s) => {
        parts.push(s.heading, s.body, '');
    });

    return parts.join('\n').trim();
}

export default function GrantWriter({ aiAvailable, campaigns }: Props) {
    const [project, setProject] = useState('');
    const [funder, setFunder] = useState('');
    const [amount, setAmount] = useState('');
    const [campaignId, setCampaignId] = useState('');
    const [focus, setFocus] = useState('');
    const [instructions, setInstructions] = useState('');

    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [proposal, setProposal] = useState<Proposal | null>(null);
    const [copiedAll, setCopiedAll] = useState(false);

    const generate = async () => {
        if (loading || !project.trim()) {
            return;
        }

        setLoading(true);
        setError(null);
        setProposal(null);
        setCopiedAll(false);

        try {
            const res = await fetch(grantRoute().url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    project,
                    funder,
                    amount: amount ? Number(amount) : null,
                    focus,
                    instructions,
                    campaign_id: campaignId ? Number(campaignId) : null,
                }),
            });
            const data = await res.json();

            if (!data.available) {
                setError('AI is not enabled for this workspace yet.');
            } else if (!data.ok) {
                setError('The proposal could not be generated — try again.');
            } else {
                setProposal(data.proposal as Proposal);
            }
        } catch {
            setError('Something went wrong. Please try again.');
        } finally {
            setLoading(false);
        }
    };

    const copyAll = async () => {
        if (!proposal) {
            return;
        }

        try {
            await navigator.clipboard.writeText(proposalToText(proposal));
            setCopiedAll(true);
            window.setTimeout(() => setCopiedAll(false), 1500);
        } catch {
            setCopiedAll(false);
        }
    };

    return (
        <>
            <Head title="Grant writer" />

            <div className="mx-auto flex max-w-6xl flex-col gap-6">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <Sparkles className="size-5 text-primary" />
                        AI grant writer
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Describe the grant and get a structured, editable
                        first-draft proposal — grounded in your organization and
                        campaigns, never invented.
                    </p>
                </div>

                {!aiAvailable && (
                    <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        AI features aren't enabled for your workspace yet. Ask
                        your platform administrator to configure an AI provider.
                    </div>
                )}

                <div className="grid gap-6 lg:grid-cols-[380px_1fr]">
                    {/* Brief */}
                    <form
                        className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm"
                        onSubmit={(e) => {
                            e.preventDefault();
                            void generate();
                        }}
                    >
                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Project / program name
                            </label>
                            <input
                                className={controlClass}
                                placeholder="e.g. After-school literacy program"
                                value={project}
                                onChange={(e) => setProject(e.target.value)}
                            />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-1.5">
                                <label className="text-sm font-medium">
                                    Funder{' '}
                                    <span className="text-muted-foreground">
                                        (optional)
                                    </span>
                                </label>
                                <input
                                    className={controlClass}
                                    placeholder="e.g. Ford Foundation"
                                    value={funder}
                                    onChange={(e) => setFunder(e.target.value)}
                                />
                            </div>
                            <div className="grid gap-1.5">
                                <label className="text-sm font-medium">
                                    Amount{' '}
                                    <span className="text-muted-foreground">
                                        (optional)
                                    </span>
                                </label>
                                <input
                                    type="number"
                                    min="0"
                                    className={controlClass}
                                    placeholder="50000"
                                    value={amount}
                                    onChange={(e) => setAmount(e.target.value)}
                                />
                            </div>
                        </div>

                        {campaigns.length > 0 && (
                            <div className="grid gap-1.5">
                                <label className="text-sm font-medium">
                                    Related campaign{' '}
                                    <span className="text-muted-foreground">
                                        (optional)
                                    </span>
                                </label>
                                <select
                                    className={controlClass}
                                    value={campaignId}
                                    onChange={(e) =>
                                        setCampaignId(e.target.value)
                                    }
                                >
                                    <option value="">No campaign</option>
                                    {campaigns.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.title}
                                        </option>
                                    ))}
                                </select>
                                <p className="text-xs text-muted-foreground">
                                    Its real metrics (goal, raised, donors) will
                                    be available to reference.
                                </p>
                            </div>
                        )}

                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Focus & background
                            </label>
                            <textarea
                                rows={5}
                                className={textareaClass}
                                placeholder="Who you serve, the need you address, what this grant would fund, and any outcomes you can point to."
                                value={focus}
                                onChange={(e) => setFocus(e.target.value)}
                            />
                        </div>

                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Extra guidance{' '}
                                <span className="text-muted-foreground">
                                    (optional)
                                </span>
                            </label>
                            <textarea
                                rows={2}
                                className={textareaClass}
                                placeholder="e.g. Emphasize measurable outcomes; keep each section short."
                                value={instructions}
                                onChange={(e) =>
                                    setInstructions(e.target.value)
                                }
                            />
                        </div>

                        <button
                            type="submit"
                            disabled={loading || !aiAvailable || !project.trim()}
                            className="inline-flex h-10 items-center justify-center gap-2 rounded-full bg-primary px-5 text-sm font-semibold text-primary-foreground hover:opacity-90 disabled:opacity-60"
                        >
                            {loading ? (
                                <Loader2 className="size-4 animate-spin" />
                            ) : (
                                <Sparkles className="size-4" />
                            )}
                            {loading ? 'Drafting…' : 'Draft proposal'}
                        </button>

                        {error && (
                            <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                                {error}
                            </div>
                        )}
                    </form>

                    {/* Proposal */}
                    <div className="min-h-[400px] rounded-2xl border border-border bg-card p-6 shadow-sm">
                        {!proposal && !loading && (
                            <div className="flex h-full min-h-[350px] flex-col items-center justify-center gap-3 text-center text-muted-foreground">
                                <FileText className="size-10 opacity-40" />
                                <p className="max-w-xs text-sm">
                                    Your drafted proposal will appear here,
                                    section by section, ready to refine and copy.
                                </p>
                            </div>
                        )}

                        {loading && (
                            <div className="flex h-full min-h-[350px] flex-col items-center justify-center gap-3 text-muted-foreground">
                                <Loader2 className="size-7 animate-spin" />
                                <p className="text-sm">
                                    Writing your proposal…
                                </p>
                            </div>
                        )}

                        {proposal && !loading && (
                            <div className="flex flex-col gap-5">
                                <div className="flex flex-wrap items-start justify-between gap-3 border-b border-border pb-4">
                                    <h2 className="text-lg font-semibold">
                                        {proposal.title ?? 'Grant proposal'}
                                    </h2>
                                    <button
                                        type="button"
                                        onClick={copyAll}
                                        className="inline-flex h-9 items-center gap-1.5 rounded-full border border-input px-4 text-sm font-medium hover:bg-muted"
                                    >
                                        {copiedAll ? (
                                            <Check className="size-4" />
                                        ) : (
                                            <Copy className="size-4" />
                                        )}
                                        {copiedAll
                                            ? 'Copied'
                                            : 'Copy full proposal'}
                                    </button>
                                </div>

                                {(proposal.sections ?? []).map((section, i) => (
                                    <ProposalSection
                                        key={i}
                                        section={section}
                                    />
                                ))}

                                <p className="text-xs text-muted-foreground">
                                    AI-generated first draft. Review every claim
                                    and replace any [placeholder] with your own
                                    verified figures before submitting.
                                </p>
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

function ProposalSection({ section }: { section: Section }) {
    const [copied, setCopied] = useState(false);

    const handleCopy = async () => {
        try {
            await navigator.clipboard.writeText(
                `${section.heading}\n${section.body}`,
            );
            setCopied(true);
            window.setTimeout(() => setCopied(false), 1500);
        } catch {
            setCopied(false);
        }
    };

    return (
        <div>
            <div className="mb-1 flex items-center justify-between gap-3">
                <h3 className="text-sm font-semibold tracking-wide text-primary uppercase">
                    {section.heading}
                </h3>
                <button
                    type="button"
                    onClick={handleCopy}
                    className="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground hover:text-foreground"
                >
                    {copied ? (
                        <Check className="size-3.5" />
                    ) : (
                        <Copy className="size-3.5" />
                    )}
                    {copied ? 'Copied' : 'Copy'}
                </button>
            </div>
            <p className="text-sm whitespace-pre-line text-foreground">
                {section.body}
            </p>
        </div>
    );
}
