<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PlanFeatures;
use App\Support\RolesAndPermissions;
use App\Support\TenantAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Manage the members (users) of the current tenant. Every query here runs
 * against the tenant database; authorization is enforced by the spatie
 * permissions seeded into that database (see the `can:` route middleware).
 */
class MemberController extends Controller
{
    public function index(Request $request): Response
    {
        $members = User::with('roles')->orderBy('name')->get()->map(fn (User $user) => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->roles->pluck('name')->first(),
            'is_you' => $user->is($request->user()),
            'joined_at' => $user->created_at?->toDateString(),
        ]);

        return Inertia::render('tenant/members', [
            'members' => $members,
            // Roles an admin may assign through the UI (Owner is reserved).
            'assignableRoles' => [RolesAndPermissions::ADMIN, RolesAndPermissions::MEMBER],
            'can' => [
                'invite' => $request->user()->can(RolesAndPermissions::MEMBERS_INVITE),
                'update' => $request->user()->can(RolesAndPermissions::MEMBERS_UPDATE),
                'delete' => $request->user()->can(RolesAndPermissions::MEMBERS_DELETE),
            ],
            // Plan member cap: [used, limit]. limit === null means unlimited.
            'usage' => [
                'members' => User::count(),
                'members_limit' => tenant()->planLimit(PlanFeatures::LIMIT_MEMBERS),
            ],
        ]);
    }

    /**
     * Invite a new member: create the user, assign a role, and email them a
     * link to set their password.
     */
    public function store(Request $request): RedirectResponse
    {
        // Enforce the plan's member cap (null == unlimited).
        if (! tenant()->withinLimit(PlanFeatures::LIMIT_MEMBERS, User::count())) {
            throw ValidationException::withMessages([
                'email' => 'Your plan has reached its member limit. Upgrade to invite more people.',
            ]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in([RolesAndPermissions::ADMIN, RolesAndPermissions::MEMBER])],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            // Unguessable placeholder; the invitee sets their real password via
            // the emailed reset link.
            'password' => Str::random(40),
            'email_verified_at' => now(),
        ]);

        $user->assignRole($data['role']);

        Password::sendResetLink(['email' => $user->email]);

        TenantAudit::record(
            'member.invited',
            TenantAudit::MODULE_MEMBERS,
            $user->email,
            ['name' => $user->name, 'role' => $data['role']],
        );

        return back()->with('status', "Invitation sent to {$user->email}.");
    }

    /**
     * Change a member's role.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $this->guardAgainstOwnerChanges($request, $user);

        $data = $request->validate([
            'role' => ['required', Rule::in([RolesAndPermissions::ADMIN, RolesAndPermissions::MEMBER])],
        ]);

        $previousRole = $user->roles->pluck('name')->first();
        $user->syncRoles([$data['role']]);

        TenantAudit::record(
            'member.role_changed',
            TenantAudit::MODULE_MEMBERS,
            $user->email,
            ['role' => $data['role']],
            ['role' => $previousRole],
        );

        return back()->with('status', "{$user->name}'s role updated.");
    }

    /**
     * Remove a member from the workspace.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->guardAgainstOwnerChanges($request, $user);

        $email = (string) $user->email;
        $user->delete();

        TenantAudit::record('member.removed', TenantAudit::MODULE_MEMBERS, $email);

        return back()->with('status', 'Member removed.');
    }

    /**
     * Owners cannot be modified or removed through member management, and users
     * cannot act on their own account here.
     */
    private function guardAgainstOwnerChanges(Request $request, User $user): void
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages([
                'member' => 'You cannot modify your own account here.',
            ]);
        }

        if ($user->hasRole(RolesAndPermissions::OWNER)) {
            throw ValidationException::withMessages([
                'member' => 'The workspace owner cannot be modified.',
            ]);
        }
    }
}
