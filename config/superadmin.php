<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Platform Super-Admin
    |--------------------------------------------------------------------------
    |
    | Credentials used by SuperAdminSeeder to create/promote the platform
    | super-admin (operator of the /admin panel). Override these in the
    | environment. The seeder refuses to run in production while the password is
    | still the insecure default, so set SUPER_ADMIN_PASSWORD before deploying.
    |
    */
    'name' => env('SUPER_ADMIN_NAME', 'Platform Admin'),
    'email' => env('SUPER_ADMIN_EMAIL', 'admin@example.com'),
    'password' => env('SUPER_ADMIN_PASSWORD', 'password'),
];
