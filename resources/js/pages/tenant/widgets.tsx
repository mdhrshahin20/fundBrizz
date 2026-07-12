import { Head } from '@inertiajs/react';
import {
    Check,
    Code2,
    Copy,
    CreditCard,
    ExternalLink,
    Gauge,
    Megaphone,
    MousePointerClick,
    QrCode,
    Users,
} from 'lucide-react';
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
    brandColor: string;
};

type WidgetType = 'card' | 'thermometer' | 'ticker' | 'qr' | 'popup';
type MountType = 'script' | 'iframe';

type WidgetMeta = {
    value: WidgetType;
    label: string;
    desc: string;
    icon: typeof CreditCard;
    path: string;
    w: number;
    h: number;
};

const WIDGETS: WidgetMeta[] = [
    {
        value: 'card',
        label: 'Donation card',
        desc: 'Full card with progress and preset amounts.',
        icon: CreditCard,
        path: '',
        w: 420,
        h: 520,
    },
    {
        value: 'thermometer',
        label: 'Goal thermometer',
        desc: 'Compact live progress bar.',
        icon: Gauge,
        path: '/thermometer',
        w: 460,
        h: 210,
    },
    {
        value: 'ticker',
        label: 'Recent donors',
        desc: 'Rotating feed of the latest gifts.',
        icon: Users,
        path: '/ticker',
        w: 460,
        h: 150,
    },
    {
        value: 'qr',
        label: 'QR code',
        desc: 'Scan-to-donate code for print or screen.',
        icon: QrCode,
        path: '/qr',
        w: 300,
        h: 360,
    },
    {
        value: 'popup',
        label: 'Popup button',
        desc: 'A floating button that opens the card.',
        icon: MousePointerClick,
        path: '',
        w: 420,
        h: 520,
    },
];

export default function Widgets({ campaigns, baseUrl, brandColor }: Props) {
    const [selectedId, setSelectedId] = useState<number | null>(
        campaigns[0]?.id ?? null,
    );
    const [widget, setWidget] = useState<WidgetType>('card');
    const [mount, setMount] = useState<MountType>('script');
    const [color, setColor] = useState<string>(brandColor);
    const [copied, setCopied] = useState(false);

    const campaign = campaigns.find((c) => c.id === selectedId) ?? null;
    const meta = WIDGETS.find((w) => w.value === widget) ?? WIDGETS[0];
    const isPopup = widget === 'popup';
    const effectiveMount: MountType = isPopup ? 'script' : mount;

    // Only pass a colour override when it differs from the tenant brand.
    const customColor =
        color.toLowerCase() !== brandColor.toLowerCase()
            ? color.replace('#', '')
            : null;

    const previewUrl = useMemo(() => {
        if (!campaign) {
            return '';
        }

        const q = customColor ? `?color=${customColor}` : '';

        return `${baseUrl}/embed/c/${campaign.slug}${meta.path}${q}`;
    }, [campaign, baseUrl, meta.path, customColor]);

    const snippet = useMemo(() => {
        if (!campaign) {
            return '';
        }

        const colorAttr = customColor ? ` data-color="${color}"` : '';
        const colorQuery = customColor ? `?color=${customColor}` : '';

        if (isPopup) {
            return `<div class="fundraise-widget" data-campaign="${campaign.slug}" data-widget="popup" data-label="Donate"${colorAttr}></div>
<script src="${baseUrl}/embed.js" async></script>`;
        }

        if (effectiveMount === 'iframe') {
            return `<iframe
  src="${baseUrl}/embed/c/${campaign.slug}${meta.path}${colorQuery}"
  style="width:100%;max-width:${meta.w}px;height:${meta.h}px;border:0;overflow:hidden"
  scrolling="no"
  title="Donate to ${campaign.title}"
  loading="lazy"
></iframe>`;
        }

        const widgetAttr = widget === 'card' ? '' : ` data-widget="${widget}"`;

        return `<div class="fundraise-widget" data-campaign="${campaign.slug}"${widgetAttr}${colorAttr}></div>
<script src="${baseUrl}/embed.js" async></script>`;
    }, [
        campaign,
        widget,
        isPopup,
        effectiveMount,
        meta,
        baseUrl,
        color,
        customColor,
    ]);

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
                        Drop a branded fundraising widget onto any website. Pick
                        a type, copy the snippet, and paste it into your page.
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
                            {/* Widget type */}
                            <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                                <label className="text-sm font-medium">
                                    Widget type
                                </label>
                                <div className="mt-3 grid gap-2 sm:grid-cols-2">
                                    {WIDGETS.map((w) => {
                                        const Icon = w.icon;

                                        return (
                                            <button
                                                key={w.value}
                                                onClick={() =>
                                                    setWidget(w.value)
                                                }
                                                className={`flex items-start gap-3 rounded-xl border p-3 text-left transition ${
                                                    w.value === widget
                                                        ? 'border-foreground/20 bg-muted'
                                                        : 'border-border hover:bg-muted/50'
                                                }`}
                                            >
                                                <span className="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                                    <Icon className="size-4" />
                                                </span>
                                                <span>
                                                    <span className="block text-sm font-medium">
                                                        {w.label}
                                                    </span>
                                                    <span className="block text-xs text-muted-foreground">
                                                        {w.desc}
                                                    </span>
                                                </span>
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>

                            {/* Campaign + theming */}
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

                                <div className="mt-4 flex items-center justify-between gap-4 border-t border-border pt-4">
                                    <div>
                                        <span className="text-sm font-medium">
                                            Accent colour
                                        </span>
                                        <p className="text-xs text-muted-foreground">
                                            Defaults to your brand colour.
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        {customColor && (
                                            <button
                                                onClick={() =>
                                                    setColor(brandColor)
                                                }
                                                className="text-xs text-muted-foreground hover:text-foreground"
                                            >
                                                Reset
                                            </button>
                                        )}
                                        <input
                                            type="color"
                                            value={color}
                                            onChange={(e) =>
                                                setColor(e.target.value)
                                            }
                                            className="size-9 cursor-pointer rounded-md border border-border bg-transparent p-0.5"
                                            aria-label="Accent colour"
                                        />
                                    </div>
                                </div>
                            </div>

                            {/* Snippet */}
                            <div className="rounded-2xl border border-border bg-card p-5 shadow-sm">
                                <div className="mb-3 flex items-center justify-between">
                                    <label className="text-sm font-medium">
                                        Snippet
                                    </label>
                                    {!isPopup && (
                                        <div className="flex rounded-lg border border-border p-0.5 text-xs font-medium">
                                            {(
                                                [
                                                    ['script', 'Script'],
                                                    ['iframe', 'iframe'],
                                                ] as const
                                            ).map(([value, label]) => (
                                                <button
                                                    key={value}
                                                    onClick={() =>
                                                        setMount(value)
                                                    }
                                                    className={`rounded-md px-3 py-1 transition ${
                                                        effectiveMount === value
                                                            ? 'bg-muted text-foreground'
                                                            : 'text-muted-foreground hover:text-foreground'
                                                    }`}
                                                >
                                                    {label}
                                                </button>
                                            ))}
                                        </div>
                                    )}
                                </div>

                                <div className="relative">
                                    <pre className="overflow-x-auto rounded-lg bg-foreground/95 p-4 text-xs leading-relaxed text-background">
                                        <code>{snippet}</code>
                                    </pre>
                                    <Button
                                        size="sm"
                                        variant="secondary"
                                        onClick={copy}
                                        className="absolute top-2 right-2"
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
                                    {isPopup
                                        ? 'The button floats where you place the div and opens the donation card in a modal.'
                                        : effectiveMount === 'script'
                                          ? 'The script tag auto-sizes the widget and lets you place multiple widgets on one page.'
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
                                    {previewUrl && (
                                        <a
                                            href={previewUrl}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
                                        >
                                            Open
                                            <ExternalLink className="size-3" />
                                        </a>
                                    )}
                                </div>
                                {previewUrl && (
                                    <iframe
                                        key={previewUrl}
                                        src={previewUrl}
                                        title="Widget preview"
                                        className="w-full rounded-xl border-0 bg-transparent"
                                        style={{ height: meta.h }}
                                        scrolling="no"
                                    />
                                )}
                                {isPopup && (
                                    <p className="mt-3 text-center text-xs text-muted-foreground">
                                        Shown above is the card your popup
                                        button opens.
                                    </p>
                                )}
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}
