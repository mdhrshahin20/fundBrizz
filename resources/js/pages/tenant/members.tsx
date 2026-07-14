import { Form, Head, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { destroy, store, update } from '@/routes/tenant/members';

type Member = {
    id: number;
    name: string;
    email: string;
    role: string | null;
    is_you: boolean;
    joined_at: string | null;
};

type Props = {
    members: Member[];
    assignableRoles: string[];
    can: {
        invite: boolean;
        update: boolean;
        delete: boolean;
    };
    usage: {
        members: number;
        members_limit: number | null;
    };
};

const selectClass =
    'h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-ring disabled:cursor-not-allowed disabled:opacity-50';

export default function Members({
    members,
    assignableRoles,
    can,
    usage,
}: Props) {
    const atLimit =
        usage.members_limit !== null && usage.members >= usage.members_limit;
    const changeRole = (member: Member, role: string) => {
        if (role === member.role) {
            return;
        }

        router.patch(update(member.id).url, { role }, { preserveScroll: true });
    };

    const removeMember = (member: Member) => {
        if (confirm(`Remove ${member.name} from this workspace?`)) {
            router.delete(destroy(member.id).url, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Members" />

            <div className="flex flex-col gap-8">
                <div>
                    <h1 className="text-2xl font-semibold">Members</h1>
                    <p className="text-sm text-muted-foreground">
                        Invite teammates and manage their roles.{' '}
                        <span className={atLimit ? 'text-destructive' : ''}>
                            {usage.members}
                            {usage.members_limit !== null
                                ? ` / ${usage.members_limit}`
                                : ''}{' '}
                            {usage.members_limit !== null && atLimit
                                ? '— plan limit reached'
                                : 'members'}
                        </span>
                    </p>
                </div>

                {can.invite && (
                    <Form
                        {...store.form()}
                        resetOnSuccess={['name', 'email']}
                        disableWhileProcessing
                        className="rounded-xl border border-border p-5"
                    >
                        {({ processing, errors }) => (
                            <div className="flex flex-col gap-4">
                                <h2 className="font-medium">Invite a member</h2>
                                <div className="grid gap-4 sm:grid-cols-[1fr_1fr_auto_auto] sm:items-end">
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">Name</Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            required
                                            placeholder="Jane Doe"
                                        />
                                        <InputError message={errors.name} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="email">Email</Label>
                                        <Input
                                            id="email"
                                            name="email"
                                            type="email"
                                            required
                                            placeholder="jane@example.com"
                                        />
                                        <InputError message={errors.email} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="role">Role</Label>
                                        <select
                                            id="role"
                                            name="role"
                                            defaultValue={assignableRoles.at(
                                                -1,
                                            )}
                                            className={selectClass}
                                        >
                                            {assignableRoles.map((role) => (
                                                <option key={role} value={role}>
                                                    {role}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError message={errors.role} />
                                    </div>
                                    <Button type="submit">
                                        {processing && <Spinner />}
                                        Send invite
                                    </Button>
                                </div>
                            </div>
                        )}
                    </Form>
                )}

                <div className="overflow-hidden rounded-xl border border-border bg-card">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 font-medium">
                                    Member
                                </th>
                                <th className="px-4 py-3 font-medium">Role</th>
                                <th className="px-4 py-3 font-medium">
                                    Joined
                                </th>
                                <th className="px-4 py-3" />
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {members.map((member) => {
                                const isOwner = member.role === 'Owner';
                                const locked = isOwner || member.is_you;

                                return (
                                    <tr key={member.id}>
                                        <td className="px-4 py-3">
                                            <div className="font-medium">
                                                {member.name}
                                                {member.is_you && (
                                                    <span className="ml-2 text-xs text-muted-foreground">
                                                        (you)
                                                    </span>
                                                )}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {member.email}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            {can.update && !locked ? (
                                                <select
                                                    value={member.role ?? ''}
                                                    onChange={(e) =>
                                                        changeRole(
                                                            member,
                                                            e.target.value,
                                                        )
                                                    }
                                                    className={selectClass}
                                                >
                                                    {assignableRoles.map(
                                                        (role) => (
                                                            <option
                                                                key={role}
                                                                value={role}
                                                            >
                                                                {role}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                            ) : (
                                                <Badge
                                                    variant={
                                                        isOwner
                                                            ? 'default'
                                                            : 'secondary'
                                                    }
                                                >
                                                    {member.role ?? '—'}
                                                </Badge>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {member.joined_at ?? '—'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {can.delete && !locked && (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    title="Remove member"
                                                    onClick={() =>
                                                        removeMember(member)
                                                    }
                                                >
                                                    <Trash2 className="size-4 text-destructive" />
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}
