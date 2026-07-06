<?php

namespace Tests\Feature;

use App\Models\Plan;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The public marketing pricing is driven by the real Plan records, so it always
 * matches what a tenant sees at checkout (and monthly/yearly differ).
 */
class MarketingPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_pricing_page_lists_the_active_plans_with_period_prices(): void
    {
        $this->seed(PlanSeeder::class);

        $this->get('/pricing')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('marketing/pricing')
                ->has('plans', 3)
                ->has('plans.0', fn (Assert $plan) => $plan
                    ->where('id', 'starter')
                    ->has('monthly_price')
                    ->has('yearly_price')
                    ->etc()));
    }

    public function test_monthly_and_yearly_prices_differ(): void
    {
        $this->seed(PlanSeeder::class);
        $pro = Plan::find('pro');

        $this->assertNotSame($pro->monthly_price, $pro->yearly_price);
        $this->assertSame(2900, $pro->monthly_price);
        $this->assertSame(29000, $pro->yearly_price);
    }

    public function test_the_home_page_receives_plans(): void
    {
        $this->seed(PlanSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('marketing/home')
                ->has('plans', 3));
    }

    public function test_inactive_plans_are_excluded(): void
    {
        $this->seed(PlanSeeder::class);
        Plan::find('starter')->update(['is_active' => false]);

        $this->get('/pricing')
            ->assertInertia(fn (Assert $page) => $page->has('plans', 2));
    }
}
