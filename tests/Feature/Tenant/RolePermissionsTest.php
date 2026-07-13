<?php

namespace Tests\Feature\Tenant;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlanFeatures;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (tenancy()->initialized) {
            tenancy()->end();
        }
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    private function tenantWithRolesFeature(bool $allowed): Tenant
    {
        $plan = Plan::create([
            'id' => 'roles-plan-'.($allowed ? 'on' : 'off'),
            'name' => 'Roles Plan',
            'price' => 1000,
            'entitlements' => ['flags' => [PlanFeatures::ADVANCED_ROLES => $allowed]],
        ]);

        $tenant = Tenant::create([
            'name' => 'Test Co',
            'plan_id' => $plan->id,
            'trial_ends_at' => now()->addDays(14),
        ]);
        $tenant->domains()->create(['domain' => 'test']);

        return $tenant;
    }

    private function admin(Tenant $tenant): User
    {
        return $tenant->run(function () {
            $user = User::create([
                'name' => 'Admin',
                'email' => 'admin@test.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::ADMIN);

            return $user;
        });
    }

    private function url(string $path): string
    {
        return 'http://test.'.Tenant::centralDomain().$path;
    }

    public function test_the_matrix_renders_every_role_with_its_permissions(): void
    {
        $tenant = $this->tenantWithRolesFeature(true);
        $admin = $this->admin($tenant);

        $this->actingAs($admin)
            ->get($this->url('/roles'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/roles')
                ->where('planAllows', true)
                ->where('canManage', true)
                ->has('groups')
                ->has('roles', 3)); // Owner, Admin, Member
    }

    public function test_an_admin_can_edit_a_roles_permissions_with_the_plan(): void
    {
        $tenant = $this->tenantWithRolesFeature(true);
        $admin = $this->admin($tenant);

        $memberRoleId = $tenant->run(
            fn () => Role::where('name', RolesAndPermissions::MEMBER)->value('id'),
        );

        $this->actingAs($admin)
            ->put($this->url("/roles/{$memberRoleId}/permissions"), [
                'permissions' => [
                    RolesAndPermissions::CAMPAIGNS_VIEW,
                    RolesAndPermissions::CAMPAIGNS_CREATE,
                ],
            ])
            ->assertRedirect();

        $tenant->run(function (): void {
            $role = Role::where('name', RolesAndPermissions::MEMBER)->first();
            $this->assertTrue($role->hasPermissionTo(RolesAndPermissions::CAMPAIGNS_CREATE));
            $this->assertFalse($role->hasPermissionTo(RolesAndPermissions::DONORS_VIEW));
        });
    }

    public function test_editing_is_forbidden_without_the_plan_feature(): void
    {
        $tenant = $this->tenantWithRolesFeature(false);
        $admin = $this->admin($tenant);

        $memberRoleId = $tenant->run(
            fn () => Role::where('name', RolesAndPermissions::MEMBER)->value('id'),
        );

        $this->actingAs($admin)
            ->put($this->url("/roles/{$memberRoleId}/permissions"), [
                'permissions' => [RolesAndPermissions::CAMPAIGNS_CREATE],
            ])
            ->assertForbidden();
    }

    public function test_the_owner_role_cannot_be_edited(): void
    {
        $tenant = $this->tenantWithRolesFeature(true);
        $admin = $this->admin($tenant);

        $ownerRoleId = $tenant->run(
            fn () => Role::where('name', RolesAndPermissions::OWNER)->value('id'),
        );

        $this->actingAs($admin)
            ->from($this->url('/roles'))
            ->put($this->url("/roles/{$ownerRoleId}/permissions"), [
                'permissions' => [RolesAndPermissions::CAMPAIGNS_VIEW],
            ])
            ->assertSessionHasErrors('role');

        $tenant->run(function (): void {
            $owner = Role::where('name', RolesAndPermissions::OWNER)->first();
            $this->assertTrue($owner->hasPermissionTo(RolesAndPermissions::SETTINGS_MANAGE));
        });
    }

    public function test_an_admin_can_create_and_delete_a_custom_role(): void
    {
        $tenant = $this->tenantWithRolesFeature(true);
        $admin = $this->admin($tenant);

        $this->actingAs($admin)
            ->post($this->url('/roles'), [
                'name' => 'Campaign Manager',
                'permissions' => [
                    RolesAndPermissions::CAMPAIGNS_VIEW,
                    RolesAndPermissions::CAMPAIGNS_UPDATE,
                ],
            ])
            ->assertRedirect();

        $roleId = $tenant->run(function (): int {
            $role = Role::where('name', 'Campaign Manager')->first();
            $this->assertNotNull($role);
            $this->assertTrue($role->hasPermissionTo(RolesAndPermissions::CAMPAIGNS_UPDATE));

            return $role->id;
        });

        $this->actingAs($admin)
            ->delete($this->url("/roles/{$roleId}"))
            ->assertRedirect();

        $tenant->run(function (): void {
            $this->assertNull(Role::where('name', 'Campaign Manager')->first());
        });
    }

    public function test_a_core_role_cannot_be_deleted(): void
    {
        $tenant = $this->tenantWithRolesFeature(true);
        $admin = $this->admin($tenant);

        $adminRoleId = $tenant->run(
            fn () => Role::where('name', RolesAndPermissions::ADMIN)->value('id'),
        );

        $this->actingAs($admin)
            ->from($this->url('/roles'))
            ->delete($this->url("/roles/{$adminRoleId}"))
            ->assertSessionHasErrors('role');

        $tenant->run(fn () => $this->assertNotNull(
            Role::where('name', RolesAndPermissions::ADMIN)->first(),
        ));
    }
}
