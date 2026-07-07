<?php

namespace Tests\Feature\Admin;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The platform "customer" (workspace) management surface: profile detail plus the
 * operator actions — edit profile, transfer ownership, change plan, cancel.
 */
class CustomerManagementTest extends TestCase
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

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->is_super_admin = true;
        $user->save();

        return $user;
    }

    private function workspace(): Tenant
    {
        $tenant = Tenant::create([
            'name' => 'Acme Inc',
            'owner_name' => 'Alice',
            'owner_email' => 'alice@acme.test',
            'trial_ends_at' => now()->addDays(10),
        ]);
        $tenant->domains()->create(['domain' => 'acme']);

        $tenant->run(function (): void {
            $alice = User::create(['name' => 'Alice', 'email' => 'alice@acme.test', 'password' => Hash::make('password'), 'email_verified_at' => now()]);
            $alice->assignRole(RolesAndPermissions::OWNER);

            $bob = User::create(['name' => 'Bob', 'email' => 'bob@acme.test', 'password' => Hash::make('password'), 'email_verified_at' => now()]);
            $bob->assignRole(RolesAndPermissions::MEMBER);
        });

        return $tenant;
    }

    public function test_the_customer_detail_shows_the_full_profile(): void
    {
        $tenant = $this->workspace();

        $this->actingAs($this->superAdmin())
            ->get("/admin/tenants/{$tenant->getTenantKey()}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/tenant-detail')
                ->has('members', 2)
                ->has('invoices')
                ->has('activity')
                ->has('plans')
                ->has('usage.donors')
                ->has('onboarding.checklist.items', 7)
                ->has('onboarding.discovery')
                ->has('onboarding.branding')
                ->has('onboarding.domain'));
    }

    public function test_the_detail_surfaces_the_tenants_onboarding_answers(): void
    {
        $tenant = $this->workspace();
        $tenant->forceFill([
            'onboarded_at' => now()->toIso8601String(),
            'org_type' => 'charity',
            'team_size' => '2_5',
            'expected_raise' => '10k_100k',
            'referral_source' => 'google',
            'primary_color' => '#123456',
            'custom_domain' => 'give.acme.test',
        ])->save();

        $this->actingAs($this->superAdmin())
            ->get("/admin/tenants/{$tenant->getTenantKey()}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('onboarding.completed', true)
                ->where('onboarding.branding.primary_color', '#123456')
                ->where('onboarding.domain.custom_domain', 'give.acme.test')
                ->where('onboarding.domain.status', 'pending')
                ->where('onboarding.discovery.0.value', 'Charity')
                ->where('onboarding.discovery.1.value', '2–5'));
    }

    public function test_an_operator_can_update_the_customer_profile(): void
    {
        $tenant = $this->workspace();

        $this->actingAs($this->superAdmin())
            ->put("/admin/tenants/{$tenant->getTenantKey()}/profile", [
                'name' => 'Acme Incorporated',
                'owner_name' => 'Alice',
                'owner_email' => 'alice@acme.test',
                'phone' => '+1 555 0100',
                'country' => 'us',
                'language' => 'en',
            ])
            ->assertRedirect();

        $fresh = $tenant->fresh();
        $this->assertSame('Acme Incorporated', $fresh->name);
        $this->assertSame('+1 555 0100', $fresh->phone);
        $this->assertSame('US', $fresh->country); // upper-cased
    }

    public function test_an_operator_can_change_a_customers_plan(): void
    {
        $tenant = $this->workspace();
        Plan::create(['id' => 'pro', 'name' => 'Pro', 'price' => 2900]);

        $this->actingAs($this->superAdmin())
            ->post("/admin/tenants/{$tenant->getTenantKey()}/change-plan", ['plan_id' => 'pro'])
            ->assertRedirect();

        $this->assertSame('pro', $tenant->fresh()->plan_id);

        // Clearing the plan is allowed.
        $this->actingAs($this->superAdmin())
            ->post("/admin/tenants/{$tenant->getTenantKey()}/change-plan", ['plan_id' => ''])
            ->assertRedirect();

        $this->assertNull($tenant->fresh()->plan_id);
    }

    public function test_an_operator_can_transfer_ownership_to_a_member(): void
    {
        $tenant = $this->workspace();

        $this->actingAs($this->superAdmin())
            ->post("/admin/tenants/{$tenant->getTenantKey()}/transfer-ownership", ['email' => 'bob@acme.test'])
            ->assertRedirect();

        $this->assertSame('bob@acme.test', $tenant->fresh()->owner_email);

        $tenant->run(function (): void {
            $bob = User::query()->where('email', 'bob@acme.test')->first();
            $alice = User::query()->where('email', 'alice@acme.test')->first();

            $this->assertTrue($bob->hasRole(RolesAndPermissions::OWNER));
            $this->assertTrue($alice->hasRole(RolesAndPermissions::ADMIN)); // demoted
        });
    }

    public function test_transferring_to_a_non_member_is_rejected(): void
    {
        $tenant = $this->workspace();

        $this->actingAs($this->superAdmin())
            ->from("/admin/tenants/{$tenant->getTenantKey()}")
            ->post("/admin/tenants/{$tenant->getTenantKey()}/transfer-ownership", ['email' => 'stranger@nope.test'])
            ->assertSessionHasErrors('email');
    }

    public function test_cancelling_with_no_subscription_is_a_graceful_noop(): void
    {
        $tenant = $this->workspace();

        $this->actingAs($this->superAdmin())
            ->post("/admin/tenants/{$tenant->getTenantKey()}/cancel-subscription")
            ->assertRedirect()
            ->assertSessionHasNoErrors();
    }
}
