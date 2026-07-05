import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import InputError from '@/components/input-error';
import { TagInput } from '@/components/tag-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store, update } from '@/routes/tenant/donors';

type ExistingDonor = {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    notes: string | null;
    tags: string[];
};

type Props = {
    donor: ExistingDonor | null;
};

const controlClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring';

export default function DonorForm({ donor }: Props) {
    const editing = donor !== null;

    const form = useForm<{
        name: string;
        email: string;
        phone: string;
        notes: string;
        tags: string[];
    }>({
        name: donor?.name ?? '',
        email: donor?.email ?? '',
        phone: donor?.phone ?? '',
        notes: donor?.notes ?? '',
        tags: donor?.tags ?? [],
    });

    const { data, setData, errors, processing } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editing && donor) {
            form.put(update(donor.id).url);
        } else {
            form.post(store().url);
        }
    };

    return (
        <>
            <Head title={editing ? `Edit ${donor?.name}` : 'Add donor'} />

            <div className="mx-auto flex max-w-xl flex-col gap-6">
                <Link
                    href={index()}
                    className="flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" />
                    Back to donors
                </Link>

                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {editing ? 'Edit donor' : 'Add donor'}
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {editing
                            ? 'Update this supporter’s contact details.'
                            : 'Create a supporter record in your CRM.'}
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm"
                >
                    <div className="grid gap-2">
                        <Label htmlFor="name">Name</Label>
                        <Input
                            id="name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            placeholder="Jane Doe"
                        />
                        <InputError message={errors.name} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="email">Email</Label>
                            <Input
                                id="email"
                                type="email"
                                value={data.email}
                                onChange={(e) =>
                                    setData('email', e.target.value)
                                }
                                placeholder="jane@example.com"
                            />
                            <InputError message={errors.email} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="phone">Phone</Label>
                            <Input
                                id="phone"
                                value={data.phone}
                                onChange={(e) =>
                                    setData('phone', e.target.value)
                                }
                                placeholder="+1 555 000 1234"
                            />
                            <InputError message={errors.phone} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label>Tags</Label>
                        <TagInput
                            value={data.tags}
                            onChange={(tags) => setData('tags', tags)}
                            placeholder="e.g. major-donor, monthly — Enter to add"
                        />
                        <InputError message={errors.tags} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="notes">Notes</Label>
                        <textarea
                            id="notes"
                            className={`${controlClass} h-28 py-2`}
                            value={data.notes}
                            onChange={(e) => setData('notes', e.target.value)}
                            placeholder="Anything worth remembering about this donor…"
                        />
                        <InputError message={errors.notes} />
                    </div>

                    <div className="flex items-center gap-3">
                        <Button type="submit" disabled={processing}>
                            {editing ? 'Save changes' : 'Add donor'}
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

