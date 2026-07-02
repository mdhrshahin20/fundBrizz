import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store, update } from '@/routes/tenant/campaigns';

type ExistingCampaign = {
    id: number;
    title: string;
    slug: string;
    summary: string | null;
    story: string | null;
    goal_amount: number;
    currency: string;
    status: string;
    deadline: string | null;
};

type Props = {
    campaign: ExistingCampaign | null;
};

const controlClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring';

const STATUSES = [
    { value: 'draft', label: 'Draft' },
    { value: 'active', label: 'Active' },
    { value: 'paused', label: 'Paused' },
    { value: 'completed', label: 'Completed' },
];

export default function CampaignForm({ campaign }: Props) {
    const editing = campaign !== null;

    const form = useForm({
        title: campaign?.title ?? '',
        summary: campaign?.summary ?? '',
        story: campaign?.story ?? '',
        goal_amount: campaign ? String(campaign.goal_amount) : '',
        currency: campaign?.currency ?? 'USD',
        status: campaign?.status ?? 'draft',
        deadline: campaign?.deadline ?? '',
    });

    const { data, setData, errors, processing } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        if (editing && campaign) {
            form.put(update(campaign.id).url);
        } else {
            form.post(store().url);
        }
    };

    return (
        <>
            <Head title={editing ? `Edit ${campaign?.title}` : 'New campaign'} />

            <div className="mx-auto flex max-w-2xl flex-col gap-6">
                <Link
                    href={index()}
                    className="flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    Back to campaigns
                </Link>

                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {editing ? 'Edit campaign' : 'New campaign'}
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {editing
                            ? 'Update your campaign details and goal.'
                            : 'Set up a fundraising page with a goal and story.'}
                    </p>
                </div>

                <form onSubmit={submit} className="flex flex-col gap-8">
                    <section className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                        <div className="grid gap-2">
                            <Label htmlFor="title">Title</Label>
                            <Input
                                id="title"
                                value={data.title}
                                onChange={(e) => setData('title', e.target.value)}
                                placeholder="Clean Water for Rural Schools"
                            />
                            <InputError message={errors.title} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="summary">Short summary</Label>
                            <Input
                                id="summary"
                                value={data.summary}
                                onChange={(e) =>
                                    setData('summary', e.target.value)
                                }
                                placeholder="One line that appears on the campaign card."
                            />
                            <InputError message={errors.summary} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="story">Story</Label>
                            <textarea
                                id="story"
                                className={`${controlClass} h-40 py-2`}
                                value={data.story}
                                onChange={(e) => setData('story', e.target.value)}
                                placeholder="Tell donors why this campaign matters…"
                            />
                            <InputError message={errors.story} />
                        </div>
                    </section>

                    <section className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                        <h2 className="font-medium">Goal &amp; schedule</h2>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="goal_amount">
                                    Goal amount
                                </Label>
                                <div className="relative">
                                    <span className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-muted-foreground">
                                        $
                                    </span>
                                    <Input
                                        id="goal_amount"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        className="pl-7"
                                        value={data.goal_amount}
                                        onChange={(e) =>
                                            setData(
                                                'goal_amount',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="10000"
                                    />
                                </div>
                                <InputError message={errors.goal_amount} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="currency">Currency</Label>
                                <Input
                                    id="currency"
                                    maxLength={3}
                                    className="uppercase"
                                    value={data.currency}
                                    onChange={(e) =>
                                        setData(
                                            'currency',
                                            e.target.value.toUpperCase(),
                                        )
                                    }
                                />
                                <InputError message={errors.currency} />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="status">Status</Label>
                                <select
                                    id="status"
                                    className={controlClass}
                                    value={data.status}
                                    onChange={(e) =>
                                        setData('status', e.target.value)
                                    }
                                >
                                    {STATUSES.map((s) => (
                                        <option key={s.value} value={s.value}>
                                            {s.label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.status} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="deadline">
                                    Deadline{' '}
                                    <span className="text-muted-foreground">
                                        (optional)
                                    </span>
                                </Label>
                                <Input
                                    id="deadline"
                                    type="date"
                                    value={data.deadline}
                                    onChange={(e) =>
                                        setData('deadline', e.target.value)
                                    }
                                />
                                <InputError message={errors.deadline} />
                            </div>
                        </div>
                    </section>

                    <div className="flex items-center gap-3">
                        <Button type="submit" disabled={processing}>
                            {editing ? 'Save changes' : 'Create campaign'}
                        </Button>
                        <Link href={index()}>
                            <Button type="button" variant="ghost">
                                Cancel
                            </Button>
                        </Link>
                    </div>
                </form>
            </div>
        </>
    );
}

