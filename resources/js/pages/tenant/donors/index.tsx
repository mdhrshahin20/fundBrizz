import { Head, Link, router, useForm } from '@inertiajs/react';
import { Bookmark, Download, Plus, Trash2, Upload, Users, X } from 'lucide-react';
import { useState } from 'react';
import { Pagination, type Paginated } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { destroy as destroySegment, store as storeSegment } from '@/routes/tenant/donor-segments';
import {
    create,
    destroy,
    exportMethod,
    importMethod,
    index as donorsIndex,
    show,
} from '@/routes/tenant/donors';

type Segment = {
    id: number;
    name: string;
    tag: string | null;
    min_value: number | null;
};

type Donor = {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    tags: string[];
    lifetime_value: number;
    donations_count: number;
    last_donated_at: string | null;
    is_major: boolean;
    is_recurring: boolean;
};

type Props = {
    donors: Paginated<Donor>;
    allTags: string[];
    activeTag: string | null;
    segments: Segment[];
    activeSegment: number | null;
    can: { create: boolean; update: boolean; delete: boolean };
};

function money(cents: number): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    }).format(cents / 100);
}

export default function DonorsIndex({
    donors,
    allTags,
    activeTag,
    segments,
    activeSegment,
    can,
}: Props) {
    const [saving, setSaving] = useState(false);
    const segmentForm = useForm({
        name: '',
        tag: activeTag ?? '',
        min_value: '',
    });

    const remove = (donor: Donor) => {
        if (confirm(`Delete ${donor.name}? Their donations will be kept but unlinked.`)) {
            router.delete(destroy(donor.id).url, { preserveScroll: true });
        }
    };

    const saveSegment = (e: React.FormEvent) => {
        e.preventDefault();
        segmentForm.transform((d) => ({ ...d, tag: activeTag ?? '' }));
        segmentForm.post(storeSegment().url, {
            onSuccess: () => {
                segmentForm.reset();
                setSaving(false);
            },
        });
    };

    return (
        <>
            <Head title="Donors" />

            <div className="flex flex-col gap-8">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Donors
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Your supporter CRM — {donors.total}{' '}
                            {donors.total === 1 ? 'donor' : 'donors'}.
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <a href={exportMethod().url}>
                            <Button variant="outline">
                                <Download className="size-4" />
                                Export
                            </Button>
                        </a>
                        {can.create && (
                            <Link href={importMethod()}>
                                <Button variant="outline">
                                    <Upload className="size-4" />
                                    Import
                                </Button>
                            </Link>
                        )}
                        {can.create && (
                            <Link href={create()}>
                                <Button>
                                    <Plus className="size-4" />
                                    Add donor
                                </Button>
                            </Link>
                        )}
                    </div>
                </div>

                {allTags.length > 0 && (
                    <div className="flex flex-wrap items-center gap-2">
                        <Link
                            href={donorsIndex().url}
                            className={cn(
                                'rounded-full border px-3 py-1 text-xs font-medium transition-colors',
                                activeTag === null
                                    ? 'border-transparent bg-foreground text-background'
                                    : 'border-border text-muted-foreground hover:bg-muted',
                            )}
                        >
                            All
                        </Link>
                        {allTags.map((tag) => (
                            <Link
                                key={tag}
                                href={`${donorsIndex().url}?tag=${encodeURIComponent(tag)}`}
                                className={cn(
                                    'rounded-full border px-3 py-1 text-xs font-medium transition-colors',
                                    activeTag === tag
                                        ? 'border-transparent bg-foreground text-background'
                                        : 'border-border text-muted-foreground hover:bg-muted',
                                )}
                            >
                                {tag}
                            </Link>
                        ))}
                    </div>
                )}

                {/* Saved segments */}
                <div className="flex flex-wrap items-center gap-2">
                    <span className="flex items-center gap-1 text-xs font-medium text-muted-foreground">
                        <Bookmark className="size-3.5" />
                        Segments
                    </span>
                    {segments.map((s) => (
                        <span
                            key={s.id}
                            className={cn(
                                'inline-flex items-center gap-1 rounded-full border px-3 py-1 text-xs font-medium',
                                activeSegment === s.id
                                    ? 'border-transparent bg-foreground text-background'
                                    : 'border-border text-muted-foreground',
                            )}
                        >
                            <Link
                                href={`${donorsIndex().url}?segment=${s.id}`}
                                className="hover:underline"
                            >
                                {s.name}
                            </Link>
                            {can.create && (
                                <button
                                    type="button"
                                    onClick={() =>
                                        router.delete(destroySegment(s.id).url, {
                                            preserveScroll: true,
                                        })
                                    }
                                    className="opacity-60 hover:opacity-100"
                                    aria-label={`Delete ${s.name}`}
                                >
                                    <X className="size-3" />
                                </button>
                            )}
                        </span>
                    ))}
                    {can.create &&
                        (saving ? (
                            <form
                                onSubmit={saveSegment}
                                className="flex items-center gap-2"
                            >
                                <Input
                                    autoFocus
                                    placeholder="Segment name"
                                    className="h-8 w-40"
                                    value={segmentForm.data.name}
                                    onChange={(e) =>
                                        segmentForm.setData(
                                            'name',
                                            e.target.value,
                                        )
                                    }
                                />
                                <div className="relative">
                                    <span className="pointer-events-none absolute left-2 top-1/2 -translate-y-1/2 text-xs text-muted-foreground">
                                        ≥$
                                    </span>
                                    <Input
                                        type="number"
                                        min="0"
                                        placeholder="min"
                                        className="h-8 w-24 pl-7"
                                        value={segmentForm.data.min_value}
                                        onChange={(e) =>
                                            segmentForm.setData(
                                                'min_value',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={
                                        !segmentForm.data.name ||
                                        segmentForm.processing
                                    }
                                >
                                    Save
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    onClick={() => setSaving(false)}
                                >
                                    Cancel
                                </Button>
                            </form>
                        ) : (
                            <button
                                type="button"
                                onClick={() => setSaving(true)}
                                className="rounded-full border border-dashed border-border px-3 py-1 text-xs font-medium text-muted-foreground hover:bg-muted"
                            >
                                + Save current view
                            </button>
                        ))}
                </div>

                {donors.total === 0 ? (
                    <div className="flex flex-col items-center justify-center gap-4 rounded-2xl border border-dashed border-border py-20 text-center">
                        <div className="flex size-12 items-center justify-center rounded-full bg-muted">
                            <Users className="size-6 text-muted-foreground" />
                        </div>
                        <div>
                            <h2 className="font-medium">No donors yet</h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Donors are added automatically when gifts come
                                in, or add one manually.
                            </p>
                        </div>
                        {can.create && (
                            <Link href={create()}>
                                <Button variant="outline">
                                    <Plus className="size-4" />
                                    Add donor
                                </Button>
                            </Link>
                        )}
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-2xl border border-border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        Donor
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        Lifetime value
                                    </th>
                                    <th className="px-4 py-3 text-right font-medium">
                                        Gifts
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        Last gift
                                    </th>
                                    <th className="px-4 py-3" />
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {donors.data.map((donor) => (
                                    <tr
                                        key={donor.id}
                                        className="hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3">
                                            <span className="flex flex-wrap items-center gap-1.5">
                                                <Link
                                                    href={show(donor.id)}
                                                    className="font-medium hover:underline"
                                                >
                                                    {donor.name}
                                                </Link>
                                                {donor.is_major && (
                                                    <span className="rounded-full bg-amber-500/15 px-2 py-0.5 text-[11px] font-medium text-amber-600 dark:text-amber-400">
                                                        Major
                                                    </span>
                                                )}
                                                {donor.is_recurring && (
                                                    <span className="rounded-full bg-blue-500/15 px-2 py-0.5 text-[11px] font-medium text-blue-600 dark:text-blue-400">
                                                        Recurring
                                                    </span>
                                                )}
                                            </span>
                                            {donor.email && (
                                                <div className="text-xs text-muted-foreground">
                                                    {donor.email}
                                                </div>
                                            )}
                                            {donor.tags.length > 0 && (
                                                <div className="mt-1 flex flex-wrap gap-1">
                                                    {donor.tags.map((tag) => (
                                                        <span
                                                            key={tag}
                                                            className="rounded-full bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground"
                                                        >
                                                            {tag}
                                                        </span>
                                                    ))}
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-right font-medium tabular-nums">
                                            {money(donor.lifetime_value)}
                                        </td>
                                        <td className="px-4 py-3 text-right tabular-nums text-muted-foreground">
                                            {donor.donations_count}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {donor.last_donated_at
                                                ? new Date(
                                                      donor.last_donated_at,
                                                  ).toLocaleDateString()
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {can.delete && (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    title="Delete donor"
                                                    onClick={() => remove(donor)}
                                                >
                                                    <Trash2 className="size-4 text-destructive" />
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {donors.total > 0 && <Pagination page={donors} />}
            </div>
        </>
    );
}

