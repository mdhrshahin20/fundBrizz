import { Head } from '@inertiajs/react';
import { Check, Code2, Copy, ExternalLink, Megaphone } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Button } from '@/components/ui/button';

type WidgetCampaign = {
    id: number;
    title: string;
    slug: string;
    status: string;
};

type Props = {
    campaigns: WidgetCampaign[];
    baseUrl: string;
};

type WidgetType = 'script' | 'iframe';

export default function Widgets({ campaigns, baseUrl }: Props) {
    const [selectedId, setSelectedId] = useState<number | null>(
        campaigns[0]?.id ?? null,
    );
    const [type, setType] = useState<WidgetType>('script');
    const [copied, setCopied] = useState(false);

    const campaign = campaigns.find((c) => c.id === selectedId) ?? null;

    const cardUrl = campaign ? `${baseUrl}/embed/c/${campaign.slug}` : '';

    const snippet = useMemo(() => {
        if (!campaign) {
            return '';
        }
        if (type === 'iframe') {
            return `<iframe
  src="${cardUrl}"
  style="width:100%;max-width:420px;height:520px;border:0;overflow:hidden"
  scrolling="no"
  title="Donate to ${campaign.title}"
  loading="lazy"
></iframe>`;
        }
        return `<div class="fundraise-widget" data-campaign="${campaign.slug}"></div>
<script src="${baseUrl}/embed.js" async></script>`;
    }, [campaign, type, cardUrl, baseUrl]);

    const copy = () => {
        navigator.clipboard.writeText(snippet).then(() => {
            setCopied(true);
            setTimeout(() => setCopied(false), 1800);
        });
    };

    return (
        <>
            <Head title="Embed widgets" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Embed widgets
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Drop a branded donation card onto any website. Copy the
                        snippet and paste it into your page's HTML.
                    </p>
                </div>

                {campaigns.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-border py-16 text-center">
                        <div className="flex size-11 items-center justify-center rounded-full bg-muted text-muted-foreground">
                            <Megaphone className="size-5" />
                        </div>
                        <p className="text-sm text-muted-foreground">
                            Publish an active campaign to generate an embed
                            widget.
                        </p>
                    </div>
                ) : (
                    <div className="grid gap-6 lg:grid-cols-5">
                        {/* Builder */}
                        <div className="flex flex-col gap-5 lg:col-span-3">
                            <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                                <label className="text-sm font-medium">
                                    Campaign
                                </label>
                                <div className="mt-2 flex flex-col gap-1.5">
                                    {campaigns.map((c) => (
                                        <button
                                            key={c.id}
                                            onClick={() => setSelectedId(c.id)}
                                            className={`flex items-center justify-between rounded-lg border px-3 py-2.5 text-left text-sm transition ${
                                                c.id === selectedId
                                                    ? 'border-foreground/20 bg-muted'
                                                    : 'border-border hover:bg-muted/50'
                                            }`}
                                        >
                                            <span className="truncate font-medium">
                                                {c.title}
                                            </span>
                                            <span className="ml-3 shrink-0 rounded-full bg-background px-2 py-0.5 text-xs text-muted-foreground">
                                                {c.status}
                                            </span>
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                                <div className="mb-3 flex items-center justify-between">
                                    <label className="text-sm font-medium">
                                        Embed type
                                    </label>
                                    <div className="flex rounded-lg border border-border p-0.5 text-xs font-medium">
                                        {(
                                            [
                                                ['script', 'Script (auto-size)'],
                                                ['iframe', 'Plain iframe'],
                                            ] as const
                                        ).map(([value, label]) => (
                                            <button
                                                key={value}
                                                onClick={() => setType(value)}
                                                className={`rounded-md px-3 py-1 transition ${
                                                    type === value
                                                        ? 'bg-muted text-foreground'
                                                        : 'text-muted-foreground hover:text-foreground'
                                                }`}
                                            >
                                                {label}
                                            </button>
                                        ))}
                                    </div>
                                </div>

                                <div className="relative">
                                    <pre className="overflow-x-auto rounded-lg bg-foreground/95 p-4 text-xs leading-relaxed text-background">
                                        <code>{snippet}</code>
                                    </pre>
                                    <Button
                                        size="sm"
                                        variant="secondary"
                                        onClick={copy}
                                        className="absolute right-2 top-2"
                                    >
                                        {copied ? (
                                            <>
                                                <Check className="size-3.5" />
                                                Copied
                                            </>
                                        ) : (
                                            <>
                                                <Copy className="size-3.5" />
                                                Copy
                                            </>
                                        )}
                                    </Button>
                                </div>

                                <p className="mt-3 flex items-start gap-2 text-xs text-muted-foreground">
                                    <Code2 className="mt-0.5 size-3.5 shrink-0" />
                                    {type === 'script'
                                        ? 'The script tag auto-sizes the widget and lets you place multiple campaigns on one page.'
                                        : 'A plain iframe works anywhere HTML is allowed, including site builders that block scripts.'}
                                </p>
                            </div>
                        </div>

                        {/* Live preview */}
                        <div className="lg:col-span-2">
                            <div className="sticky top-6 rounded-2xl border border-border bg-muted/40 p-5 shadow-sm">
                                <div className="mb-3 flex items-center justify-between">
                                    <span className="text-sm font-medium">
                                        Live preview
                                    </span>
                                    {cardUrl && (
                                        <a
                                            href={cardUrl}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
                                        >
                                            Open
                                            <ExternalLink className="size-3" />
                                        </a>
                                    )}
                                </div>
                                {cardUrl && (
                                    <iframe
                                        key={cardUrl}
                                        src={cardUrl}
                                        title="Widget preview"
                                        className="h-[520px] w-full rounded-xl border-0 bg-transparent"
                                        scrolling="no"
                                    />
                                )}
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}
