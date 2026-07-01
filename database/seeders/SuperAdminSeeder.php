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
            return;
        }

        $user = User::firstOrNew(['email' => $email]);

        // forceFill bypasses the model's fillable guard (is_super_admin is not
        // mass-assignable) and the typed-property checks.
        $attributes = [
            'name' => (string) config('superadmin.name'),
            'is_super_admin' => true,
        ];

        // Only set the password when creating the user, so re-seeding never
        // clobbers a password the admin has since changed.
        if (! $user->exists) {
            $attributes['password'] = Hash::make($password);
            $attributes['email_verified_at'] = now();
        }

        $user->forceFill($attributes)->save();
    }
}
