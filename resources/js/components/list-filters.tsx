import { router } from '@inertiajs/react';
import { Search, SlidersHorizontal, X } from 'lucide-react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

export type FilterValues = Record<string, string>;

/**
 * Drives server-side list filtering with Inertia. Text inputs should pass
 * `{ debounce: true }` so the visit fires after the user pauses typing; selects,
 * pills and toggles apply immediately. Empty values are dropped from the query
 * string so the URL stays clean and shareable.
 */
export function useListFilters(
    baseUrl: string,
    initial: FilterValues,
    defaults: FilterValues = {},
) {
    const [values, setValues] = useState<FilterValues>(initial);
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null);
    const initialKey = JSON.stringify(initial);

    // Re-sync when the server sends different filters (browser back/forward, reset).
    useEffect(() => {
        setValues(JSON.parse(initialKey) as FilterValues);
    }, [initialKey]);

    const visit = useCallback(
        (next: FilterValues) => {
            const query: FilterValues = {};
            for (const [key, value] of Object.entries(next)) {
                if (value !== '' && value != null) {
                    query[key] = value;
                }
            }
            router.get(baseUrl, query, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        },
        [baseUrl],
    );

    const set = useCallback(
        (key: string, value: string, opts?: { debounce?: boolean }) => {
            setValues((prev) => {
                const next = { ...prev, [key]: value };
                if (timer.current) {
                    clearTimeout(timer.current);
                }
                if (opts?.debounce) {
                    timer.current = setTimeout(() => visit(next), 350);
                } else {
                    visit(next);
                }
                return next;
            });
        },
        [visit],
    );

    const reset = useCallback(() => {
        if (timer.current) {
            clearTimeout(timer.current);
        }
        setValues({});
        router.get(
            baseUrl,
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, [baseUrl]);

    // Count only values that differ from their default (empty or the passed
    // default), so a page's default sort doesn't read as an active filter.
    const activeCount = useMemo(
        () =>
            Object.entries(values).filter(
                ([key, value]) =>
                    value !== '' &&
                    value != null &&
                    value !== (defaults[key] ?? ''),
            ).length,
        [values, defaults],
    );

    return { values, set, reset, activeCount };
}

/** Debounced search box with a leading icon and a clear button. */
export function SearchField({
    value,
    onChange,
    placeholder = 'Search…',
    className,
}: {
    value: string;
    onChange: (value: string) => void;
    placeholder?: string;
    className?: string;
}) {
    return (
        <div className={cn('relative min-w-[12rem] flex-1', className)}>
            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
            <Input
                value={value}
                onChange={(e) => onChange(e.target.value)}
                placeholder={placeholder}
                className="pl-9"
            />
            {value !== '' && (
                <button
                    type="button"
                    onClick={() => onChange('')}
                    aria-label="Clear search"
                    className="absolute top-1/2 right-2 -translate-y-1/2 rounded-sm p-0.5 text-muted-foreground hover:text-foreground"
                >
                    <X className="size-3.5" />
                </button>
            )}
        </div>
    );
}

export type SelectOption = { value: string; label: string };

/** Native select styled to match the app's inputs, for filter dropdowns. */
export function SelectField({
    value,
    onChange,
    options,
    placeholder,
    className,
}: {
    value: string;
    onChange: (value: string) => void;
    options: SelectOption[];
    placeholder?: string;
    className?: string;
}) {
    return (
        <select
            value={value}
            onChange={(e) => onChange(e.target.value)}
            className={cn(
                'h-9 rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
                value === '' && 'text-muted-foreground',
                className,
            )}
        >
            {placeholder !== undefined && <option value="">{placeholder}</option>}
            {options.map((option) => (
                <option key={option.value} value={option.value}>
                    {option.label}
                </option>
            ))}
        </select>
    );
}

/** A row of mutually-exclusive filter pills (e.g. status quick-filters). */
export function PillGroup({
    value,
    onChange,
    options,
    allLabel = 'All',
}: {
    value: string;
    onChange: (value: string) => void;
    options: SelectOption[];
    allLabel?: string;
}) {
    return (
        <div className="flex flex-wrap items-center gap-1.5">
            <Pill active={value === ''} onClick={() => onChange('')}>
                {allLabel}
            </Pill>
            {options.map((option) => (
                <Pill
                    key={option.value}
                    active={value === option.value}
                    onClick={() => onChange(option.value)}
                >
                    {option.label}
                </Pill>
            ))}
        </div>
    );
}

function Pill({
    active,
    onClick,
    children,
}: {
    active: boolean;
    onClick: () => void;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            className={cn(
                'rounded-full border px-3 py-1 text-xs font-medium capitalize transition-colors',
                active
                    ? 'border-transparent bg-foreground text-background'
                    : 'border-border text-muted-foreground hover:bg-muted',
            )}
        >
            {children}
        </button>
    );
}

/** Toggle button that reveals an advanced-filters panel, badged with a count. */
export function AdvancedToggle({
    open,
    onToggle,
    activeCount,
}: {
    open: boolean;
    onToggle: () => void;
    activeCount: number;
}) {
    return (
        <Button
            type="button"
            variant={open ? 'secondary' : 'outline'}
            onClick={onToggle}
        >
            <SlidersHorizontal className="size-4" />
            Filters
            {activeCount > 0 && (
                <span className="ml-1 inline-flex min-w-5 items-center justify-center rounded-full bg-foreground px-1.5 text-[11px] font-semibold text-background">
                    {activeCount}
                </span>
            )}
        </Button>
    );
}

/** Labelled cell used inside an advanced-filters panel. */
export function FilterField({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <label className="flex flex-col gap-1.5">
            <span className="text-xs font-medium text-muted-foreground">
                {label}
            </span>
            {children}
        </label>
    );
}
