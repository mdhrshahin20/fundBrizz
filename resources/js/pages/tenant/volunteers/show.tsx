import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Award, ArrowLeft, Clock, Plus, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { certificate, index, update } from '@/routes/tenant/volunteers';

type HourEntry = {
    id: number;
    hours: number;
    date: string;
    note: string | null;
};

type VolunteerData = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    skills: string[];
    availability: string[];
    status: string;
    notes: string | null;
    total_hours: number;
};

type Props = {
    volunteer: VolunteerData;
    hours: HourEntry[];
    availabilityOptions: string[];
};

const controlClass =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-ring';

export default function VolunteerShow({
    volunteer,
    hours,
    availabilityOptions,
}: Props) {
    const { flash } = usePage<{ flash: { status: string | null } }>().props;

    const form = useForm<{
        name: string;
        email: string;
        phone: string;
        skills: string;
        availability: string[];
        status: string;
        notes: string;
    }>({
        name: volunteer.name,
        email: volunteer.email,
        phone: volunteer.phone ?? '',
        skills: volunteer.skills.join(', '),
        availability: volunteer.availability,
        status: volunteer.status,
        notes: volunteer.notes ?? '',
    });

    const hoursForm = useForm<{ hours: string; date: string; note: string }>({
        hours: '',
        date: new Date().toISOString().slice(0, 10),
        note: '',
    });

    const toggleAvailability = (option: string) => {
        form.setData(
            'availability',
            form.data.availability.includes(option)
                ? form.data.availability.filter((a) => a !== option)
                : [...form.data.availability, option],
        );
    };

    const save = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({
            ...d,
            skills: d.skills
                .split(',')
                .map((s) => s.trim())
                .filter(Boolean),
        }));
        form.patch(update(volunteer.id).url, { preserveScroll: true });
    };

    const logHours = (e: React.FormEvent) => {
        e.preventDefault();
        hoursForm.post(`/volunteers/${volunteer.id}/hours`, {
            preserveScroll: true,
            onSuccess: () => hoursForm.reset('hours', 'note'),
        });
    };

    const removeHours = (id: number) => {
        router.delete(`/volunteers/${volunteer.id}/hours/${id}`, {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title={volunteer.name} />

            <div className="mx-auto flex max-w-3xl flex-col gap-6">
                <div>
                    <Link
                        href={index()}
                        className="mb-2 inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to volunteers
                    </Link>
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {volunteer.name}
                            </h1>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {volunteer.total_hours} hours contributed
                            </p>
                        </div>
                        <a
                            href={certificate(volunteer.id).url}
                            className="inline-flex h-10 items-center gap-2 rounded-full border border-input px-4 text-sm font-medium hover:bg-muted"
                        >
                            <Award className="size-4" />
                            Certificate
                        </a>
                    </div>
                </div>

                {flash.status && (
                    <div className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300">
                        {flash.status}
                    </div>
                )}

                {/* Details */}
                <form
                    onSubmit={save}
                    className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm"
                >
                    <h2 className="text-sm font-medium">Details</h2>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">Name</label>
                            <input
                                className={controlClass}
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                            />
                            <InputError message={form.errors.name} />
                        </div>
                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">Email</label>
                            <input
                                type="email"
                                className={controlClass}
                                value={form.data.email}
                                onChange={(e) =>
                                    form.setData('email', e.target.value)
                                }
                            />
                            <InputError message={form.errors.email} />
                        </div>
                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">Phone</label>
                            <input
                                className={controlClass}
                                value={form.data.phone}
                                onChange={(e) =>
                                    form.setData('phone', e.target.value)
                                }
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <label className="text-sm font-medium">
                                Status
                            </label>
                            <select
                                className={controlClass}
                                value={form.data.status}
                                onChange={(e) =>
                                    form.setData('status', e.target.value)
                                }
                            >
                                <option value="pending">Pending</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">
                            Skills{' '}
                            <span className="text-muted-foreground">
                                (comma separated)
                            </span>
                        </label>
                        <input
                            className={controlClass}
                            value={form.data.skills}
                            onChange={(e) =>
                                form.setData('skills', e.target.value)
                            }
                        />
                    </div>

                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">
                            Availability
                        </label>
                        <div className="flex flex-wrap gap-2">
                            {availabilityOptions.map((option) => (
                                <label
                                    key={option}
                                    className="flex cursor-pointer items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        checked={form.data.availability.includes(
                                            option,
                                        )}
                                        onChange={() =>
                                            toggleAvailability(option)
                                        }
                                        className="size-4 accent-primary"
                                    />
                                    {option}
                                </label>
                            ))}
                        </div>
                    </div>

                    <div className="grid gap-1.5">
                        <label className="text-sm font-medium">Notes</label>
                        <textarea
                            rows={3}
                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-ring focus:outline-none"
                            value={form.data.notes}
                            onChange={(e) =>
                                form.setData('notes', e.target.value)
                            }
                        />
                    </div>

                    <div>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="inline-flex h-10 items-center rounded-full bg-primary px-6 text-sm font-semibold text-primary-foreground hover:opacity-90 disabled:opacity-60"
                        >
                            Save
                        </button>
                    </div>
                </form>

                {/* Hours */}
                <div className="flex flex-col gap-4 rounded-2xl border border-border bg-card p-6 shadow-sm">
                    <h2 className="flex items-center gap-2 text-sm font-medium">
                        <Clock className="size-4" />
                        Hours ({volunteer.total_hours})
                    </h2>

                    <form
                        onSubmit={logHours}
                        className="grid gap-3 sm:grid-cols-[110px_150px_1fr_auto] sm:items-end"
                    >
                        <div className="grid gap-1.5">
                            <label className="text-xs font-medium text-muted-foreground">
                                Hours
                            </label>
                            <input
                                type="number"
                                min="0.25"
                                step="0.25"
                                className={controlClass}
                                value={hoursForm.data.hours}
                                onChange={(e) =>
                                    hoursForm.setData('hours', e.target.value)
                                }
                            />
                            <InputError message={hoursForm.errors.hours} />
                        </div>
                        <div className="grid gap-1.5">
                            <label className="text-xs font-medium text-muted-foreground">
                                Date
                            </label>
                            <input
                                type="date"
                                className={controlClass}
                                value={hoursForm.data.date}
                                onChange={(e) =>
                                    hoursForm.setData('date', e.target.value)
                                }
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <label className="text-xs font-medium text-muted-foreground">
                                Note
                            </label>
                            <input
                                className={controlClass}
                                placeholder="e.g. Gala setup"
                                value={hoursForm.data.note}
                                onChange={(e) =>
                                    hoursForm.setData('note', e.target.value)
                                }
                            />
                        </div>
                        <button
                            type="submit"
                            disabled={hoursForm.processing}
                            className="mb-0.5 inline-flex h-10 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-semibold text-primary-foreground hover:opacity-90 disabled:opacity-60"
                        >
                            <Plus className="size-4" />
                            Log
                        </button>
                    </form>

                    {hours.length > 0 && (
                        <ul className="divide-y divide-border border-t border-border">
                            {hours.map((h) => (
                                <li
                                    key={h.id}
                                    className="flex items-center justify-between gap-3 py-2.5 text-sm"
                                >
                                    <div>
                                        <span className="font-medium tabular-nums">
                                            {h.hours}h
                                        </span>
                                        <span className="ml-2 text-muted-foreground">
                                            {h.date}
                                            {h.note ? ` · ${h.note}` : ''}
                                        </span>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => removeHours(h.id)}
                                        className="text-muted-foreground hover:text-red-600"
                                        aria-label="Remove"
                                    >
                                        <Trash2 className="size-4" />
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </>
    );
}
