import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, FileUp, Upload } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/tenant/donors';
import { store } from '@/routes/tenant/donors/import';

type Field = 'name' | 'email' | 'phone';

const controlClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring';

/** Minimal CSV parser that tolerates quoted fields and commas within quotes. */
function parseCsv(text: string): string[][] {
    const rows: string[][] = [];
    let row: string[] = [];
    let field = '';
    let inQuotes = false;

    for (let i = 0; i < text.length; i++) {
        const c = text[i];

        if (inQuotes) {
            if (c === '"') {
                if (text[i + 1] === '"') {
                    field += '"';
                    i++;
                } else {
                    inQuotes = false;
                }
            } else {
                field += c;
            }
        } else if (c === '"') {
            inQuotes = true;
        } else if (c === ',') {
            row.push(field);
            field = '';
        } else if (c === '\n' || c === '\r') {
            if (c === '\r' && text[i + 1] === '\n') {
i++;
}

            row.push(field);
            rows.push(row);
            row = [];
            field = '';
        } else {
            field += c;
        }
    }

    if (field !== '' || row.length > 0) {
        row.push(field);
        rows.push(row);
    }

    return rows.filter((r) => r.some((cell) => cell.trim() !== ''));
}

function guessColumn(headers: string[], field: Field): number {
    const idx = headers.findIndex((h) =>
        h.toLowerCase().includes(field === 'name' ? 'name' : field),
    );

    return idx;
}

export default function DonorImport() {
    const [headers, setHeaders] = useState<string[] | null>(null);
    const [dataRows, setDataRows] = useState<string[][]>([]);
    const [mapping, setMapping] = useState<Record<Field, number>>({
        name: -1,
        email: -1,
        phone: -1,
    });

    const form = useForm<{
        rows: { name: string; email: string; phone: string }[];
    }>({
        rows: [],
    });

    const onFile = (file: File | undefined) => {
        if (!file) {
return;
}

        const reader = new FileReader();
        reader.onload = () => {
            const parsed = parseCsv(String(reader.result));

            if (parsed.length === 0) {
return;
}

            const [head, ...rest] = parsed;
            setHeaders(head);
            setDataRows(rest);
            setMapping({
                name: guessColumn(head, 'name'),
                email: guessColumn(head, 'email'),
                phone: guessColumn(head, 'phone'),
            });
        };
        reader.readAsText(file);
    };

    const mappedRows = useMemo(
        () =>
            dataRows
                .map((r) => ({
                    name:
                        mapping.name >= 0 ? (r[mapping.name] ?? '').trim() : '',
                    email:
                        mapping.email >= 0
                            ? (r[mapping.email] ?? '').trim()
                            : '',
                    phone:
                        mapping.phone >= 0
                            ? (r[mapping.phone] ?? '').trim()
                            : '',
                }))
                .filter((r) => r.name !== ''),
        [dataRows, mapping],
    );

    const confirmImport = () => {
        form.transform(() => ({ rows: mappedRows }));
        form.post(store().url);
    };

    return (
        <>
            <Head title="Import donors" />

            <div className="flex flex-col gap-6">
                <Link
                    href={index()}
                    className="flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    Back to donors
                </Link>

                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Import donors
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Upload a CSV, map the columns, and confirm. Donors are
                        matched by email — existing records are updated.
                    </p>
                </div>

                {!headers ? (
                    <label className="flex cursor-pointer flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-border bg-card py-16 text-center transition-colors hover:bg-muted/40">
                        <div className="flex size-12 items-center justify-center rounded-full bg-muted">
                            <FileUp className="size-6 text-muted-foreground" />
                        </div>
                        <div>
                            <div className="font-medium">Choose a CSV file</div>
                            <div className="text-sm text-muted-foreground">
                                Columns for name, email, and phone.
                            </div>
                        </div>
                        <input
                            type="file"
                            accept=".csv,text/csv"
                            className="hidden"
                            onChange={(e) => onFile(e.target.files?.[0])}
                        />
                    </label>
                ) : (
                    <>
                        {/* Column mapping */}
                        <section className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                            <h2 className="font-medium">Map columns</h2>
                            <div className="grid gap-4 sm:grid-cols-3">
                                {(['name', 'email', 'phone'] as Field[]).map(
                                    (field) => (
                                        <div key={field} className="grid gap-2">
                                            <Label className="capitalize">
                                                {field}
                                                {field === 'name' && ' *'}
                                            </Label>
                                            <select
                                                className={controlClass}
                                                value={mapping[field]}
                                                onChange={(e) =>
                                                    setMapping((m) => ({
                                                        ...m,
                                                        [field]: Number(
                                                            e.target.value,
                                                        ),
                                                    }))
                                                }
                                            >
                                                <option value={-1}>
                                                    — none —
                                                </option>
                                                {headers.map((h, i) => (
                                                    <option key={i} value={i}>
                                                        {h || `Column ${i + 1}`}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                    ),
                                )}
                            </div>
                        </section>

                        {/* Preview */}
                        <section className="flex flex-col gap-3">
                            <div className="text-sm text-muted-foreground">
                                {mappedRows.length} donor
                                {mappedRows.length === 1 ? '' : 's'} ready to
                                import{' '}
                                {mapping.name < 0 && (
                                    <span className="text-destructive">
                                        — map the Name column first.
                                    </span>
                                )}
                            </div>
                            <div className="overflow-hidden rounded-2xl border border-border bg-card">
                                <table className="w-full text-sm">
                                    <thead className="bg-muted/50 text-left text-muted-foreground">
                                        <tr>
                                            <th className="px-4 py-2 font-medium">
                                                Name
                                            </th>
                                            <th className="px-4 py-2 font-medium">
                                                Email
                                            </th>
                                            <th className="px-4 py-2 font-medium">
                                                Phone
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-border">
                                        {mappedRows.slice(0, 6).map((r, i) => (
                                            <tr key={i}>
                                                <td className="px-4 py-2 font-medium">
                                                    {r.name}
                                                </td>
                                                <td className="px-4 py-2 text-muted-foreground">
                                                    {r.email || '—'}
                                                </td>
                                                <td className="px-4 py-2 text-muted-foreground">
                                                    {r.phone || '—'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <div className="flex items-center gap-3">
                            <Button
                                onClick={confirmImport}
                                disabled={
                                    mapping.name < 0 ||
                                    mappedRows.length === 0 ||
                                    form.processing
                                }
                            >
                                <Upload className="size-4" />
                                Import {mappedRows.length} donor
                                {mappedRows.length === 1 ? '' : 's'}
                            </Button>
                            <Button
                                variant="ghost"
                                onClick={() => {
                                    setHeaders(null);
                                    setDataRows([]);
                                }}
                            >
                                Choose a different file
                            </Button>
                        </div>
                    </>
                )}
            </div>
        </>
    );
}
