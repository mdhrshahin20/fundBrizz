<?php

namespace Tests\Feature\Tenant;

use App\Models\Donor;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlanFeatures;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Exercises the plan entitlements engine: feature flags, usage limits, and the
 * gating of tenant permissions by the tenant's plan.
 */
class PlanEntitlementsTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $entitlements
     */
    private function tenantOnPlan(array $entitlements): Tenant
    {
        $plan = Plan::create([
            'id' => 'test-plan',
            'name' => 'Test Plan',
            'price' => 1000,
            'entitlements' => $entitlements,
        ]);

        $tenant = Tenant::create([
            'name' => 'Test Co',
            'plan_id' => $plan->id,
            'trial_ends_at' => now()->addDays(14),
        ]);
        $tenant->domains()->create(['domain' => 'test']);

        return $tenant;
    }

    private function url(string $path): string
    {
        return 'http://test.'.Tenant::centralDomain().$path;
    }

    private function tenantAdmin(Tenant $tenant, string $email = 'admin@test.com'): User
    {
        return $tenant->run(function () use ($email) {
            $user = User::create([
                'name' => 'Admin',
                'email' => $email,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::ADMIN);

            return $user;
        });
    }

    public function test_plan_flag_and_limit_helpers_resolve_from_the_plan(): void
    {
        $tenant = $this->tenantOnPlan([
            'flags' => [PlanFeatures::API_ACCESS => true, PlanFeatures::AUDIT_LOG => false],
            'limits' => [PlanFeatures::LIMIT_MEMBERS => 3, PlanFeatures::LIMIT_CAMPAIGNS => null],
            'permissions' => [RolesAndPermissions::MEMBERS_INVITE],
        ]);

        $this->assertTrue($tenant->planAllows(PlanFeatures::API_ACCESS));
        $this->assertFalse($tenant->planAllows(PlanFeatures::AUDIT_LOG));
        $this->assertSame(3, $tenant->planLimit(PlanFeatures::LIMIT_MEMBERS));
        $this->assertNull($tenant->planLimit(PlanFeatures::LIMIT_CAMPAIGNS));
        $this->assertTrue($tenant->withinLimit(PlanFeatures::LIMIT_MEMBERS, 2));
        $this->assertFalse($tenant->withinLimit(PlanFeatures::LIMIT_MEMBERS, 3));
    }

    public function test_member_invite_is_blocked_when_the_plan_limit_is_reached(): void
    {
        // Limit of 1 member; the plan still grants the invite permission.
        $tenant = $this->tenantOnPlan([
            'flags' => [],
            'limits' => [PlanFeatures::LIMIT_MEMBERS => 1],
            'permissions' => [
                RolesAndPermissions::MEMBERS_INVITE,
                RolesAndPermissions::MEMBERS_UPDATE,
                RolesAndPermissions::MEMBERS_DELETE,
                RolesAndPermissions::BILLING_MANAGE,
            ],
        ]);

        $admin = $this->tenantAdmin($tenant); // tenant now has 1 user == limit

        $this->actingAs($admin)
            ->from($this->url('/members'))
            ->post($this->url('/members'), [
                'name' => 'Second Person',
                'email' => 'second@test.com',
                'role' => RolesAndPermissions::MEMBER,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $tenant->run(function () {
            $this->assertNull(User::where('email', 'second@test.com')->first());
        });
    }

    public function test_adding_a_donor_is_blocked_when_the_plan_donor_limit_is_reached(): void
    {
        $tenant = $this->tenantOnPlan([
            'flags' => [],
            'limits' => [PlanFeatures::LIMIT_DONORS => 1],
            'permissions' => [],
        ]);

        $admin = $this->tenantAdmin($tenant);

        // Seed one donor so the tenant is already at its limit of 1.
        $tenant->run(fn () => Donor::create(['name' => 'First Donor']));

        $this->actingAs($admin)
            ->from($this->url('/donors'))
            ->post($this->url('/donors'), ['name' => 'Second Donor'])
            ->assertRedirect()
            ->assertSessionHasErrors('name');

        $tenant->run(function () {
            $this->assertSame(1, Donor::count());
        });
    }

    public function test_a_permission_excluded_by_the_plan_is_denied_even_for_an_admin(): void
    {
        // Plan intentionally omits the invite permission.
        $tenant = $this->tenantOnPlan([
            'flags' => [],
            'limits' => [PlanFeatures::LIMIT_MEMBERS => 100],
            'permissions' => [RolesAndPermissions::MEMBERS_UPDATE],
        ]);

        $admin = $this->tenantAdmin($tenant);

        $this->actingAs($admin)
            ->post($this->url('/members'), [
                'name' => 'Nope',
                'email' => 'nope@test.com',
                'role' => RolesAndPermissions::MEMBER,
            ])
            ->assertForbidden();
    }

    public function test_a_permission_granted_by_the_plan_is_allowed(): void
    {
        $tenant = $this->tenantOnPlan([
            'flags' => [],
            'limits' => [PlanFeatures::LIMIT_MEMBERS => 100],
            'permissions' => [
                RolesAndPermissions::MEMBERS_INVITE,
                RolesAndPermissions::MEMBERS_UPDATE,
                RolesAndPermissions::MEMBERS_DELETE,
                RolesAndPermissions::BILLING_MANAGE,
            ],
        ]);

        $admin = $this->tenantAdmin($tenant);

        $this->actingAs($admin)
            ->post($this->url('/members'), [
                'name' => 'New Person',
                'email' => 'new@test.com',
                'role' => RolesAndPermissions::MEMBER,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
    }
}
