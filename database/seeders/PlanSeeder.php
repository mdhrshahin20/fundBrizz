<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * Seeds the subscription plans offered by the platform (central database).
 *
 * The `stripe_price_id` values come from env so you can wire real Stripe prices
 * without editing code: create products/prices in your Stripe dashboard and set
 * STRIPE_PRICE_STARTER / _PRO / _BUSINESS. Plans without a price id still render
 * in the UI but can't be checked out until configured.
 */
class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'id' => 'starter',
                'name' => 'Starter',
                'description' => 'For individuals getting started.',
                'price' => 900,
                'interval' => 'month',
                'stripe_price_id' => config('plans.stripe_prices.starter'),
                'trial_days' => 14,
                'features' => ['Up to 3 members', '1 GB storage', 'Email support'],
                'sort_order' => 1,
            ],
            [
                'id' => 'pro',
                'name' => 'Pro',
                'description' => 'For growing teams.',
                'price' => 2900,
                'interval' => 'month',
                'stripe_price_id' => config('plans.stripe_prices.pro'),
                'trial_days' => 14,
                'features' => ['Up to 25 members', '50 GB storage', 'Priority support', 'Advanced roles'],
                'sort_order' => 2,
            ],
            [
                'id' => 'business',
                'name' => 'Business',
                'description' => 'For scaling organizations.',
                'price' => 9900,
                'interval' => 'month',
                'stripe_price_id' => config('plans.stripe_prices.business'),
                'trial_days' => 14,
                'features' => ['Unlimited members', '500 GB storage', 'Dedicated support', 'SSO & audit logs'],
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['id' => $plan['id']], $plan);
        }
    }
}
