import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarDays,
    Copy,
    ExternalLink,
    HeartHandshake,
    Megaphone,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import {
    PillGroup,
    SearchField,
    SelectField,
    type SelectOption,
    useListFilters,
} from '@/components/list-filters';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    clone,
    create,
    destroy,
    edit,
    index as campaignsIndex,
} from '@/routes/tenant/campaigns';
import { show as publicShow } from '@/routes/public/campaign';

type Campaign = {
    id: number;
    title: string;
    slug: string;
    summary: string | null;
    status: string;
    goal_amount: number;
    currency: string;
    raised: number;
    donations_count: number;
    deadline: string | null;
    image_url: string | null;
};

type Filters = {
    search: string;
    status: string;
    sort: string;
};

type Props = {
    campaigns: Campaign[];
    filters: Filters;
    stats: { raised: number; active: number; total: number };
    can: {
        create: boolean;
        update: boolean;
        delete: boolean;
    };
    usage: {
        campaigns: number;
        campaigns_limit: number | null;
    };
};

const STATUS_OPTIONS: SelectOption[] = [
    { value: 'active', label: 'Active' },
    { value: 'draft', label: 'Draft' },
    { value: 'paused', label: 'Paused' },
    { value: 'completed', label: 'Completed' },
];

const SORT_OPTIONS: SelectOption[] = [
    { value: 'recent', label: 'Newest first' },
    { value: 'raised', label: 'Most raised' },
    { value: 'goal', label: 'Biggest goal' },
    { value: 'ending', label: 'Ending soonest' },
];

/** Format minor units (cents) as a whole-dollar currency string. */
function money(cents: number, currency = 'USD'): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
        maximumFractionDigits: 0,
    }).format(cents / 100);
}

const statusStyles: Record<string, string> = {
    active: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
    draft: 'bg-muted text-muted-foreground',
    paused: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
    completed: 'bg-blue-500/15 text-blue-600 dark:text-blue-400',
};

function Stat({ label, value }: { label: string; value: string }) {
    return (
        <div className="rounded-2xl border border-border bg-card p-5">
            <p className="text-xs font-medium text-muted-foreground">{label}</p>
            <p className="mt-1 text-2xl font-semibold tracking-tight tabular-nums">
                {value}
            </p>
        </div>
    );
}

export default function CampaignsIndex({
    campaigns,
    filters,
    stats,
    can,
    usage,
}: Props) {
    const { values, set, reset, activeCount } = useListFilters(
        campaignsIndex().url,
        filters,
        { sort: 'recent' },
    );
    const atLimit =
        usage.campaigns_limit !== null &&
        usage.campaigns >= usage.campaigns_limit;
    const isFiltered =
        (values.search ?? '') !== '' || (values.status ?? '') !== '';

    const remove = (campaign: Campaign) => {
        if (confirm(`Delete "${campaign.title}"? This cannot be undone.`)) {
            router.delete(destroy(campaign.id).url, { preserveScroll: true });
        }
    };

    const duplicate = (campaign: Campaign) => {
        router.post(clone(campaign.id).url);
    };

    return (
        <>
            <Head title="Campaigns" />

            <div className="flex flex-col gap-8">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Campaigns
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Create and manage your fundraising campaigns.
                            <span
                                className={
                                    atLimit
                                        ? 'ml-1 font-medium text-destructive'
                                        : 'ml-1'
                                }
                            >
                                {usage.campaigns}
                                {usage.campaigns_limit !== null
                                    ? ` / ${usage.campaigns_limit}`
                                    : ''}{' '}
                                {atLimit ? '— plan limit reached' : 'used'}
                            </span>
                        </p>
                    </div>

                    {can.create && (
                        <Link href={create()}>
                            <Button disabled={atLimit}>
                                <Plus className="size-4" />
                                New campaign
                            </Button>
                        </Link>
                    )}
                </div>

                {stats.total > 0 && (
                    <div className="grid gap-4 sm:grid-cols-3">
                        <Stat label="Total raised" value={money(stats.raised)} />
                        <Stat
                            label="Active campaigns"
                            value={stats.active.toLocaleString()}
                        />
                        <Stat
                            label="All campaigns"
                            value={stats.total.toLocaleString()}
                        />
                    </div>
                )}

                {stats.total > 0 && (
                    <div className="flex flex-col gap-3">
                        <div className="flex flex-wrap items-center gap-2">
                            <SearchField
                                value={values.search ?? ''}
                                onChange={(v) =>
                                    set('search', v, { debounce: true })
                                }
                                placeholder="Search campaigns…"
                            />
                            <SelectField
                                value={values.sort ?? 'recent'}
                                onChange={(v) => set('sort', v)}
                                options={SORT_OPTIONS}
                            />
                            {activeCount > 0 && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={reset}
                                >
                                    Clear all
                                </Button>
                            )}
                        </div>
                        <PillGroup
                            value={values.status ?? ''}
                            onChange={(v) => set('status', v)}
                            options={STATUS_OPTIONS}
                        />
                    </div>
                )}

                {campaigns.length === 0 ? (
                    <div className="flex flex-col items-center justify-center gap-4 rounded-2xl border border-dashed border-border py-20 text-center">
                        <div className="flex size-12 items-center justify-center rounded-full bg-muted">
                            <Megaphone className="size-6 text-muted-foreground" />
                        </div>
                        <div>
                            <h2 className="font-medium">
                                {isFiltered
                                    ? 'No campaigns match your filters'
                                    : 'No campaigns yet'}
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {isFiltered
                                    ? 'Try a different search or status.'
                                    : 'Launch your first campaign to start raising funds.'}
                            </p>
                        </div>
                        {isFiltered ? (
                            <Button variant="outline" onClick={reset}>
                                Clear filters
                            </Button>
                        ) : (
                            can.create && (
                                <Link href={create()}>
                                    <Button variant="outline">
                                        <Plus className="size-4" />
                                        New campaign
                                    </Button>
                                </Link>
                            )
                        )}
                    </div>
                ) : (
                    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {campaigns.map((campaign) => {
                            const pct =
                                campaign.goal_amount > 0
                                    ? Math.min(
                                          100,
                                          Math.round(
                                              (campaign.raised /
                                                  campaign.goal_amount) *
                                                  100,
                                          ),
                                      )
                                    : 0;

                            return (
                                <div
                                    key={campaign.id}
                                    className="group flex flex-col overflow-hidden rounded-2xl border border-border bg-card shadow-sm transition-shadow hover:shadow-md"
                                >
                                    {campaign.image_url && (
                                        <img
                                            src={campaign.image_url}
                                            alt=""
                                            className="aspect-[16/9] w-full object-cover"
                                        />
                                    )}
                                    <div className="flex flex-1 flex-col gap-4 p-5">
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <h3 className="truncate font-semibold">
                                                {campaign.title}
                                            </h3>
                                            {campaign.summary && (
                                                <p className="mt-1 line-clamp-2 text-sm text-muted-foreground">
                                                    {campaign.summary}
                                                </p>
                                            )}
                                        </div>
                                        <Badge
                                            className={`shrink-0 border-transparent capitalize ${
                                                statusStyles[campaign.status] ??
                                                statusStyles.draft
                                            }`}
                                        >
                                            {campaign.status}
                                        </Badge>
                                    </div>

                                    <div className="mt-auto flex flex-col gap-2">
                                        <div className="flex items-baseline justify-between">
                                            <span className="text-lg font-semibold">
                                                {money(
                                                    campaign.raised,
                                                    campaign.currency,
                                                )}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                of{' '}
                                                {money(
                                                    campaign.goal_amount,
                                                    campaign.currency,
                                                )}
                                            </span>
                                        </div>
                                        <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                                            <div
                                                className="h-full rounded-full bg-emerald-500 transition-all"
                                                style={{ width: `${pct}%` }}
                                            />
                                        </div>
                                        <div className="flex items-center justify-between text-xs text-muted-foreground">
                                            <span className="flex items-center gap-1">
                                                <HeartHandshake className="size-3.5" />
                                                {campaign.donations_count}{' '}
                                                {campaign.donations_count === 1
                                                    ? 'donation'
                                                    : 'donations'}
                                            </span>
                                            {campaign.deadline && (
                                                <span className="flex items-center gap-1">
                                                    <CalendarDays className="size-3.5" />
                                                    {new Date(
                                                        campaign.deadline,
                                                    ).toLocaleDateString()}
                                                </span>
                                            )}
                                        </div>
                                    </div>

                                    <div className="flex items-center gap-2 border-t border-border pt-3">
                                        <a
                                            href={publicShow(campaign.slug).url}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="flex items-center gap-1.5 text-xs text-muted-foreground hover:text-foreground"
                                            title="Open public donation page"
                                        >
                                            <ExternalLink className="size-3.5" />
                                            Public page
                                        </a>
                                        <div className="ml-auto flex items-center gap-2">
                                            {can.create && (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    title="Duplicate campaign"
                                                    onClick={() =>
                                                        duplicate(campaign)
                                                    }
                                                >
                                                    <Copy className="size-4" />
                                                </Button>
                                            )}
                                            {can.update && (
                                                <Link
                                                    href={edit(campaign.id)}
                                                    className="flex-1"
                                                >
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        className="w-full"
                                                    >
                                                        <Pencil className="size-3.5" />
                                                        Edit
                                                    </Button>
                                                </Link>
                                            )}
                                            {can.delete && (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    title="Delete campaign"
                                                    onClick={() =>
                                                        remove(campaign)
                                                    }
                                                >
                                                    <Trash2 className="size-4 text-destructive" />
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                )}
            </div>
        </>
    );
}

