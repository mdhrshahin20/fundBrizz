import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Bell, KeyRound } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { generate, update } from '@/routes/admin/settings/push';

type Props = {
    settings: {
        public_key: string;
        subject: string;
        has_private_key: boolean;
    };
};

export default function PushSettings({ settings }: Props) {
    const { flash } = usePage<{ flash: { status: string | null } }>().props;

    const form = useForm({ subject: settings.subject });
    const { data, setData, errors, processing } = form;

    const configured = settings.has_private_key && settings.public_key !== '';

    return (
        <>
            <Head title="Web push settings" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <Bell className="size-5" />
                        Web push (VAPID)
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        One key pair powers browser notifications for every
                        workspace. The private key is stored encrypted.
                    </p>
                </div>

                {flash.status && (
                    <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">
                        {flash.status}
                    </div>
                )}

                <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <div className="flex items-center justify-between gap-3">
                        <div>
                            <h2 className="text-sm font-semibold">Key pair</h2>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {configured
                                    ? 'VAPID keys are configured.'
                                    : 'No keys yet — generate a pair to enable push.'}
                            </p>
                        </div>
                        <span
                            className={`rounded-full px-2.5 py-1 text-xs font-medium ${
                                configured
                                    ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'
                                    : 'bg-amber-500/15 text-amber-600 dark:text-amber-400'
                            }`}
                        >
                            {configured ? 'Configured' : 'Not configured'}
                        </span>
                    </div>

                    {settings.public_key !== '' && (
                        <div className="grid gap-1.5">
                            <Label>Public key</Label>
                            <code className="block truncate rounded-md border border-border bg-muted/50 px-3 py-2 text-xs">
                                {settings.public_key}
                            </code>
                        </div>
                    )}

                    <Button
                        type="button"
                        variant="outline"
                        onClick={() =>
                            router.post(
                                generate().url,
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <KeyRound className="size-4" />
                        {configured ? 'Regenerate keys' : 'Generate keys'}
                    </Button>
                    {configured && (
                        <p className="text-xs text-muted-foreground">
                            Regenerating invalidates delivery to devices that
                            subscribed with the old key.
                        </p>
                    )}
                </div>

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.put(update().url, { preserveScroll: true });
                    }}
                    className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm"
                >
                    <div className="grid gap-1.5">
                        <Label htmlFor="subject">VAPID subject</Label>
                        <Input
                            id="subject"
                            placeholder="mailto:support@yourplatform.com"
                            value={data.subject}
                            onChange={(e) => setData('subject', e.target.value)}
                        />
                        <p className="text-xs text-muted-foreground">
                            A contact URL (mailto: or https:) push services can
                            reach if there's a delivery problem.
                        </p>
                        <InputError message={errors.subject} />
                    </div>
                    <div>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Saving…' : 'Save'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}
