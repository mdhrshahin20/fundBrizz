import { Head, Link, router } from '@inertiajs/react';
import {
    BarChart3,
    CalendarDays,
    Copy,
    ExternalLink,
    Megaphone,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import {
    PillGroup,
    SearchField,
    SelectField,
    
    useListFilters
} from '@/components/list-filters';
import type {SelectOption} from '@/components/list-filters';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { show as publicShow } from '@/routes/public/campaign';
import {
    analytics,
    clone,
    create,
    destroy,
    edit,
    index as campaignsIndex,
} from '@/routes/tenant/campaigns';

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
                    <div className="overflow-x-auto rounded-2xl border border-border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-3 py-3 font-medium">
                                        Campaign
                                    </th>
                                    <th className="px-3 py-3 font-medium">
                                        Status
                                    </th>
                                    <th className="px-3 py-3 text-right font-medium">
                                        Raised
                                    </th>
                                    <th className="hidden px-3 py-3 text-right font-medium sm:table-cell">
                                        Gifts
                                    </th>
                                    <th className="hidden px-3 py-3 font-medium md:table-cell">
                                        Deadline
                                    </th>
                                    <th className="px-3 py-3" />
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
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
                                        <tr
                                            key={campaign.id}
                                            className="hover:bg-muted/30"
                                        >
                                            <td className="px-3 py-3">
                                                <div className="flex items-center gap-3">
                                                    {campaign.image_url ? (
                                                        <img
                                                            src={
                                                                campaign.image_url
                                                            }
                                                            alt=""
                                                            className="size-10 shrink-0 rounded-lg object-cover"
                                                        />
                                                    ) : (
                                                        <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                                            <Megaphone className="size-4" />
                                                        </div>
                                                    )}
                                                    <div className="min-w-0 max-w-[12rem] xl:max-w-[20rem]">
                                                        {can.update ? (
                                                            <Link
                                                                href={edit(
                                                                    campaign.id,
                                                                )}
                                                                className="block truncate font-medium hover:underline"
                                                            >
                                                                {campaign.title}
                                                            </Link>
                                                        ) : (
                                                            <span className="block truncate font-medium">
                                                                {campaign.title}
                                                            </span>
                                                        )}
                                                        {campaign.summary && (
                                                            <p className="truncate text-xs text-muted-foreground">
                                                                {campaign.summary}
                                                            </p>
                                                        )}
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="px-3 py-3">
                                                <Badge
                                                    className={`border-transparent capitalize ${
                                                        statusStyles[
                                                            campaign.status
                                                        ] ?? statusStyles.draft
                                                    }`}
                                                >
                                                    {campaign.status}
                                                </Badge>
                                            </td>
                                            <td className="px-3 py-3">
                                                <div className="ml-auto w-32 max-w-full">
                                                    <div className="flex items-baseline justify-between gap-2">
                                                        <span className="font-medium tabular-nums">
                                                            {money(
                                                                campaign.raised,
                                                                campaign.currency,
                                                            )}
                                                        </span>
                                                        <span className="text-xs tabular-nums text-muted-foreground">
                                                            {pct}%
                                                        </span>
                                                    </div>
                                                    <div className="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                                        <div
                                                            className="h-full rounded-full bg-emerald-500 transition-all"
                                                            style={{
                                                                width: `${pct}%`,
                                                            }}
                                                        />
                                                    </div>
                                                    <div className="mt-1 text-right text-xs tabular-nums text-muted-foreground">
                                                        of{' '}
                                                        {money(
                                                            campaign.goal_amount,
                                                            campaign.currency,
                                                        )}
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="hidden px-3 py-3 text-right tabular-nums text-muted-foreground sm:table-cell">
                                                {campaign.donations_count}
                                            </td>
                                            <td className="hidden px-3 py-3 whitespace-nowrap text-muted-foreground md:table-cell">
                                                {campaign.deadline ? (
                                                    <span className="flex items-center gap-1">
                                                        <CalendarDays className="size-3.5" />
                                                        {new Date(
                                                            campaign.deadline,
                                                        ).toLocaleDateString()}
                                                    </span>
                                                ) : (
                                                    '—'
                                                )}
                                            </td>
                                            <td className="px-3 py-3">
                                                <div className="flex items-center justify-end gap-1">
                                                    <a
                                                        href={
                                                            publicShow(
                                                                campaign.slug,
                                                            ).url
                                                        }
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        title="Open public donation page"
                                                        className="flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground"
                                                    >
                                                        <ExternalLink className="size-4" />
                                                    </a>
                                                    <Link
                                                        href={analytics(
                                                            campaign.id,
                                                        )}
                                                        title="View analytics"
                                                        className="flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground"
                                                    >
                                                        <BarChart3 className="size-4" />
                                                    </Link>
                                                    {can.create && (
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            title="Duplicate campaign"
                                                            onClick={() =>
                                                                duplicate(
                                                                    campaign,
                                                                )
                                                            }
                                                        >
                                                            <Copy className="size-4" />
                                                        </Button>
                                                    )}
                                                    {can.update && (
                                                        <Link
                                                            href={edit(
                                                                campaign.id,
                                                            )}
                                                            title="Edit campaign"
                                                            className="flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground"
                                                        >
                                                            <Pencil className="size-4" />
                                                        </Link>
                                                    )}
                                                    {can.delete && (
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            title="Delete campaign"
                                                            onClick={() =>
                                                                remove(campaign)
                                                            }
                                                        >
                                                            <Trash2 className="size-4 text-destructive" />
                                                        </Button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}

