<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates (or promotes) the platform super-admin who operates the /admin panel.
 * Credentials come from config('superadmin') — override them via SUPER_ADMIN_*
 * env vars. Central database.
 */
class SuperAdminSeeder extends Seeder
{
    private const INSECURE_DEFAULT_PASSWORD = 'password';

    public function run(): void
    {
        $email = (string) config('superadmin.email');
        $password = (string) config('superadmin.password');

        // Never seed a well-known-password admin into a production database.
        if (app()->isProduction() && $password === self::INSECURE_DEFAULT_PASSWORD) {
            $this->command?->warn(
                'SuperAdminSeeder skipped: set SUPER_ADMIN_PASSWORD (and email) before seeding in production.'
            );

            return;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = (string) config('superadmin.name');

        // Only (re)set the password when creating the user, so re-seeding never
        // clobbers a password the admin has since changed.
        if (! $user->exists) {
            $user->password = Hash::make($password);
            $user->email_verified_at = now();
        }

        // is_super_admin is not mass-assignable — set it directly.
        $user->is_super_admin = true;
        $user->save();

        $this->command?->info("Super-admin ready: {$email}");
    }
}
