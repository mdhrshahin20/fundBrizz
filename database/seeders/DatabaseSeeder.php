<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // Central subscription plans.
            PlanSeeder::class,
            // Platform super-admin (operator of /admin).
            SuperAdminSeeder::class,
        ]);
    }
}
