import { Loader2, Sparkles, X } from 'lucide-react';
import { useState } from 'react';
import { campaignDraft } from '@/routes/tenant/ai';

type Draft = {
    title?: string;
    summary?: string;
    story?: string;
    suggested_amounts?: number[];
};

type InsertPayload = { title?: string; summary?: string; story?: string };

/** Read Laravel's XSRF-TOKEN cookie for the CSRF header. */
function xsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

export function AiCampaignDrawer({
    open,
    onClose,
    currentTitle,
    onInsert,
}: {
    open: boolean;
    onClose: () => void;
    currentTitle: string;
    onInsert: (payload: InsertPayload) => void;
}) {
    const [brief, setBrief] = useState('');
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [draft, setDraft] = useState<Draft | null>(null);

    if (!open) {
        return null;
    }

    const generate = async () => {
        if (!brief.trim() || loading) {
            return;
        }

        setLoading(true);
        setError(null);
        setDraft(null);

        try {
            const res = await fetch(campaignDraft().url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({ brief, title: currentTitle }),
            });
            const data = await res.json();

            if (!data.available) {
                setError('AI is not enabled for this workspace yet.');
            } else if (!data.ok) {
                setError(
                    'The draft could not be generated — please try again.',
                );
            } else {
                setDraft(data.draft as Draft);
            }
        } catch {
            setError('Something went wrong. Please try again.');
        } finally {
            setLoading(false);
        }
    };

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
                        Draft with AI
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
                        <label className="text-sm font-medium">
                            What is this campaign about?
                        </label>
                        <textarea
                            rows={3}
                            value={brief}
                            onChange={(e) => setBrief(e.target.value)}
                            placeholder="e.g. Raise $10k to rebuild the community library after the flood — books, shelving, and a children's corner."
                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                        />
                    </div>

                    <button
                        type="button"
                        onClick={generate}
                        disabled={loading || !brief.trim()}
                        className="inline-flex h-10 items-center justify-center gap-2 self-start rounded-full bg-primary px-5 text-sm font-semibold text-primary-foreground hover:opacity-90 disabled:opacity-60"
                    >
                        {loading ? (
                            <Loader2 className="size-4 animate-spin" />
                        ) : (
                            <Sparkles className="size-4" />
                        )}
                        {loading ? 'Writing…' : 'Generate draft'}
                    </button>

                    {error && (
                        <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                            {error}
                        </div>
                    )}

                    {draft && (
                        <div className="flex flex-col gap-3">
                            {draft.title && (
                                <DraftField
                                    label="Title"
                                    value={draft.title}
                                    onUse={() =>
                                        onInsert({ title: draft.title })
                                    }
                                />
                            )}
                            {draft.summary && (
                                <DraftField
                                    label="Summary"
                                    value={draft.summary}
                                    onUse={() =>
                                        onInsert({ summary: draft.summary })
                                    }
                                />
                            )}
                            {draft.story && (
                                <DraftField
                                    label="Story"
                                    value={draft.story}
                                    onUse={() =>
                                        onInsert({ story: draft.story })
                                    }
                                    multiline
                                />
                            )}
                            {draft.suggested_amounts &&
                                draft.suggested_amounts.length > 0 && (
                                    <div>
                                        <div className="mb-1 text-xs font-medium text-muted-foreground">
                                            Suggested amounts
                                        </div>
                                        <div className="flex flex-wrap gap-1.5">
                                            {draft.suggested_amounts.map(
                                                (a) => (
                                                    <span
                                                        key={a}
                                                        className="rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium"
                                                    >
                                                        ${a}
                                                    </span>
                                                ),
                                            )}
                                        </div>
                                    </div>
                                )}
                        </div>
                    )}
                </div>

                {draft && (
                    <div className="flex items-center justify-between gap-3 border-t border-border px-5 py-3">
                        <span className="text-xs text-muted-foreground">
                            AI-generated — review before publishing.
                        </span>
                        <button
                            type="button"
                            onClick={() => {
                                onInsert({
                                    title: draft.title,
                                    summary: draft.summary,
                                    story: draft.story,
                                });
                                onClose();
                            }}
                            className="inline-flex h-9 items-center rounded-full bg-primary px-4 text-sm font-semibold text-primary-foreground hover:opacity-90"
                        >
                            Insert all
                        </button>
                    </div>
                )}
            </div>
        </div>
    );
}

function DraftField({
    label,
    value,
    onUse,
    multiline,
}: {
    label: string;
    value: string;
    onUse: () => void;
    multiline?: boolean;
}) {
    return (
        <div className="rounded-lg border border-border p-3">
            <div className="mb-1 flex items-center justify-between">
                <span className="text-xs font-medium text-muted-foreground">
                    {label}
                </span>
                <button
                    type="button"
                    onClick={onUse}
                    className="text-xs font-medium text-primary hover:underline"
                >
                    Use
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
