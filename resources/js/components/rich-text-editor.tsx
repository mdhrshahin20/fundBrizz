import Image from '@tiptap/extension-image';
import Link from '@tiptap/extension-link';
import Placeholder from '@tiptap/extension-placeholder';
import { EditorContent, useEditor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import {
    Bold,
    Code,
    Heading2,
    Heading3,
    ImageIcon,
    Italic,
    Link2,
    List,
    ListOrdered,
    Minus,
    Quote,
    Redo2,
    Strikethrough,
    Undo2,
} from 'lucide-react';
import type { ComponentType } from 'react';
import { useRef } from 'react';
import { uploadImage } from '@/routes/admin/blog';
import { cn } from '@/lib/utils';

type Props = {
    value: string;
    onChange: (html: string) => void;
    placeholder?: string;
};

/** POST an image file to the admin upload endpoint; returns its public URL. */
async function uploadFile(file: File): Promise<string | null> {
    const xsrf = decodeURIComponent(
        (document.cookie.match(/XSRF-TOKEN=([^;]+)/) ?? [])[1] ?? '',
    );
    const data = new FormData();
    data.append('file', file);

    const res = await fetch(uploadImage().url, {
        method: 'POST',
        headers: { 'X-XSRF-TOKEN': xsrf, Accept: 'application/json' },
        credentials: 'same-origin',
        body: data,
    });
    if (!res.ok) {
        return null;
    }
    const json = (await res.json()) as { url?: string | null };
    return json.url ?? null;
}

/**
 * A TipTap rich-text editor with a compact toolbar. Emits sanitized-ready HTML
 * on every change; the server sanitizes again before storage. `immediatelyRender`
 * is off so it is safe under Inertia SSR.
 */
export default function RichTextEditor({ value, onChange, placeholder }: Props) {
    const editor = useEditor({
        immediatelyRender: false,
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3] },
            }),
            Link.configure({
                openOnClick: false,
                autolink: true,
                HTMLAttributes: { rel: 'noopener noreferrer', target: '_blank' },
            }),
            Image,
            Placeholder.configure({
                placeholder: placeholder ?? 'Write your story…',
            }),
        ],
        content: value || '',
        editorProps: {
            attributes: {
                class: 'blog-content min-h-[22rem] px-4 py-3 focus:outline-none',
            },
        },
        onUpdate: ({ editor }) => onChange(editor.getHTML()),
    });

    const fileRef = useRef<HTMLInputElement>(null);

    if (!editor) {
        return (
            <div className="min-h-[26rem] rounded-xl border border-input bg-muted/20" />
        );
    }

    const setLink = () => {
        const prev = editor.getAttributes('link').href as string | undefined;
        const url = window.prompt('Link URL', prev ?? 'https://');
        if (url === null) {
            return;
        }
        if (url === '') {
            editor.chain().focus().extendMarkRange('link').unsetLink().run();
            return;
        }
        editor
            .chain()
            .focus()
            .extendMarkRange('link')
            .setLink({ href: url })
            .run();
    };

    const insertUpload = async (file: File) => {
        if (!file.type.startsWith('image/')) {
            return;
        }
        const url = await uploadFile(file);
        if (url) {
            editor.chain().focus().setImage({ src: url }).run();
        }
    };

    const addImage = () => fileRef.current?.click();

    const onPaste = (e: React.ClipboardEvent) => {
        const item = Array.from(e.clipboardData.items).find((i) =>
            i.type.startsWith('image/'),
        );
        const file = item?.getAsFile();
        if (file) {
            e.preventDefault();
            void insertUpload(file);
        }
    };

    const onDrop = (e: React.DragEvent) => {
        const file = Array.from(e.dataTransfer.files).find((f) =>
            f.type.startsWith('image/'),
        );
        if (file) {
            e.preventDefault();
            void insertUpload(file);
        }
    };

    return (
        <div
            className="overflow-hidden rounded-xl border border-input bg-background focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50"
            onPaste={onPaste}
            onDrop={onDrop}
        >
            <input
                ref={fileRef}
                type="file"
                accept="image/*"
                className="hidden"
                onChange={(e) => {
                    const file = e.target.files?.[0];
                    if (file) {
                        void insertUpload(file);
                    }
                    e.target.value = '';
                }}
            />
            <div className="flex flex-wrap items-center gap-0.5 border-b border-border bg-muted/40 p-1.5">
                <Btn
                    icon={Bold}
                    label="Bold"
                    active={editor.isActive('bold')}
                    onClick={() => editor.chain().focus().toggleBold().run()}
                />
                <Btn
                    icon={Italic}
                    label="Italic"
                    active={editor.isActive('italic')}
                    onClick={() => editor.chain().focus().toggleItalic().run()}
                />
                <Btn
                    icon={Strikethrough}
                    label="Strikethrough"
                    active={editor.isActive('strike')}
                    onClick={() => editor.chain().focus().toggleStrike().run()}
                />
                <Divider />
                <Btn
                    icon={Heading2}
                    label="Heading"
                    active={editor.isActive('heading', { level: 2 })}
                    onClick={() =>
                        editor.chain().focus().toggleHeading({ level: 2 }).run()
                    }
                />
                <Btn
                    icon={Heading3}
                    label="Subheading"
                    active={editor.isActive('heading', { level: 3 })}
                    onClick={() =>
                        editor.chain().focus().toggleHeading({ level: 3 }).run()
                    }
                />
                <Divider />
                <Btn
                    icon={List}
                    label="Bullet list"
                    active={editor.isActive('bulletList')}
                    onClick={() =>
                        editor.chain().focus().toggleBulletList().run()
                    }
                />
                <Btn
                    icon={ListOrdered}
                    label="Numbered list"
                    active={editor.isActive('orderedList')}
                    onClick={() =>
                        editor.chain().focus().toggleOrderedList().run()
                    }
                />
                <Btn
                    icon={Quote}
                    label="Quote"
                    active={editor.isActive('blockquote')}
                    onClick={() =>
                        editor.chain().focus().toggleBlockquote().run()
                    }
                />
                <Btn
                    icon={Code}
                    label="Code block"
                    active={editor.isActive('codeBlock')}
                    onClick={() => editor.chain().focus().toggleCodeBlock().run()}
                />
                <Divider />
                <Btn
                    icon={Link2}
                    label="Link"
                    active={editor.isActive('link')}
                    onClick={setLink}
                />
                <Btn icon={ImageIcon} label="Image" onClick={addImage} />
                <Btn
                    icon={Minus}
                    label="Divider"
                    onClick={() =>
                        editor.chain().focus().setHorizontalRule().run()
                    }
                />
                <Divider />
                <Btn
                    icon={Undo2}
                    label="Undo"
                    onClick={() => editor.chain().focus().undo().run()}
                />
                <Btn
                    icon={Redo2}
                    label="Redo"
                    onClick={() => editor.chain().focus().redo().run()}
                />
            </div>
            <EditorContent editor={editor} />
        </div>
    );
}

function Btn({
    icon: Icon,
    label,
    active,
    onClick,
}: {
    icon: ComponentType<{ className?: string }>;
    label: string;
    active?: boolean;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            title={label}
            aria-label={label}
            aria-pressed={active}
            onClick={onClick}
            className={cn(
                'flex size-8 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                active && 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
            )}
        >
            <Icon className="size-4" />
        </button>
    );
}

function Divider() {
    return <span className="mx-1 h-5 w-px bg-border" />;
}
