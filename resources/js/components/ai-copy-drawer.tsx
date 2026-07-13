import { Check, Copy, Loader2, Sparkles, X } from 'lucide-react';
import { useState } from 'react';
import { copy as copyRoute } from '@/routes/tenant/ai';

type CopyKind = 'email' | 'thank_you' | 'social';

type CopyResult = {
    subject?: string;
    body?: string;
    posts?: string[];
};

type InsertPayload = { subject?: string; body?: string };

type CampaignOption = { id: number; title: string };

const KINDS: { value: CopyKind; label: string }[] = [
    { value: 'email', label: 'Fundraising email' },
    { value: 'thank_you', label: 'Thank-you note' },
    { value: 'social', label: 'Social posts' },
];

const TONES = ['warm', 'urgent', 'formal', 'playful', 'grateful'];

/** Read Laravel's XSRF-TOKEN cookie for the CSRF header. */
function xsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

const controlClass =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-ring';

export function AiCopyDrawer({
    open,
    onClose,
    campaigns = [],
    onInsert,
}: {
    open: boolean;
    onClose: () => void;
    campaigns?: CampaignOption[];
    /** Only offered for email/thank-you copy that maps onto subject/body fields. */
    onInsert?: (payload: InsertPayload) => void;
}) {
    const [kind, setKind] = useState<CopyKind>('email');
    const [tone, setTone] = useState('warm');
    const [campaignId, setCampaignId] = useState<string>('');
    const [instructions, setInstructions] = useState('');
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [result, setResult] = useState<CopyResult | null>(null);

    if (!open) {
        return null;
    }

    const generate = async () => {
        if (loading) {
            return;
        }

        setLoading(true);
        setError(null);
        setResult(null);

        try {
            const res = await fetch(copyRoute().url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    kind,
                    tone,
                    instructions,
                    campaign_id: campaignId ? Number(campaignId) : null,
                }),
            });
            const responseData = await res.json();

            if (!responseData.available) {
                setError('AI is not enabled for this workspace yet.');
            } else if (!responseData.ok) {
                setError('The copy could not be generated — please try again.');
            } else {
                setResult(responseData.copy as CopyResult);
            }
        } catch {
            setError('Something went wrong. Please try again.');
        } finally {
            setLoading(false);
        }
    };

    const canInsert = onInsert && (kind === 'email' || kind === 'thank_you');

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            onClick={onClose}
        >
            <div
                className="flex max-h-[85vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-border bg-card shadow-xl"
                onClick={(e) => e.stopPropagation()}
            >
                <div className="flex items-center justify-between border-b border-border px-5 py-4">
                    <h2 className="flex items-center gap-2 font-semibold">
                        <Sparkles className="size-4.5 text-primary" />
                        Write with AI
                    </h2>
                    <button
                        type="button"
                        onClick={onClose}
                        className="text-muted-foreground hover:text-foreground"
                        aria-label="Close"
                    >
                        <X className="size-5" />
                    </button>
                </div>

                <div className="flex flex-col gap-4 overflow-y-auto p-5">
                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">Type</label>
                        <div className="flex flex-wrap gap-1.5">
                            {KINDS.map((k) => (
                                <button
                                    key={k.value}
                                    type="button"
                                    onClick={() => {
                                        setKind(k.value);
                                        setResult(null);
                                    }}
                                    className={`rounded-full border px-3 py-1.5 text-sm font-medium transition ${
                                        kind === k.value
                                            ? 'border-primary bg-primary text-primary-foreground'
                                            : 'border-input hover:bg-muted'
                                    }`}
                                >
                                    {k.label}
                                </button>
                            ))}
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">Tone</label>
                            <select
                                className={controlClass}
                                value={tone}
                                onChange={(e) => setTone(e.target.value)}
                            >
                                {TONES.map((t) => (
                                    <option key={t} value={t}>
                                        {t.charAt(0).toUpperCase() + t.slice(1)}
                                    </option>
                                ))}
                            </select>
                        </div>

                        {campaigns.length > 0 && (
                            <div className="grid gap-1.5">
                                <label className="text-sm font-medium">
                                    Campaign{' '}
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
                            </div>
                        )}
                    </div>

                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">
                            Anything specific?{' '}
                            <span className="text-muted-foreground">
                                (optional)
                            </span>
                        </label>
                        <textarea
                            rows={3}
                            value={instructions}
                            onChange={(e) => setInstructions(e.target.value)}
                            placeholder="e.g. Mention our year-end match, keep it under 150 words, address lapsed donors."
                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                        />
                    </div>

                    <button
                        type="button"
                        onClick={generate}
                        disabled={loading}
                        className="inline-flex h-10 items-center justify-center gap-2 self-start rounded-full bg-primary px-5 text-sm font-semibold text-primary-foreground hover:opacity-90 disabled:opacity-60"
                    >
                        {loading ? (
                            <Loader2 className="size-4 animate-spin" />
                        ) : (
                            <Sparkles className="size-4" />
                        )}
                        {loading ? 'Writing…' : 'Generate'}
                    </button>

                    {error && (
                        <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                            {error}
                        </div>
                    )}

                    {result && (
                        <div className="flex flex-col gap-3">
                            {result.subject && (
                                <CopyField
                                    label="Subject"
                                    value={result.subject}
                                />
                            )}
                            {result.body && (
                                <CopyField
                                    label={
                                        kind === 'thank_you'
                                            ? 'Thank-you note'
                                            : 'Body'
                                    }
                                    value={result.body}
                                    multiline
                                />
                            )}
                            {result.posts &&
                                result.posts.map((post, i) => (
                                    <CopyField
                                        key={i}
                                        label={`Post ${i + 1}`}
                                        value={post}
                                        multiline
                                    />
                                ))}
                        </div>
                    )}
                </div>

                {result && (
                    <div className="flex items-center justify-between gap-3 border-t border-border px-5 py-3">
                        <span className="text-xs text-muted-foreground">
                            AI-generated — review before sending.
                        </span>
                        {canInsert && (
                            <button
                                type="button"
                                onClick={() => {
                                    onInsert({
                                        subject: result.subject,
                                        body: result.body,
                                    });
                                    onClose();
                                }}
                                className="inline-flex h-9 items-center rounded-full bg-primary px-4 text-sm font-semibold text-primary-foreground hover:opacity-90"
                            >
                                Insert into composer
                            </button>
                        )}
                    </div>
                )}
            </div>
        </div>
    );
}

function CopyField({
    label,
    value,
    multiline,
}: {
    label: string;
    value: string;
    multiline?: boolean;
}) {
    const [copied, setCopied] = useState(false);

    const handleCopy = async () => {
        try {
            await navigator.clipboard.writeText(value);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 1500);
        } catch {
            setCopied(false);
        }
    };

    return (
        <div className="rounded-lg border border-border p-3">
            <div className="mb-1 flex items-center justify-between">
                <span className="text-xs font-medium text-muted-foreground">
                    {label}
                </span>
                <button
                    type="button"
                    onClick={handleCopy}
                    className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                >
                    {copied ? (
                        <Check className="size-3.5" />
                    ) : (
                        <Copy className="size-3.5" />
                    )}
                    {copied ? 'Copied' : 'Copy'}
                </button>
            </div>
            <p
                className={`text-sm ${multiline ? 'whitespace-pre-line' : ''} text-foreground`}
            >
                {value}
            </p>
        </div>
    );
}
