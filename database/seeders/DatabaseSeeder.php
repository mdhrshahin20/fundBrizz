<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // NOTE: WithoutModelEvents must NOT be used here — stancl/tenancy generates
    // a tenant's UUID via the Eloquent `creating` model event, which that trait
    // would mute (resulting in a NULL tenants.id).

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // Central subscription plans.
            PlanSeeder::class,
            // Example discount codes.
            CouponSeeder::class,
            // Example runtime feature flags.
            FeatureFlagSeeder::class,
            // Platform super-admin (operator of /admin).
            SuperAdminSeeder::class,
            // Demo marketing blog posts (needs the super-admin as author).
            BlogSeeder::class,
            // Demo workspaces (skipped in production). Each provisions its own
            // isolated database, roles, an owner and members.
            TenantSeeder::class,
        ]);
    }
}
