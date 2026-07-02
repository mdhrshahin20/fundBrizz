<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Support\PlanFeatures;
use App\Support\RolesAndPermissions;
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
                'features' => ['Up to 3 members', 'Up to 5 campaigns', 'Email support'],
                'entitlements' => [
                    'flags' => [
                        PlanFeatures::API_ACCESS => false,
                        PlanFeatures::CUSTOM_DOMAIN => false,
                        PlanFeatures::ADVANCED_ROLES => false,
                        PlanFeatures::AUDIT_LOG => false,
                        PlanFeatures::PRIORITY_SUPPORT => false,
                    ],
                    'limits' => [
                        PlanFeatures::LIMIT_MEMBERS => 3,
                        PlanFeatures::LIMIT_CAMPAIGNS => 5,
                    ],
                    'permissions' => [
                        RolesAndPermissions::MEMBERS_INVITE,
                        RolesAndPermissions::MEMBERS_UPDATE,
                        RolesAndPermissions::MEMBERS_DELETE,
                        RolesAndPermissions::BILLING_MANAGE,
                    ],
                ],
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
                'features' => ['Up to 25 members', 'Up to 50 campaigns', 'Priority support', 'Advanced roles'],
                'entitlements' => [
                    'flags' => [
                        PlanFeatures::API_ACCESS => true,
                        PlanFeatures::CUSTOM_DOMAIN => false,
                        PlanFeatures::ADVANCED_ROLES => true,
                        PlanFeatures::AUDIT_LOG => false,
                        PlanFeatures::PRIORITY_SUPPORT => true,
                    ],
                    'limits' => [
                        PlanFeatures::LIMIT_MEMBERS => 25,
                        PlanFeatures::LIMIT_CAMPAIGNS => 50,
                    ],
                    'permissions' => [
                        RolesAndPermissions::MEMBERS_INVITE,
                        RolesAndPermissions::MEMBERS_UPDATE,
                        RolesAndPermissions::MEMBERS_DELETE,
                        RolesAndPermissions::BILLING_MANAGE,
                    ],
                ],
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
                'features' => ['Unlimited members', 'Unlimited campaigns', 'Dedicated support', 'SSO & audit logs'],
                'entitlements' => [
                    'flags' => [
                        PlanFeatures::API_ACCESS => true,
                        PlanFeatures::CUSTOM_DOMAIN => true,
                        PlanFeatures::ADVANCED_ROLES => true,
                        PlanFeatures::AUDIT_LOG => true,
                        PlanFeatures::PRIORITY_SUPPORT => true,
                    ],
                    'limits' => [
                        PlanFeatures::LIMIT_MEMBERS => null,
                        PlanFeatures::LIMIT_CAMPAIGNS => null,
                    ],
                    'permissions' => [
                        RolesAndPermissions::MEMBERS_INVITE,
                        RolesAndPermissions::MEMBERS_UPDATE,
                        RolesAndPermissions::MEMBERS_DELETE,
                        RolesAndPermissions::BILLING_MANAGE,
                    ],
                ],
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['id' => $plan['id']], $plan);
        }
    }
}
