<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformRole;
use App\Models\User;
use App\Support\Audit;
use App\Support\PlatformRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dynamic platform roles & permissions. Super-admins create roles, toggle each
 * role's permission groups, delete custom roles, and assign roles to operators.
 * Enforcement flows through {@see PlatformRoles} + the `platform.can` middleware.
 */
class RoleController extends Controller
{
    public function index(): Response
    {
        $roles = PlatformRole::query()->orderByDesc('is_system')->orderBy('label')->get();

        $staff = User::query()
            ->where(fn ($q) => $q->where('is_super_admin', true)->orWhereNotNull('platform_role'))
            ->orderByDesc('is_super_admin')
            ->get()
            ->map(fn (User $u): array => [
                'id' => $u->getKey(),
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->platformRole(),
                'is_super_admin' => $u->isSuperAdmin(),
            ])
            ->all();

        return Inertia::render('admin/roles', [
            'roles' => $roles->map(fn (PlatformRole $r): array => [
                'id' => $r->id,
                'name' => $r->name,
                'label' => $r->label,
                'permissions' => $r->permissions,
                'is_system' => $r->is_system,
                'locked' => $r->isLocked(),
            ])->all(),
            'groups' => PlatformRoles::GROUPS,
            'staff' => $staff,
            'roleOptions' => $roles->pluck('name'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'permissions' => ['array'],
            'permissions.*' => [Rule::in(PlatformRoles::GROUPS)],
        ]);

        $name = str($data['label'])->slug('_')->toString();

        if ($name === '' || PlatformRole::query()->where('name', $name)->exists()) {
            return back()->withErrors(['label' => 'A role with a similar name already exists.']);
        }

        PlatformRole::query()->create([
            'name' => $name,
            'label' => $data['label'],
            'permissions' => array_values($data['permissions'] ?? []),
            'is_system' => false,
        ]);

        PlatformRoles::flushCache();
        Audit::record('role.created', 'roles', $name);

        return back()->with('status', "Role \"{$data['label']}\" created.");
    }

    public function update(Request $request, PlatformRole $platformRole): RedirectResponse
    {
        abort_if($platformRole->isLocked(), 403);

        $data = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => [Rule::in(PlatformRoles::GROUPS)],
        ]);

        $platformRole->update(['permissions' => array_values($data['permissions'] ?? [])]);

        PlatformRoles::flushCache();
        Audit::record('role.permissions_updated', 'roles', $platformRole->name, ['permissions' => $platformRole->permissions]);

        return back()->with('status', "Permissions updated for {$platformRole->label}.");
    }

    public function destroy(PlatformRole $platformRole): RedirectResponse
    {
        abort_if($platformRole->is_system, 403);

        // Operators on this role lose their staff access.
        User::query()->where('platform_role', $platformRole->name)->update(['platform_role' => null]);

        $name = $platformRole->name;
        $platformRole->delete();

        PlatformRoles::flushCache();
        Audit::record('role.deleted', 'roles', $name);

        return back()->with('status', 'Role deleted.');
    }

    /**
     * Assign a role to a central operator.
     */
    public function assign(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'string', Rule::exists('platform_roles', 'name')],
        ]);

        $user->forceFill(['platform_role' => $data['role']])->save();

        Audit::record('role.assigned', 'roles', $user->email, ['role' => $data['role']]);

        return back()->with('status', "Role updated for {$user->name}.");
    }
}
