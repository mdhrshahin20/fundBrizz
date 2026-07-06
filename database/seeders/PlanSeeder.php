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
        $permissions = [
            RolesAndPermissions::MEMBERS_INVITE,
            RolesAndPermissions::MEMBERS_UPDATE,
            RolesAndPermissions::MEMBERS_DELETE,
            RolesAndPermissions::BILLING_MANAGE,
        ];

        $plans = [
            [
                'id' => 'starter',
                'name' => 'Starter',
                'description' => 'For individuals getting started.',
                'price' => 900,
                'interval' => 'month',
                'monthly_price' => 900,
                'yearly_price' => 9000,
                'stripe_price_id' => config('plans.stripe_prices.starter'),
                'trial_days' => 14,
                'features' => ['Up to 3 members', 'Up to 5 campaigns', 'Email support'],
                'entitlements' => [
                    'flags' => [
                        PlanFeatures::DATA_EXPORT => true,
                    ],
                    'limits' => [
                        PlanFeatures::LIMIT_MEMBERS => 3,
                        PlanFeatures::LIMIT_WORKSPACES => 1,
                        PlanFeatures::LIMIT_CAMPAIGNS => 5,
                        PlanFeatures::LIMIT_DONORS => 500,
                        PlanFeatures::LIMIT_STORAGE => 1024,
                        PlanFeatures::LIMIT_EMAIL_SENDS => 1000,
                        PlanFeatures::LIMIT_FILE_UPLOAD => 10,
                    ],
                    'permissions' => $permissions,
                ],
                'sort_order' => 1,
            ],
            [
                'id' => 'pro',
                'name' => 'Pro',
                'description' => 'For growing teams.',
                'price' => 2900,
                'interval' => 'month',
                'monthly_price' => 2900,
                'yearly_price' => 29000,
                'stripe_price_id' => config('plans.stripe_prices.pro'),
                'trial_days' => 14,
                'is_popular' => true,
                'features' => ['Up to 25 members', 'Up to 50 campaigns', 'Priority support', 'Advanced roles'],
                'entitlements' => [
                    'flags' => [
                        PlanFeatures::API_ACCESS => true,
                        PlanFeatures::ADVANCED_ROLES => true,
                        PlanFeatures::PRIORITY_SUPPORT => true,
                        PlanFeatures::ADVANCED_ANALYTICS => true,
                        PlanFeatures::INTEGRATIONS => true,
                        PlanFeatures::DATA_EXPORT => true,
                        PlanFeatures::DATA_IMPORT => true,
                    ],
                    'limits' => [
                        PlanFeatures::LIMIT_MEMBERS => 25,
                        PlanFeatures::LIMIT_WORKSPACES => 3,
                        PlanFeatures::LIMIT_CAMPAIGNS => 50,
                        PlanFeatures::LIMIT_DONORS => 25000,
                        PlanFeatures::LIMIT_STORAGE => 51200,
                        PlanFeatures::LIMIT_API_CALLS => 100000,
                        PlanFeatures::LIMIT_AI_CREDITS => 5000,
                        PlanFeatures::LIMIT_EMAIL_SENDS => 50000,
                        PlanFeatures::LIMIT_CUSTOM_DOMAINS => 1,
                        PlanFeatures::LIMIT_WEBHOOKS => 10,
                        PlanFeatures::LIMIT_AUTOMATIONS => 25,
                        PlanFeatures::LIMIT_FILE_UPLOAD => 100,
                    ],
                    'permissions' => $permissions,
                ],
                'sort_order' => 2,
            ],
            [
                'id' => 'business',
                'name' => 'Business',
                'description' => 'For scaling organizations.',
                'price' => 9900,
                'interval' => 'month',
                'monthly_price' => 9900,
                'yearly_price' => 99000,
                'lifetime_price' => 249900,
                'stripe_price_id' => config('plans.stripe_prices.business'),
                'trial_days' => 14,
                'is_recommended' => true,
                'features' => ['Unlimited members', 'Unlimited campaigns', 'Dedicated support', 'SSO & audit logs'],
                'entitlements' => [
                    'flags' => [
                        PlanFeatures::API_ACCESS => true,
                        PlanFeatures::CUSTOM_DOMAIN => true,
                        PlanFeatures::ADVANCED_ROLES => true,
                        PlanFeatures::AUDIT_LOG => true,
                        PlanFeatures::PRIORITY_SUPPORT => true,
                        PlanFeatures::WHITE_LABEL => true,
                        PlanFeatures::ADVANCED_ANALYTICS => true,
                        PlanFeatures::INTEGRATIONS => true,
                        PlanFeatures::SSO => true,
                        PlanFeatures::DATA_EXPORT => true,
                        PlanFeatures::DATA_IMPORT => true,
                    ],
                    'limits' => [
                        PlanFeatures::LIMIT_MEMBERS => null,
                        PlanFeatures::LIMIT_WORKSPACES => null,
                        PlanFeatures::LIMIT_CAMPAIGNS => null,
                        PlanFeatures::LIMIT_DONORS => null,
                    ],
                    'permissions' => $permissions,
                ],
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['id' => $plan['id']], $plan);
        }
    }
}
