<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Support\PlanFeatures;
use App\Support\RolesAndPermissions;
use App\Support\TenantAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

/**
 * The roles & permissions matrix: view every role's grants, customise the
 * permissions of non-Owner roles, and add or remove custom roles. Editing is
 * plan-gated ({@see PlanFeatures::ADVANCED_ROLES}); the Owner role is always
 * locked to the full permission set.
 */
class RoleController extends Controller
{
    public function index(Request $request): Response
    {
        $planAllows = tenant()->planAllows(PlanFeatures::ADVANCED_ROLES);
        $canManage = $request->user()->can(RolesAndPermissions::MEMBERS_UPDATE);

        $roles = Role::with('permissions')->orderBy('id')->get()->map(function (Role $role) use ($planAllows, $canManage): array {
            $isOwner = $role->name === RolesAndPermissions::OWNER;
            $isCore = in_array($role->name, RolesAndPermissions::coreRoles(), true);

            return [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name')->all(),
                'members_count' => $role->users()->count(),
                'is_core' => $isCore,
                'is_owner' => $isOwner,
                // Owner is immutable; other roles need the plan + permission.
                'editable' => ! $isOwner && $planAllows && $canManage,
                'deletable' => ! $isCore && $planAllows && $canManage,
            ];
        })->all();

        return Inertia::render('tenant/roles', [
            'roles' => $roles,
            'groups' => RolesAndPermissions::permissionGroups(),
            'planAllows' => $planAllows,
            'canManage' => $canManage,
        ]);
    }

    /**
     * Create a custom role with a chosen permission set.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManagement();

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:50',
                Rule::notIn(RolesAndPermissions::coreRoles()),
                Rule::unique('roles', 'name'),
            ],
            'permissions' => ['array'],
            'permissions.*' => [Rule::in(RolesAndPermissions::permissions())],
        ]);

        $role = Role::findOrCreate($data['name'], 'web');
        $role->syncPermissions($data['permissions'] ?? []);

        TenantAudit::record(
            'role.created',
            TenantAudit::MODULE_ROLES,
            $data['name'],
            ['permissions' => $data['permissions'] ?? []],
        );

        return back()->with('status', "Role “{$data['name']}” created.");
    }

    /**
     * Replace the permission set of a non-Owner role.
     */
    public function updatePermissions(Request $request, Role $role): RedirectResponse
    {
        $this->authorizeManagement();

        if ($role->name === RolesAndPermissions::OWNER) {
            throw ValidationException::withMessages([
                'role' => 'The Owner role always has every permission.',
            ]);
        }

        $data = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => [Rule::in(RolesAndPermissions::permissions())],
        ]);

        $previous = $role->permissions->pluck('name')->all();
        $role->syncPermissions($data['permissions'] ?? []);

        TenantAudit::record(
            'role.permissions_changed',
            TenantAudit::MODULE_ROLES,
            $role->name,
            ['permissions' => $data['permissions'] ?? []],
            ['permissions' => $previous],
        );

        return back()->with('status', "Permissions updated for {$role->name}.");
    }

    /**
     * Delete a custom role (never a core role, never one with members).
     */
    public function destroy(Role $role): RedirectResponse
    {
        $this->authorizeManagement();

        if (in_array($role->name, RolesAndPermissions::coreRoles(), true)) {
            throw ValidationException::withMessages([
                'role' => 'Built-in roles cannot be deleted.',
            ]);
        }

        if ($role->users()->count() > 0) {
            throw ValidationException::withMessages([
                'role' => 'Reassign this role’s members before deleting it.',
            ]);
        }

        $name = $role->name;
        $role->delete();

        TenantAudit::record('role.deleted', TenantAudit::MODULE_ROLES, $name);

        return back()->with('status', 'Role deleted.');
    }

    /**
     * Both the plan entitlement and the member-management permission are required
     * to change any role.
     */
    private function authorizeManagement(): void
    {
        abort_unless(tenant()->planAllows(PlanFeatures::ADVANCED_ROLES), 403);
        abort_unless(request()->user()?->can(RolesAndPermissions::MEMBERS_UPDATE) ?? false, 403);
    }
}
