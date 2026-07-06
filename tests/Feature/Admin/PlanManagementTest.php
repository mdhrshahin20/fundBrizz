<?php

namespace Tests\Feature\Admin;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlanFeatures;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanManagementTest extends TestCase
{
    use RefreshDatabase;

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

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Growth',
            'description' => 'For scaling teams.',
            'price' => 49.00,
            'currency' => 'usd',
            'interval' => 'month',
            'stripe_price_id' => 'price_growth',
            'trial_days' => 14,
            'features' => ['Everything in Pro', 'Extra storage'],
            'is_active' => true,
            'sort_order' => 5,
            'flags' => [PlanFeatures::API_ACCESS => true, PlanFeatures::AUDIT_LOG => false],
            'limits' => [PlanFeatures::LIMIT_MEMBERS => 50, PlanFeatures::LIMIT_CAMPAIGNS => ''],
            'permissions' => [RolesAndPermissions::MEMBERS_INVITE, RolesAndPermissions::BILLING_MANAGE],
        ], $overrides);
    }

    public function test_a_regular_user_cannot_manage_plans(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/plans')
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post('/admin/plans', $this->validPayload())
            ->assertForbidden();
    }

    public function test_a_super_admin_can_view_the_plans_index(): void
    {
        Plan::create(['id' => 'starter', 'name' => 'Starter', 'price' => 900]);

        $this->actingAs($this->superAdmin())
            ->get('/admin/plans')
            ->assertOk();
    }

    public function test_a_super_admin_can_create_a_plan_with_entitlements(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/admin/plans', $this->validPayload())
            ->assertRedirect('/admin/plans');

        $plan = Plan::whereKey('growth')->first();

        $this->assertNotNull($plan);
        $this->assertSame(4900, $plan->price); // dollars -> cents
        $this->assertTrue($plan->allowsFeature(PlanFeatures::API_ACCESS));
        $this->assertFalse($plan->allowsFeature(PlanFeatures::AUDIT_LOG));
        $this->assertSame(50, $plan->limit(PlanFeatures::LIMIT_MEMBERS));
        $this->assertNull($plan->limit(PlanFeatures::LIMIT_CAMPAIGNS)); // blank == unlimited
        $this->assertEqualsCanonicalizing(
            [RolesAndPermissions::MEMBERS_INVITE, RolesAndPermissions::BILLING_MANAGE],
            $plan->gatedPermissions(),
        );
        $this->assertSame(['Everything in Pro', 'Extra storage'], $plan->features);
    }

    public function test_slugs_are_unique(): void
    {
        Plan::create(['id' => 'growth', 'name' => 'Growth', 'price' => 100]);

        $this->actingAs($this->superAdmin())
            ->post('/admin/plans', $this->validPayload())
            ->assertRedirect('/admin/plans');

        $this->assertTrue(Plan::whereKey('growth-2')->exists());
    }

    public function test_a_super_admin_can_update_a_plan(): void
    {
        Plan::create(['id' => 'pro', 'name' => 'Pro', 'price' => 2900]);

        $this->actingAs($this->superAdmin())
            ->put('/admin/plans/pro', $this->validPayload(['name' => 'Pro Plus', 'price' => 39]))
            ->assertRedirect('/admin/plans');

        $plan = Plan::whereKey('pro')->first();
        $this->assertSame('Pro Plus', $plan->name);
        $this->assertSame(3900, $plan->price);
    }

    public function test_a_plan_with_workspaces_cannot_be_deleted(): void
    {
        $plan = Plan::create(['id' => 'pro', 'name' => 'Pro', 'price' => 2900]);
        Tenant::create(['name' => 'Acme', 'plan_id' => $plan->id]);

        $this->actingAs($this->superAdmin())
            ->delete('/admin/plans/pro')
            ->assertRedirect();

        $this->assertTrue(Plan::whereKey('pro')->exists());
    }

    public function test_an_unused_plan_can_be_deleted(): void
    {
        Plan::create(['id' => 'pro', 'name' => 'Pro', 'price' => 2900]);

        $this->actingAs($this->superAdmin())
            ->delete('/admin/plans/pro')
            ->assertRedirect('/admin/plans');

        $this->assertFalse(Plan::whereKey('pro')->exists());
    }

    public function test_a_plan_can_be_created_with_per_period_pricing_and_badges(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/admin/plans', $this->validPayload([
                'name' => 'Scale',
                'price' => null,
                'interval' => null,
                'monthly_price' => 49,
                'yearly_price' => 490,
                'lifetime_price' => 1499,
                'is_popular' => true,
                'is_recommended' => true,
            ]))
            ->assertRedirect('/admin/plans');

        $plan = Plan::whereKey('scale')->first();

        $this->assertNotNull($plan);
        $this->assertSame(4900, $plan->monthly_price);
        $this->assertSame(49000, $plan->yearly_price);
        $this->assertSame(149900, $plan->lifetime_price);
        // Primary price/interval are derived from the monthly price.
        $this->assertSame(4900, $plan->price);
        $this->assertSame('month', $plan->interval);
        $this->assertTrue($plan->is_popular);
        $this->assertTrue($plan->is_recommended);
        $this->assertEqualsCanonicalizing(['month', 'year', 'lifetime'], $plan->offeredPeriods());
    }

    public function test_a_plan_requires_at_least_one_price(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/admin/plans', $this->validPayload([
                'price' => null,
                'interval' => null,
                'monthly_price' => null,
                'yearly_price' => null,
                'lifetime_price' => null,
            ]))
            ->assertSessionHasErrors('monthly_price');
    }

    public function test_a_super_admin_can_duplicate_a_plan(): void
    {
        Plan::create(['id' => 'pro', 'name' => 'Pro', 'price' => 2900, 'monthly_price' => 2900, 'is_active' => true]);

        $this->actingAs($this->superAdmin())
            ->post('/admin/plans/pro/duplicate')
            ->assertRedirect('/admin/plans/pro-copy/edit');

        $copy = Plan::whereKey('pro-copy')->first();
        $this->assertNotNull($copy);
        $this->assertSame('Pro (Copy)', $copy->name);
        $this->assertFalse($copy->is_active);
        $this->assertSame(2900, $copy->monthly_price);
    }

    public function test_a_super_admin_can_toggle_a_plan(): void
    {
        Plan::create(['id' => 'pro', 'name' => 'Pro', 'price' => 2900, 'is_active' => true]);

        $this->actingAs($this->superAdmin())
            ->post('/admin/plans/pro/toggle')
            ->assertRedirect();

        $this->assertFalse(Plan::whereKey('pro')->first()->is_active);
    }

    public function test_a_super_admin_can_view_the_billing_overview(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/admin/billing')
            ->assertOk();
    }
}
