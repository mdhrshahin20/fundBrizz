import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Mail, Send } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import {
    settings as settingsRoute,
    template as templateRoute,
    test as testRoute,
} from '@/routes/tenant/emails';

type Template = {
    key: string;
    label: string;
    audience: string;
    description: string;
    subject: string;
    body: string;
    enabled: boolean;
};

type Branding = {
    primary_color: string;
    logo_url: string | null;
    email_header_url: string | null;
};

type Props = {
    settings: {
        enabled: boolean;
        from_name: string;
        from_address: string | null;
        reply_to: string | null;
    };
    templates: Template[];
    tags: string[];
    sampleContext: Record<string, string>;
    branding: Branding;
};

const controlClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring';

function escapeHtml(s: string): string {
    return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function fillTags(text: string, ctx: Record<string, string>): string {
    return text.replace(
        /\{\{\s*(\w+)\s*\}\}/g,
        (_m, k) => ctx[k] ?? `{{ ${k} }}`,
    );
}

export default function Emails({
    settings,
    templates,
    tags,
    sampleContext,
    branding,
}: Props) {
    const { flash } = usePage<{
        flash: { status: string | null; error: string | null };
    }>().props;

    const [activeKey, setActiveKey] = useState(templates[0]?.key ?? '');
    const active = templates.find((t) => t.key === activeKey) ?? templates[0];

    return (
        <>
            <Head title="Email notifications" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Email notifications
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Configure the emails your donors and team receive, and
                        preview them live.
                    </p>
                </div>

                {flash.status && (
                    <div className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                        {flash.status}
                    </div>
                )}
                {flash.error && (
                    <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                        {flash.error}
                    </div>
                )}

                <SettingsCard settings={settings} />

                <div className="grid gap-6 lg:grid-cols-[280px_minmax(0,1fr)]">
                    {/* Template list */}
                    <nav className="flex flex-col gap-2">
                        {templates.map((t) => (
                            <button
                                key={t.key}
                                type="button"
                                onClick={() => setActiveKey(t.key)}
                                className={cn(
                                    'flex flex-col gap-0.5 rounded-xl border p-3 text-left transition-colors',
                                    t.key === activeKey
                                        ? 'border-ring bg-muted/60'
                                        : 'border-border hover:bg-muted/40',
                                )}
                            >
                                <span className="flex items-center gap-2 text-sm font-medium">
                                    <Mail className="size-4" />
                                    {t.label}
                                </span>
                                <span className="text-xs text-muted-foreground">
                                    To: {t.audience}
                                    {!t.enabled && ' · Off'}
                                </span>
                            </button>
                        ))}
                    </nav>

                    {active && (
                        <TemplateEditor
                            key={active.key}
                            template={active}
                            tags={tags}
                            sampleContext={sampleContext}
                            branding={branding}
                        />
                    )}
                </div>
            </div>
        </>
    );
}

function SettingsCard({ settings }: { settings: Props['settings'] }) {
    const form = useForm({
        enabled: settings.enabled,
        from_name: settings.from_name ?? '',
        from_address: settings.from_address ?? '',
        reply_to: settings.reply_to ?? '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch(settingsRoute().url, { preserveScroll: true });
    };

    return (
        <form
            onSubmit={submit}
            className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm"
        >
            <div className="flex items-center justify-between">
                <h2 className="text-sm font-medium">Sender settings</h2>
                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        className="size-4"
                        checked={form.data.enabled}
                        onChange={(e) =>
                            form.setData('enabled', e.target.checked)
                        }
                    />
                    Notifications enabled
                </label>
            </div>
            <div className="grid gap-4 sm:grid-cols-3">
                <div className="grid gap-2">
                    <Label htmlFor="from_name">From name</Label>
                    <Input
                        id="from_name"
                        value={form.data.from_name}
                        onChange={(e) =>
                            form.setData('from_name', e.target.value)
                        }
                    />
                    <InputError message={form.errors.from_name} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="from_address">From address</Label>
                    <Input
                        id="from_address"
                        type="email"
                        placeholder="hello@your-org.org"
                        value={form.data.from_address}
                        onChange={(e) =>
                            form.setData('from_address', e.target.value)
                        }
                    />
                    <InputError message={form.errors.from_address} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="reply_to">Reply-to</Label>
                    <Input
                        id="reply_to"
                        type="email"
                        value={form.data.reply_to}
                        onChange={(e) =>
                            form.setData('reply_to', e.target.value)
                        }
                    />
                    <InputError message={form.errors.reply_to} />
                </div>
            </div>
            <div>
                <Button type="submit" size="sm" disabled={form.processing}>
                    Save settings
                </Button>
            </div>
        </form>
    );
}

function TemplateEditor({
    template,
    tags,
    sampleContext,
    branding,
}: {
    template: Template;
    tags: string[];
    sampleContext: Record<string, string>;
    branding: Branding;
}) {
    const [subject, setSubject] = useState(template.subject);
    const [body, setBody] = useState(template.body);
    const [enabled, setEnabled] = useState(template.enabled);
    const [processing, setProcessing] = useState(false);
    const bodyRef = useRef<HTMLTextAreaElement>(null);

    const insertTag = (tag: string) => {
        const el = bodyRef.current;
        const token = `{{ ${tag} }}`;

        if (!el) {
            setBody((b) => b + token);

            return;
        }

        const start = el.selectionStart;
        const end = el.selectionEnd;
        setBody((b) => b.slice(0, start) + token + b.slice(end));
        requestAnimationFrame(() => {
            el.focus();
            el.selectionStart = el.selectionEnd = start + token.length;
        });
    };

    const save = () => {
        setProcessing(true);
        router.patch(
            templateRoute(template.key).url,
            { subject, body, enabled },
            {
                preserveScroll: true,
                preserveState: true,
                onFinish: () => setProcessing(false),
            },
        );
    };

    const sendTest = () => {
        router.post(testRoute(template.key).url, {}, { preserveScroll: true });
    };

    const previewDoc = useMemo(() => {
        const bodyHtml = escapeHtml(fillTags(body, sampleContext)).replace(
            /\n/g,
            '<br>',
        );
        const header = branding.email_header_url
            ? `<tr><td><img src="${branding.email_header_url}" style="display:block;width:100%;height:auto"></td></tr>`
            : `<tr><td style="background:${branding.primary_color};padding:24px 32px">${
                  branding.logo_url
                      ? `<img src="${branding.logo_url}" style="max-height:40px;display:block">`
                      : `<span style="color:#fff;font-size:18px;font-weight:700">${escapeHtml(sampleContext.organization ?? '')}</span>`
              }</td></tr>`;

        return `<!doctype html><html><body style="margin:0;background:#f3f4f6;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 0"><tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fff;border-radius:12px;overflow:hidden">
${header}
<tr><td style="padding:32px;color:#111827;font-size:15px;line-height:1.6">${bodyHtml}</td></tr>
<tr><td style="padding:20px 32px;border-top:1px solid #e5e7eb;color:#9ca3af;font-size:12px">Sent by ${escapeHtml(sampleContext.organization ?? '')}</td></tr>
</table></td></tr></table></body></html>`;
    }, [body, sampleContext, branding]);

    return (
        <div className="grid gap-6 xl:grid-cols-2">
            {/* Editor */}
            <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                <div className="flex items-center justify-between">
                    <div>
                        <h2 className="text-sm font-medium">
                            {template.label}
                        </h2>
                        <p className="text-xs text-muted-foreground">
                            {template.description}
                        </p>
                    </div>
                    <label className="flex items-center gap-2 text-xs">
                        <input
                            type="checkbox"
                            className="size-4"
                            checked={enabled}
                            onChange={(e) => setEnabled(e.target.checked)}
                        />
                        On
                    </label>
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="subject">Subject</Label>
                    <input
                        id="subject"
                        className={controlClass}
                        value={subject}
                        onChange={(e) => setSubject(e.target.value)}
                    />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="body">Body</Label>
                    <textarea
                        id="body"
                        ref={bodyRef}
                        rows={9}
                        className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-sm focus:ring-1 focus:ring-ring focus:outline-none"
                        value={body}
                        onChange={(e) => setBody(e.target.value)}
                    />
                </div>

                <div className="flex flex-col gap-1.5">
                    <span className="text-xs text-muted-foreground">
                        Insert a merge tag:
                    </span>
                    <div className="flex flex-wrap gap-1.5">
                        {tags.map((tag) => (
                            <button
                                key={tag}
                                type="button"
                                onClick={() => insertTag(tag)}
                                className="rounded-full border border-border px-2.5 py-0.5 font-mono text-xs text-muted-foreground hover:border-ring hover:text-foreground"
                            >
                                {`{{ ${tag} }}`}
                            </button>
                        ))}
                    </div>
                </div>

                <div className="flex items-center gap-2">
                    <Button size="sm" onClick={save} disabled={processing}>
                        {processing ? 'Saving…' : 'Save template'}
                    </Button>
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={sendTest}
                        type="button"
                    >
                        <Send className="size-3.5" />
                        Send test
                    </Button>
                </div>
            </div>

            {/* Live preview */}
            <div className="flex flex-col gap-2">
                <span className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                    Preview
                </span>
                <div className="overflow-hidden rounded-2xl border border-border bg-card">
                    <div className="border-b border-border bg-muted/40 px-4 py-2 text-sm">
                        <span className="text-muted-foreground">Subject: </span>
                        <span className="font-medium">
                            {fillTags(subject, sampleContext)}
                        </span>
                    </div>
                    <iframe
                        title="Email preview"
                        className="h-[520px] w-full bg-white"
                        srcDoc={previewDoc}
                    />
                </div>
            </div>
        </div>
    );
}
