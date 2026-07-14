import { Head, useForm, usePage } from '@inertiajs/react';
import { Bell, Send, Users } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { send } from '@/routes/tenant/push';

type Props = {
    configured: boolean;
    subscriberCount: number;
};

export default function Push({ configured, subscriberCount }: Props) {
    const { flash } = usePage<{
        flash: { status: string | null; error: string | null };
    }>().props;

    const form = useForm({ title: '', body: '', url: '' });
    const { data, setData, errors, processing, reset } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(send().url, {
            preserveScroll: true,
            onSuccess: () => reset('title', 'body', 'url'),
        });
    };

    return (
        <>
            <Head title="Push notifications" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <Bell className="size-5 text-primary" />
                        Push notifications
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Send a short update to supporters who enabled
                        notifications on your site.
                    </p>
                </div>

                {flash.status && (
                    <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">
                        {flash.status}
                    </div>
                )}
                {flash.error && (
                    <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                        {flash.error}
                    </div>
                )}

                <div className="flex items-center gap-3 rounded-2xl border border-border bg-card p-5 shadow-sm">
                    <div className="flex size-11 items-center justify-center rounded-full bg-primary/10 text-primary">
                        <Users className="size-5" />
                    </div>
                    <div>
                        <p className="text-2xl font-semibold tabular-nums">
                            {subscriberCount.toLocaleString()}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            subscribed device{subscriberCount === 1 ? '' : 's'}
                        </p>
                    </div>
                </div>

                {!configured && (
                    <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        Web push isn't set up for the platform yet. Ask your
                        platform administrator to generate VAPID keys.
                    </div>
                )}

                <form
                    onSubmit={submit}
                    className="flex flex-col gap-5 rounded-2xl border border-border bg-card p-6 shadow-sm"
                >
                    <div className="grid gap-1.5">
                        <Label htmlFor="title">Title</Label>
                        <Input
                            id="title"
                            maxLength={80}
                            placeholder="We reached our goal! 🎉"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                        />
                        <InputError message={errors.title} />
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="body">Message</Label>
                        <textarea
                            id="body"
                            rows={3}
                            maxLength={200}
                            placeholder="Thanks to you, the Clean Water campaign is fully funded."
                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                            value={data.body}
                            onChange={(e) => setData('body', e.target.value)}
                        />
                        <InputError message={errors.body} />
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="url">
                            Link{' '}
                            <span className="text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <Input
                            id="url"
                            placeholder="https://…"
                            value={data.url}
                            onChange={(e) => setData('url', e.target.value)}
                        />
                        <p className="text-xs text-muted-foreground">
                            Where supporters land when they tap the
                            notification.
                        </p>
                        <InputError message={errors.url} />
                    </div>

                    <div>
                        <Button
                            type="submit"
                            disabled={
                                processing ||
                                !configured ||
                                subscriberCount === 0
                            }
                        >
                            <Send className="size-4" />
                            {processing ? 'Sending…' : 'Send notification'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}
