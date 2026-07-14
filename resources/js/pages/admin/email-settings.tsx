import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Bold,
    Check,
    Heading,
    Italic,
    Link2,
    Mail,
    Monitor,
    RotateCcw,
    Smartphone,
} from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { edit as settingsEdit } from '@/routes/admin/settings';
import {
    template as emailTemplate,
    test as emailTest,
    update as emailUpdate,
} from '@/routes/admin/settings/email';

type MailConfig = {
    provider: string;
    from_name: string | null;
    from_address: string | null;
    host: string | null;
    port: string | null;
    username: string | null;
    encryption: string | null;
    password_set: boolean;
};

type Template = {
    key: string;
    name: string;
    trigger: string;
    variables: string[];
    subject: string | null;
    body: string | null;
};

type Props = {
    mail: MailConfig;
    presets: Record<string, { host: string; port: number }>;
    templates: Template[];
};

const selectClass =
    'h-9 rounded-md border border-input bg-transparent px-2 text-sm';

// Sample values used to render the live preview.
const SAMPLE: Record<string, string> = {
    workspace: 'Acme Inc',
    days_left: '3',
    amount: '$49.00',
    number: 'INV-000123',
    plan: 'Pro',
};

function interpolate(text: string): string {
    return text.replace(
        /{{\s*(\w+)\s*}}/g,
        (_, k) => SAMPLE[k] ?? `{{ ${k} }}`,
    );
}

/** Render just the branded email body inside its shell (subject shown separately). */
function previewBody(body: string): string {
    const rendered =
        interpolate(body) ||
        '<p style="color:#a1a1aa;font-style:italic">Your email body preview appears here as you type. HTML and {{ variables }} are supported.</p>';

    return `<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#f4f4f5;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#18181b;">
  <div style="padding:24px 16px;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:16px;padding:32px;box-shadow:0 1px 3px rgba(0,0,0,.06);">
      <div style="height:6px;width:48px;background:#10b981;border-radius:999px;margin-bottom:24px;"></div>
      <div style="font-size:15px;line-height:1.7;color:#3f3f46;">${rendered}</div>
      <a href="#" style="display:inline-block;margin-top:28px;background:#10b981;color:#ffffff;text-decoration:none;font-weight:600;font-size:15px;padding:12px 22px;border-radius:10px;">Choose a plan</a>
    </div>
    <p style="text-align:center;font-size:12px;color:#a1a1aa;margin-top:20px;">Sent by your platform · Unsubscribe</p>
  </div>
</body></html>`;
}

export default function EmailSettings({ mail, presets, templates }: Props) {
    const [testEmail, setTestEmail] = useState('');
    const [selected, setSelected] = useState(templates[0]?.key ?? '');

    const form = useForm({
        provider: mail.provider ?? 'log',
        from_name: mail.from_name ?? '',
        from_address: mail.from_address ?? '',
        host: mail.host ?? '',
        port: mail.port ?? '587',
        username: mail.username ?? '',
        password: '',
        encryption: mail.encryption ?? 'tls',
    });

    const usesSmtp = form.data.provider !== 'log';
    const active = templates.find((t) => t.key === selected) ?? templates[0];

    const save = (e: React.FormEvent) => {
        e.preventDefault();
        form.put(emailUpdate().url, { preserveScroll: true });
    };

    const chooseProvider = (provider: string) => {
        form.setData('provider', provider);
        const preset = presets[provider];

        if (preset) {
            form.setData('host', preset.host);
            form.setData('port', String(preset.port));
        }
    };

    const sendTest = () => {
        if (!testEmail) {
return;
}

        router.post(
            emailTest().url,
            { email: testEmail },
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Email settings" />

            <div className="flex flex-col gap-6">
                <Link
                    href={settingsEdit()}
                    className="flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    Back to settings
                </Link>

                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Email settings
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Configure how transactional emails are sent and design
                        their templates.
                    </p>
                </div>

                {/* Transport */}
                <form
                    onSubmit={save}
                    className="flex flex-col gap-5 rounded-2xl border border-border bg-card p-6 shadow-sm"
                >
                    <div className="grid gap-1.5">
                        <Label>Sending provider</Label>
                        <div className="flex flex-wrap gap-2">
                            {[
                                { id: 'log', label: 'Log (dev)' },
                                { id: 'smtp', label: 'Custom SMTP' },
                                { id: 'ses', label: 'Amazon SES' },
                                { id: 'brevo', label: 'Brevo' },
                            ].map((p) => (
                                <button
                                    key={p.id}
                                    type="button"
                                    onClick={() => chooseProvider(p.id)}
                                    className={cn(
                                        'rounded-lg border px-3 py-1.5 text-sm font-medium transition',
                                        form.data.provider === p.id
                                            ? 'border-foreground bg-foreground text-background'
                                            : 'border-border text-muted-foreground hover:text-foreground',
                                    )}
                                >
                                    {p.label}
                                </button>
                            ))}
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <Label htmlFor="from_name">From name</Label>
                            <Input
                                id="from_name"
                                value={form.data.from_name}
                                onChange={(e) =>
                                    form.setData('from_name', e.target.value)
                                }
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="from_address">From address</Label>
                            <Input
                                id="from_address"
                                type="email"
                                value={form.data.from_address}
                                onChange={(e) =>
                                    form.setData('from_address', e.target.value)
                                }
                            />
                            <InputError message={form.errors.from_address} />
                        </div>
                    </div>

                    {usesSmtp && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-1.5">
                                <Label htmlFor="host">SMTP host</Label>
                                <Input
                                    id="host"
                                    value={form.data.host}
                                    onChange={(e) =>
                                        form.setData('host', e.target.value)
                                    }
                                />
                                <InputError message={form.errors.host} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="port">Port</Label>
                                <Input
                                    id="port"
                                    type="number"
                                    value={form.data.port}
                                    onChange={(e) =>
                                        form.setData('port', e.target.value)
                                    }
                                />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="username">Username</Label>
                                <Input
                                    id="username"
                                    value={form.data.username}
                                    onChange={(e) =>
                                        form.setData('username', e.target.value)
                                    }
                                />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="password">
                                    Password / API key
                                </Label>
                                <Input
                                    id="password"
                                    type="password"
                                    placeholder={
                                        mail.password_set
                                            ? '•••••••• saved'
                                            : ''
                                    }
                                    value={form.data.password}
                                    onChange={(e) =>
                                        form.setData('password', e.target.value)
                                    }
                                />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="encryption">Encryption</Label>
                                <select
                                    id="encryption"
                                    className={selectClass}
                                    value={form.data.encryption}
                                    onChange={(e) =>
                                        form.setData(
                                            'encryption',
                                            e.target.value,
                                        )
                                    }
                                >
                                    <option value="tls">TLS</option>
                                    <option value="ssl">SSL</option>
                                    <option value="null">None</option>
                                </select>
                            </div>
                        </div>
                    )}

                    <div className="flex flex-wrap items-center gap-3">
                        <Button type="submit" disabled={form.processing}>
                            Save email settings
                        </Button>
                        <div className="flex items-center gap-2">
                            <Input
                                type="email"
                                placeholder="you@example.com"
                                className="w-56"
                                value={testEmail}
                                onChange={(e) => setTestEmail(e.target.value)}
                            />
                            <Button
                                type="button"
                                variant="outline"
                                onClick={sendTest}
                                disabled={!testEmail}
                            >
                                <Mail className="size-4" />
                                Send test
                            </Button>
                        </div>
                    </div>
                </form>

                {/* Templates — master / detail */}
                <div>
                    <h2 className="text-sm font-medium">Email templates</h2>
                    <p className="mb-3 text-xs text-muted-foreground">
                        Pick a template to customize its subject and body — the
                        preview updates as you type.
                    </p>

                    <div className="grid gap-4 md:grid-cols-[16rem_1fr]">
                        {/* List */}
                        <div className="flex flex-col gap-1 rounded-2xl border border-border bg-card p-2 shadow-sm">
                            {templates.map((t) => {
                                const customized = !!(t.subject || t.body);

                                return (
                                    <button
                                        key={t.key}
                                        type="button"
                                        onClick={() => setSelected(t.key)}
                                        className={cn(
                                            'flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-left text-sm transition',
                                            t.key === selected
                                                ? 'bg-muted font-medium'
                                                : 'text-muted-foreground hover:bg-muted/50 hover:text-foreground',
                                        )}
                                    >
                                        <span className="truncate">
                                            {t.name}
                                        </span>
                                        {customized && (
                                            <Check className="size-3.5 shrink-0 text-emerald-500" />
                                        )}
                                    </button>
                                );
                            })}
                        </div>

                        {/* Detail */}
                        {active && (
                            <TemplateEditor
                                key={active.key}
                                template={active}
                                fromName={mail.from_name || 'Bloom'}
                                fromAddress={
                                    mail.from_address || 'no-reply@bloom.test'
                                }
                            />
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

function TemplateEditor({
    template,
    fromName,
    fromAddress,
}: {
    template: Template;
    fromName: string;
    fromAddress: string;
}) {
    const bodyRef = useRef<HTMLTextAreaElement>(null);
    const [device, setDevice] = useState<'desktop' | 'mobile'>('desktop');
    const form = useForm({
        key: template.key,
        subject: template.subject ?? '',
        body: template.body ?? '',
    });

    const doc = useMemo(() => previewBody(form.data.body), [form.data.body]);
    const previewSubject =
        interpolate(form.data.subject) || `${template.name} (default subject)`;

    const save = (e: React.FormEvent) => {
        e.preventDefault();
        form.put(emailTemplate().url, { preserveScroll: true });
    };

    const reset = () => {
        form.setData('subject', '');
        form.setData('body', '');
        router.put(
            emailTemplate().url,
            { key: template.key, subject: '', body: '' },
            { preserveScroll: true },
        );
    };

    const wrap = (before: string, after: string) => {
        const el = bodyRef.current;

        if (!el) {
return;
}

        const { selectionStart: s, selectionEnd: e, value } = el;
        const next =
            value.slice(0, s) +
            before +
            value.slice(s, e) +
            after +
            value.slice(e);
        form.setData('body', next);
        requestAnimationFrame(() => {
            el.focus();
            el.selectionStart = s + before.length;
            el.selectionEnd = e + before.length;
        });
    };

    const tools = [
        {
            icon: Bold,
            action: () => wrap('<strong>', '</strong>'),
            label: 'Bold',
        },
        { icon: Italic, action: () => wrap('<em>', '</em>'), label: 'Italic' },
        {
            icon: Heading,
            action: () =>
                wrap('<h2 style="font-size:18px;margin:0 0 12px">', '</h2>'),
            label: 'Heading',
        },
        {
            icon: Link2,
            action: () => wrap('<a href="https://">', '</a>'),
            label: 'Link',
        },
    ];

    return (
        <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-5 shadow-sm">
            <div className="flex items-start justify-between gap-3">
                <div>
                    <h3 className="font-medium">{template.name}</h3>
                    <p className="text-xs text-muted-foreground">
                        {template.trigger}
                    </p>
                </div>
                {(template.subject || template.body) && (
                    <button
                        type="button"
                        onClick={reset}
                        className="flex items-center gap-1.5 text-xs text-muted-foreground hover:text-destructive"
                    >
                        <RotateCcw className="size-3.5" />
                        Reset to default
                    </button>
                )}
            </div>

            <form onSubmit={save} className="flex flex-col gap-4">
                <div className="grid gap-1.5">
                    <Label htmlFor={`subject-${template.key}`}>Subject</Label>
                    <Input
                        id={`subject-${template.key}`}
                        placeholder={`${template.name} (using default subject)`}
                        value={form.data.subject}
                        onChange={(e) =>
                            form.setData('subject', e.target.value)
                        }
                    />
                </div>

                <div className="grid gap-1.5">
                    <Label htmlFor={`body-${template.key}`}>Body</Label>
                    <div className="overflow-hidden rounded-md border border-input">
                        <div className="flex items-center gap-0.5 border-b border-input bg-muted/40 px-1.5 py-1">
                            {tools.map((tool) => (
                                <button
                                    key={tool.label}
                                    type="button"
                                    title={tool.label}
                                    onClick={tool.action}
                                    className="rounded p-1.5 text-muted-foreground transition hover:bg-background hover:text-foreground"
                                >
                                    <tool.icon className="size-4" />
                                </button>
                            ))}
                        </div>
                        <textarea
                            ref={bodyRef}
                            id={`body-${template.key}`}
                            className="min-h-40 w-full resize-y bg-transparent px-3 py-2 font-mono text-xs focus:outline-none"
                            placeholder="Write the email body — HTML and {{ variables }} are supported."
                            value={form.data.body}
                            onChange={(e) =>
                                form.setData('body', e.target.value)
                            }
                        />
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-1.5">
                    <span className="text-xs text-muted-foreground">
                        Insert variable:
                    </span>
                    {template.variables.map((v) => (
                        <button
                            key={v}
                            type="button"
                            onClick={() => wrap(`{{ ${v} }}`, '')}
                            className="rounded bg-muted px-1.5 py-0.5 font-mono text-[11px] text-muted-foreground transition hover:bg-foreground hover:text-background"
                        >
                            {`{{ ${v} }}`}
                        </button>
                    ))}
                </div>

                <div>
                    <Button type="submit" size="sm" disabled={form.processing}>
                        Save template
                    </Button>
                </div>
            </form>

            {/* Live preview — email-client frame */}
            <div className="flex flex-col gap-2">
                <div className="flex items-center justify-between">
                    <Label>Live preview</Label>
                    <div className="inline-flex rounded-md border border-border p-0.5">
                        {(
                            [
                                ['desktop', Monitor],
                                ['mobile', Smartphone],
                            ] as const
                        ).map(([mode, Icon]) => (
                            <button
                                key={mode}
                                type="button"
                                onClick={() => setDevice(mode)}
                                title={mode}
                                className={cn(
                                    'rounded p-1.5 transition',
                                    device === mode
                                        ? 'bg-muted text-foreground'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                <Icon className="size-4" />
                            </button>
                        ))}
                    </div>
                </div>

                <div className="overflow-hidden rounded-xl border border-border bg-card">
                    {/* client header */}
                    <div className="space-y-1 border-b border-border bg-muted/40 px-4 py-3 text-xs">
                        <div className="flex gap-2">
                            <span className="w-12 shrink-0 text-muted-foreground">
                                From
                            </span>
                            <span className="truncate">
                                {fromName} &lt;{fromAddress}&gt;
                            </span>
                        </div>
                        <div className="flex gap-2">
                            <span className="w-12 shrink-0 text-muted-foreground">
                                To
                            </span>
                            <span className="truncate">owner@acme.inc</span>
                        </div>
                        <div className="flex gap-2">
                            <span className="w-12 shrink-0 text-muted-foreground">
                                Subject
                            </span>
                            <span className="truncate font-medium text-foreground">
                                {previewSubject}
                            </span>
                        </div>
                    </div>
                    {/* body */}
                    <div className="flex justify-center bg-[#f4f4f5] p-3">
                        <iframe
                            title={`${template.name} preview`}
                            srcDoc={doc}
                            className={cn(
                                'h-96 rounded-lg border border-border bg-white transition-all',
                                device === 'mobile' ? 'w-[380px]' : 'w-full',
                            )}
                        />
                    </div>
                </div>
                <p className="text-[11px] text-muted-foreground">
                    Preview uses sample data (workspace “Acme Inc”, 3 days
                    left…).
                </p>
            </div>
        </div>
    );
}
