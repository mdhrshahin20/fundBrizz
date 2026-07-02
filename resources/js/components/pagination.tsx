import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { cn } from '@/lib/utils';

/** A Laravel length-aware paginator, as serialized to an Inertia prop. */
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

const buttonClass =
    'inline-flex h-9 items-center gap-1 rounded-md border border-border px-3 text-sm font-medium transition-colors hover:bg-muted';

export function Pagination<T>({ page }: { page: Paginated<T> }) {
    if (page.total === 0) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 pt-1">
            <p className="text-sm text-muted-foreground">
                Showing <span className="font-medium text-foreground">{page.from ?? 0}</span>–
                <span className="font-medium text-foreground">{page.to ?? 0}</span> of{' '}
                <span className="font-medium text-foreground">{page.total}</span>
            </p>

            {page.last_page > 1 && (
                <div className="flex items-center gap-2">
                    {page.prev_page_url ? (
                        <Link
                            href={page.prev_page_url}
                            preserveScroll
                            className={buttonClass}
                        >
                            <ChevronLeft className="size-4" />
                            Previous
                        </Link>
                    ) : (
                        <span className={cn(buttonClass, 'opacity-40')}>
                            <ChevronLeft className="size-4" />
                            Previous
                        </span>
                    )}

                    <span className="px-1 text-sm text-muted-foreground">
                        Page {page.current_page} of {page.last_page}
                    </span>

                    {page.next_page_url ? (
                        <Link
                            href={page.next_page_url}
                            preserveScroll
                            className={buttonClass}
                        >
                            Next
                            <ChevronRight className="size-4" />
                        </Link>
                    ) : (
                        <span className={cn(buttonClass, 'opacity-40')}>
                            Next
                            <ChevronRight className="size-4" />
                        </span>
                    )}
                </div>
            )}
        </div>
    );
}
