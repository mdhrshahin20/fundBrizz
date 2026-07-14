import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Check, Copy, KeyRound, Trash2 } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, store } from '@/routes/admin/api-keys';

type ApiKey = {
    id: number;
    name: string;
    prefix: string;
    is_active: boolean;
    last_used_at: string | null;
    created_at: string | null;
};

type Props = {
    keys: ApiKey[];
};

export default function AdminApiKeys({ keys }: Props) {
    const newKey = usePage<{ flash: { new_api_key: string | null } }>().props
        .flash.new_api_key;
    const [copied, setCopied] = useState(false);
    const form = useForm({ name: '' });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(store().url, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <>
            <Head title="API keys" />

            <div className="flex flex-col gap-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        API keys
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Programmatic access to the platform API. Keys are shown
                        once — store them securely.
                    </p>
                </div>

                {newKey && (
                    <div className="flex flex-col gap-2 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-4">
                        <span className="text-sm font-medium text-emerald-700 dark:text-emerald-400">
                            Your new API key — copy it now, it won’t be shown
                            again.
                        </span>
                        <div className="flex items-center gap-2">
                            <code className="flex-1 truncate rounded-lg bg-background px-3 py-2 font-mono text-sm">
                                {newKey}
                            </code>
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() => {
                                    navigator.clipboard.writeText(newKey);
                                    setCopied(true);
                                    setTimeout(() => setCopied(false), 1500);
                                }}
                            >
                                {copied ? (
                                    <Check className="size-4" />
                                ) : (
                                    <Copy className="size-4" />
                                )}
                            </Button>
                        </div>
                    </div>
                )}

                <form
                    onSubmit={submit}
                    className="flex items-end gap-3 rounded-2xl border border-border bg-card p-5 shadow-sm"
                >
                    <div className="grid flex-1 gap-1.5">
                        <Label htmlFor="name">Key name</Label>
                        <Input
                            id="name"
                            placeholder="Zapier integration"
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                        />
                        <InputError message={form.errors.name} />
                    </div>
                    <Button type="submit" disabled={form.processing}>
                        Generate key
                    </Button>
                </form>

                {keys.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-border py-12 text-center">
                        <KeyRound className="size-6 text-muted-foreground" />
                        <p className="text-sm text-muted-foreground">
                            No API keys yet.
                        </p>
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-2xl border border-border bg-card">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Name
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Key
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Last used
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Created
                                    </th>
                                    <th className="px-4 py-3" />
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {keys.map((k) => (
                                    <tr
                                        key={k.id}
                                        className="hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            {k.name}
                                        </td>
                                        <td className="px-4 py-3 font-mono text-muted-foreground">
                                            {k.prefix}…
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {k.last_used_at ?? 'Never'}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {k.created_at}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                onClick={() => {
                                                    if (
                                                        confirm(
                                                            `Revoke "${k.name}"?`,
                                                        )
                                                    ) {
                                                        router.delete(
                                                            destroy(k.id).url,
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        );
                                                    }
                                                }}
                                            >
                                                <Trash2 className="size-4 text-destructive" />
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}
