import { Head, useForm, usePage } from '@inertiajs/react';
import { Lock, Sparkles } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { update } from '@/routes/tenant/white-label';

type Props = {
    canManage: boolean;
    planAllows: boolean;
    platformName: string;
    settings: {
        hide_platform_credit: boolean;
        support_email: string | null;
        footer_note: string | null;
    };
};

export default function WhiteLabel({
    canManage,
    planAllows,
    platformName,
    settings,
}: Props) {
    const { flash } = usePage<{
        flash: { status: string | null };
    }>().props;

    const form = useForm({
        hide_platform_credit: settings.hide_platform_credit,
        support_email: settings.support_email ?? '',
        footer_note: settings.footer_note ?? '',
    });
    const { data, setData, errors, processing } = form;

    const locked = !canManage || !planAllows;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.put(update().url, { preserveScroll: true });
    };

    return (
        <>
            <Head title="White-label" />

            <div className="mx-auto flex max-w-3xl flex-col gap-6">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <Sparkles className="size-5 text-primary" />
                        White-label
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Make every donor-facing page and email feel entirely
                        yours — hide the platform credit and add your own
                        support contact and footer.
                    </p>
                </div>

                {flash.status && (
                    <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">
                        {flash.status}
                    </div>
                )}

                {!planAllows && (
                    <div className="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        <Lock className="mt-0.5 size-4 shrink-0" />
                        <p>
                            White-label is available on higher plans. Upgrade to
                            remove the “Powered by {platformName}” credit and set
                            a custom support address. You can still preview the
                            settings below.
                        </p>
                    </div>
                )}

                <form
                    onSubmit={submit}
                    className="flex flex-col gap-6 rounded-2xl border border-border bg-card p-6 shadow-sm"
                >
                    <label className="flex items-start justify-between gap-4">
                        <span>
                            <span className="block text-sm font-medium">
                                Hide the “Powered by {platformName}” credit
                            </span>
                            <span className="mt-0.5 block text-xs text-muted-foreground">
                                Removes the platform link from hosted pages and
                                email footers.
                            </span>
                        </span>
                        <input
                            type="checkbox"
                            className="mt-1 size-4 shrink-0 accent-primary"
                            checked={data.hide_platform_credit}
                            disabled={locked}
                            onChange={(e) =>
                                setData(
                                    'hide_platform_credit',
                                    e.target.checked,
                                )
                            }
                        />
                    </label>

                    <div className="grid gap-1.5">
                        <Label htmlFor="support_email">
                            Support email{' '}
                            <span className="text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <Input
                            id="support_email"
                            type="email"
                            placeholder="support@yourorg.org"
                            value={data.support_email}
                            disabled={locked}
                            onChange={(e) =>
                                setData('support_email', e.target.value)
                            }
                        />
                        <p className="text-xs text-muted-foreground">
                            Shown to donors in email footers so they know how to
                            reach you.
                        </p>
                        <InputError message={errors.support_email} />
                    </div>

                    <div className="grid gap-1.5">
                        <Label htmlFor="footer_note">
                            Footer note{' '}
                            <span className="text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <textarea
                            id="footer_note"
                            rows={2}
                            maxLength={300}
                            placeholder="e.g. Registered charity no. 12345678."
                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none disabled:opacity-60"
                            value={data.footer_note}
                            disabled={locked}
                            onChange={(e) =>
                                setData('footer_note', e.target.value)
                            }
                        />
                        <InputError message={errors.footer_note} />
                    </div>

                    {/* Live footer preview */}
                    <div className="rounded-xl border border-dashed border-border bg-muted/40 p-4">
                        <p className="mb-2 text-xs font-medium tracking-wide text-muted-foreground uppercase">
                            Email footer preview
                        </p>
                        <div className="text-xs text-muted-foreground">
                            Sent by Your Organization
                            {data.support_email && (
                                <> · {data.support_email}</>
                            )}
                            {data.footer_note && (
                                <>
                                    <br />
                                    {data.footer_note}
                                </>
                            )}
                            {!(planAllows && data.hide_platform_credit) && (
                                <>
                                    <br />
                                    <span className="opacity-70">
                                        Powered by {platformName}
                                    </span>
                                </>
                            )}
                        </div>
                    </div>

                    {canManage && (
                        <div className="flex items-center gap-3">
                            <Button type="submit" disabled={processing}>
                                {processing ? 'Saving…' : 'Save changes'}
                            </Button>
                        </div>
                    )}
                </form>
            </div>
        </>
    );
}
