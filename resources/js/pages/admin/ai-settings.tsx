import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Check, Sparkles } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit as settingsEdit } from '@/routes/admin/settings';
import { update } from '@/routes/admin/settings/ai';

type Provider = {
    key: string;
    label: string;
    models: string[];
    default: string;
};

type Props = {
    settings: {
        ai_enabled: string;
        ai_provider: string;
        ai_model: string;
        ai_max_tokens: string;
    };
    hasKey: boolean;
    providers: Provider[];
};

export default function AiSettings({ settings, hasKey, providers }: Props) {
    const form = useForm<{
        ai_enabled: string;
        ai_provider: string;
        ai_model: string;
        ai_max_tokens: string;
        ai_api_key: string;
        clear_key: boolean;
    }>({
        ai_enabled: settings.ai_enabled ?? '0',
        ai_provider: settings.ai_provider ?? 'anthropic',
        ai_model: settings.ai_model ?? '',
        ai_max_tokens: settings.ai_max_tokens ?? '1200',
        ai_api_key: '',
        clear_key: false,
    });
    const { data, setData, errors, processing, recentlySuccessful } = form;

    const active =
        providers.find((p) => p.key === data.ai_provider) ?? providers[0];
    const suggestedModels = active?.models ?? [];

    const changeProvider = (key: string) => {
        const provider = providers.find((p) => p.key === key);
        setData((prev) => ({
            ...prev,
            ai_provider: key,
            // Snap the model to the new provider's default when it doesn't apply.
            ai_model:
                provider && provider.models.includes(prev.ai_model)
                    ? prev.ai_model
                    : (provider?.default ?? prev.ai_model),
        }));
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.put(update().url, { preserveScroll: true });
    };

    return (
        <>
            <Head title="AI settings" />

            <div className="mx-auto flex max-w-2xl flex-col gap-6">
                <div>
                    <Link
                        href={settingsEdit()}
                        className="mb-2 inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to settings
                    </Link>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <Sparkles className="size-5 text-primary" />
                        AI Assistant
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Connect Anthropic (Claude) once here — every workspace's
                        AI features use it. The key is stored encrypted and
                        never shown again.
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="flex flex-col gap-5 rounded-2xl border border-border bg-card p-6 shadow-sm"
                >
                    <label className="flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-border p-4">
                        <span>
                            <span className="text-sm font-medium">
                                Enable AI Assistant
                            </span>
                            <span className="block text-xs text-muted-foreground">
                                Turn on AI drafting, coaching, and copy across
                                all workspaces.
                            </span>
                        </span>
                        <input
                            type="checkbox"
                            checked={data.ai_enabled === '1'}
                            onChange={(e) =>
                                setData(
                                    'ai_enabled',
                                    e.target.checked ? '1' : '0',
                                )
                            }
                            className="size-5 accent-primary"
                        />
                    </label>

                    <div className="grid gap-2">
                        <Label htmlFor="ai_provider">Provider</Label>
                        <div className="flex flex-wrap gap-2">
                            {providers.map((p) => (
                                <button
                                    key={p.key}
                                    type="button"
                                    onClick={() => changeProvider(p.key)}
                                    className={`rounded-lg border px-4 py-2 text-sm transition ${
                                        data.ai_provider === p.key
                                            ? 'border-foreground/20 bg-muted font-medium'
                                            : 'border-border hover:bg-muted/50'
                                    }`}
                                >
                                    {p.label}
                                </button>
                            ))}
                        </div>
                        <InputError message={errors.ai_provider} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="ai_api_key">
                            {active?.label ?? 'Provider'} API key
                            {hasKey && (
                                <span className="ml-2 text-xs font-normal text-emerald-600 dark:text-emerald-400">
                                    · a key is saved
                                </span>
                            )}
                        </Label>
                        <Input
                            id="ai_api_key"
                            type="password"
                            autoComplete="off"
                            value={data.ai_api_key}
                            onChange={(e) =>
                                setData('ai_api_key', e.target.value)
                            }
                            placeholder={
                                hasKey
                                    ? 'Leave blank to keep the current key'
                                    : 'Paste your API key'
                            }
                        />
                        <InputError message={errors.ai_api_key} />
                        {hasKey && (
                            <label className="mt-1 flex items-center gap-2 text-xs text-muted-foreground">
                                <input
                                    type="checkbox"
                                    checked={data.clear_key}
                                    onChange={(e) =>
                                        setData('clear_key', e.target.checked)
                                    }
                                    className="size-4 accent-primary"
                                />
                                Remove the saved key
                            </label>
                        )}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="ai_model">Model</Label>
                        <Input
                            id="ai_model"
                            list="ai-models"
                            value={data.ai_model}
                            onChange={(e) =>
                                setData('ai_model', e.target.value)
                            }
                            placeholder="claude-haiku-4-5-20251001"
                        />
                        <datalist id="ai-models">
                            {suggestedModels.map((m) => (
                                <option key={m} value={m} />
                            ))}
                        </datalist>
                        <InputError message={errors.ai_model} />
                        <p className="text-xs text-muted-foreground">
                            Any model id for {active?.label ?? 'the provider'}.
                            Smaller/flash models are cheaper and faster; larger
                            ones are stronger for coaching and grants.
                        </p>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="ai_max_tokens">Max output tokens</Label>
                        <Input
                            id="ai_max_tokens"
                            type="number"
                            min={256}
                            max={8000}
                            value={data.ai_max_tokens}
                            onChange={(e) =>
                                setData('ai_max_tokens', e.target.value)
                            }
                            className="max-w-40"
                        />
                        <InputError message={errors.ai_max_tokens} />
                    </div>

                    <div className="flex items-center gap-3 border-t border-border pt-4">
                        <Button type="submit" disabled={processing}>
                            Save AI settings
                        </Button>
                        {recentlySuccessful && (
                            <span className="inline-flex items-center gap-1 text-sm text-emerald-600 dark:text-emerald-400">
                                <Check className="size-4" />
                                Saved
                            </span>
                        )}
                    </div>
                </form>
            </div>
        </>
    );
}
