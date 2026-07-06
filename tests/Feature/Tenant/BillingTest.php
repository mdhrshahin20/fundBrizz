<?php

namespace Tests\Feature\Tenant;

use App\Models\Coupon;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Billing\StripeSync;
use App\Support\RolesAndPermissions;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $this->seed(PlanSeeder::class);

        $this->tenant = Tenant::create([
            'name' => 'Billing Co',
            'owner_email' => 'owner@test.com',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'billing']);
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    private function url(string $path): string
    {
        return 'http://billing.'.Tenant::centralDomain().$path;
    }

    private function tenantUser(string $role): User
    {
        return $this->tenant->run(function () use ($role) {
            $user = User::create([
                'name' => $role,
                'email' => strtolower($role).'@test.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole($role);

            return $user;
        });
    }

    public function test_the_billing_page_lists_plans_for_the_owner(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER);

        $this->actingAs($owner)
            ->get($this->url('/billing'))
            ->assertOk();
    }

    public function test_a_member_without_billing_access_is_forbidden(): void
    {
        $member = $this->tenantUser(RolesAndPermissions::MEMBER);

        $this->actingAs($member)
            ->get($this->url('/billing'))
            ->assertForbidden();
    }

    public function test_selecting_a_plan_resolves_it_from_the_central_db_not_the_tenant_db(): void
    {
        // Regression: an `exists:plans` rule would query the tenant DB (no plans
        // table). The plan must be resolved via the central-connection model.
        config(['cashier.secret' => 'sk_test_dummy']);
        $owner = $this->tenantUser(RolesAndPermissions::OWNER);

        $plan = Plan::query()->firstOrFail();

        // Swap runs requestedPlan() against the central `plans` table; with no
        // active subscription it returns a plan-validation error (not a 500).
        $this->actingAs($owner)
            ->from($this->url('/billing'))
            ->post($this->url('/billing/swap'), ['plan' => $plan->id])
            ->assertRedirect($this->url('/billing'))
            ->assertSessionHasErrors('plan');
    }

    public function test_the_active_subscription_sets_the_tenant_plan(): void
    {
        // After checkout, the plan shown comes from mapping the subscription's
        // Stripe price back to our plan.
        $plan = Plan::query()->firstOrFail();
        $plan->forceFill(['stripe_price_id' => 'price_synced'])->save();

        Subscription::create([
            'tenant_id' => $this->tenant->id,
            'type' => 'default',
            'stripe_id' => 'sub_synced',
            'stripe_status' => 'active',
            'stripe_price' => 'price_synced',
        ]);

        app(StripeSync::class)->refreshPlanId($this->tenant);

        $this->assertSame($plan->id, $this->tenant->fresh()->plan_id);
    }

    public function test_resuming_with_no_subscription_returns_a_validation_error(): void
    {
        config(['cashier.secret' => 'sk_test_dummy']);
        $owner = $this->tenantUser(RolesAndPermissions::OWNER);

        $this->actingAs($owner)
            ->from($this->url('/billing'))
            ->post($this->url('/billing/resume'))
            ->assertRedirect($this->url('/billing'))
            ->assertSessionHasErrors('plan');
    }

    public function test_previewing_a_coupon_returns_the_discount(): void
    {
        $plan = Plan::query()->orderBy('sort_order')->firstOrFail(); // Starter, $9/mo
        Coupon::create(['code' => 'HALF', 'type' => Coupon::TYPE_PERCENTAGE, 'value' => 50]);

        $owner = $this->tenantUser(RolesAndPermissions::OWNER);

        $this->actingAs($owner)
            ->postJson($this->url('/billing/coupon'), ['plan' => $plan->id, 'coupon' => 'HALF'])
            ->assertOk()
            ->assertJsonPath('discount', (int) round(($plan->monthly_price ?? $plan->price) / 2));
    }

    public function test_the_app_is_accessible_during_the_trial(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER);

        $this->actingAs($owner)
            ->get($this->url('/dashboard'))
            ->assertOk();
    }

    public function test_the_app_is_gated_once_the_trial_ends(): void
    {
        $this->tenant->update(['trial_ends_at' => now()->subDay()]);
        $owner = $this->tenantUser(RolesAndPermissions::OWNER);

        $this->actingAs($owner)
            ->get($this->url('/dashboard'))
            ->assertRedirect($this->url('/billing'));
    }
}
