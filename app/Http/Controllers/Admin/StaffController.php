<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStaffRequest;
use App\Http\Requests\Admin\UpdateStaffRequest;
use App\Models\PlatformRole;
use App\Models\User;
use App\Support\Audit;
use App\Support\PlatformRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform staff management — who operates the /admin panel. Super-admins invite
 * new operators, change their access level (any dynamic role), and revoke
 * access. The two locked roles (owner/super_admin) grant full access via the
 * `is_super_admin` flag; every other role is scoped by its permission groups.
 */
class StaffController extends Controller
{
    public function index(): Response
    {
        $currentId = request()->user()?->getKey();

        $staff = User::query()
            ->where(fn ($q) => $q->where('is_super_admin', true)->orWhereNotNull('platform_role'))
            ->orderByDesc('is_super_admin')
            ->orderBy('name')
            ->get()
            ->map(fn (User $u): array => [
                'id' => $u->getKey(),
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->platformRole(),
                'is_super_admin' => $u->isSuperAdmin(),
                'is_self' => $u->getKey() === $currentId,
                'joined_at' => $u->created_at?->toDateString(),
            ])
            ->all();

        $roles = PlatformRole::query()
            ->orderByDesc('is_system')
            ->orderBy('label')
            ->get()
            ->map(fn (PlatformRole $r): array => [
                'name' => $r->name,
                'label' => $r->label,
                'full_access' => $r->isLocked(),
                'groups' => $r->isLocked() ? PlatformRoles::GROUPS : $r->permissions,
            ])
            ->all();

        return Inertia::render('admin/staff', [
            'staff' => $staff,
            'roles' => $roles,
        ]);
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // A one-time temporary password the operator changes after first login.
        $password = Str::password(16);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ]);

        $this->applyRole($user, $data['role']);

        Audit::record('staff.invited', 'staff', $user->email, ['role' => $data['role']]);

        return back()
            ->with('status', "{$user->name} was added as platform staff.")
            ->with('new_staff_password', $password);
    }

    public function update(UpdateStaffRequest $request, User $user): RedirectResponse
    {
        abort_if($user->getKey() === $request->user()?->getKey(), 403, 'You cannot change your own access.');

        $role = $request->validated()['role'];
        $this->applyRole($user, $role);

        Audit::record('staff.role_changed', 'staff', $user->email, ['role' => $role]);

        return back()->with('status', "Access updated for {$user->name}.");
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if($user->getKey() === request()->user()?->getKey(), 403, 'You cannot revoke your own access.');

        $user->forceFill(['platform_role' => null, 'is_super_admin' => false])->save();

        Audit::record('staff.revoked', 'staff', $user->email);

        return back()->with('status', "{$user->name}'s platform access was revoked.");
    }

    /**
     * Apply a platform role to an operator. Locked roles (owner/super_admin) are
     * granted the full-access flag; scoped roles clear it and set the column.
     */
    private function applyRole(User $user, string $role): void
    {
        $isFullAccess = in_array($role, PlatformRole::LOCKED, true);

        $user->forceFill([
            'platform_role' => $role,
            'is_super_admin' => $isFullAccess,
        ])->save();
    }
}
