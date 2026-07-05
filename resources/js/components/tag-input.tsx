import { X } from 'lucide-react';
import { useState } from 'react';

type Props = {
    value: string[];
    onChange: (tags: string[]) => void;
    placeholder?: string;
    disabled?: boolean;
};

/**
 * A simple tag editor: type and press Enter (or comma) to add, click × to remove.
 */
export function TagInput({ value, onChange, placeholder, disabled }: Props) {
    const [draft, setDraft] = useState('');

    const add = (raw: string) => {
        const tag = raw.trim();
        if (tag && !value.includes(tag)) {
            onChange([...value, tag]);
        }
        setDraft('');
    };

    const remove = (tag: string) => onChange(value.filter((t) => t !== tag));

    return (
        <div className="flex min-h-9 flex-wrap items-center gap-1.5 rounded-md border border-input bg-transparent px-2 py-1.5 shadow-sm focus-within:ring-1 focus-within:ring-ring">
            {value.map((tag) => (
                <span
                    key={tag}
                    className="inline-flex items-center gap-1 rounded-full bg-muted px-2 py-0.5 text-xs font-medium"
                >
                    {tag}
                    {!disabled && (
                        <button
                            type="button"
                            onClick={() => remove(tag)}
                            className="text-muted-foreground hover:text-foreground"
                            aria-label={`Remove ${tag}`}
                        >
                            <X className="size-3" />
                        </button>
                    )}
                </span>
            ))}
            {!disabled && (
                <input
                    value={draft}
                    onChange={(e) => setDraft(e.target.value)}
                    onKeyDown={(e) => {
                        if (e.key === 'Enter' || e.key === ',') {
                            e.preventDefault();
                            add(draft);
                        } else if (
                            e.key === 'Backspace' &&
                            draft === '' &&
                            value.length > 0
                        ) {
                            remove(value[value.length - 1]);
                        }
                    }}
                    onBlur={() => draft && add(draft)}
                    placeholder={value.length === 0 ? placeholder : ''}
                    className="min-w-24 flex-1 bg-transparent px-1 text-sm outline-none"
                />
            )}
        </div>
    );
}
