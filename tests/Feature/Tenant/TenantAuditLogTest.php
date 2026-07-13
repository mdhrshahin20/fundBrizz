<?php

namespace Tests\Feature\Tenant;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantAuditLog;
use App\Models\User;
use App\Support\PlanFeatures;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TenantAuditLogTest extends TestCase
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

    private function tenantWithAudit(bool $allowed): Tenant
    {
        $plan = Plan::create([
            'id' => 'audit-plan-'.($allowed ? 'on' : 'off'),
            'name' => 'Audit Plan',
            'price' => 1000,
            'entitlements' => ['flags' => [PlanFeatures::AUDIT_LOG => $allowed]],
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

    public function test_inviting_a_member_records_an_audit_entry(): void
    {
        $tenant = $this->tenantWithAudit(true);
        $admin = $this->admin($tenant);

        $this->actingAs($admin)
            ->post($this->url('/members'), [
                'name' => 'New Person',
                'email' => 'new@test.com',
                'role' => RolesAndPermissions::MEMBER,
            ])
            ->assertRedirect();

        $tenant->run(function () use ($admin): void {
            $log = TenantAuditLog::where('action', 'member.invited')->first();
            $this->assertNotNull($log);
            $this->assertSame('members', $log->module);
            $this->assertSame('new@test.com', $log->subject);
            $this->assertSame($admin->name, $log->actor_name);
        });
    }

    public function test_changing_a_role_permission_records_before_and_after(): void
    {
        $tenant = $this->tenantWithAudit(true);

        // Advanced roles is a separate flag; grant it too for this action.
        $tenant->plan->update(['entitlements' => ['flags' => [
            PlanFeatures::AUDIT_LOG => true,
            PlanFeatures::ADVANCED_ROLES => true,
        ]]]);

        $admin = $this->admin($tenant);
        $memberRoleId = $tenant->run(
            fn () => Role::where('name', RolesAndPermissions::MEMBER)->value('id'),
        );

        $this->actingAs($admin)
            ->put($this->url("/roles/{$memberRoleId}/permissions"), [
                'permissions' => [RolesAndPermissions::CAMPAIGNS_VIEW],
            ])
            ->assertRedirect();

        $tenant->run(function (): void {
            $log = TenantAuditLog::where('action', 'role.permissions_changed')->first();
            $this->assertNotNull($log);
            $this->assertSame('roles', $log->module);
            $this->assertIsArray($log->changes);
            $this->assertArrayHasKey('new', $log->changes);
        });
    }

    public function test_the_audit_page_lists_entries_with_the_plan(): void
    {
        $tenant = $this->tenantWithAudit(true);
        $admin = $this->admin($tenant);

        $tenant->run(function () use ($admin): void {
            TenantAuditLog::create([
                'user_id' => $admin->id,
                'actor_name' => $admin->name,
                'action' => 'member.invited',
                'module' => 'members',
                'subject' => 'someone@test.com',
            ]);
        });

        $this->actingAs($admin)
            ->get($this->url('/audit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/audit')
                ->where('planAllows', true)
                ->where('logs.total', 1));
    }

    public function test_the_audit_page_is_gated_without_the_plan(): void
    {
        $tenant = $this->tenantWithAudit(false);
        $admin = $this->admin($tenant);

        $tenant->run(function () use ($admin): void {
            TenantAuditLog::create([
                'user_id' => $admin->id,
                'actor_name' => $admin->name,
                'action' => 'member.invited',
                'module' => 'members',
                'subject' => 'someone@test.com',
            ]);
        });

        $this->actingAs($admin)
            ->get($this->url('/audit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/audit')
                ->where('planAllows', false)
                ->where('logs.total', 0)); // hidden behind the gate
    }
}
