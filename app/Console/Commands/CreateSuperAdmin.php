<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Creates or promotes a central platform super-admin (operator of /admin).
 *
 * Usage: php artisan admin:create [email] [--name=] [--password=]
 */
class CreateSuperAdmin extends Command
{
    protected $signature = 'admin:create
        {email? : The super-admin email address}
        {--name= : The super-admin name}
        {--password= : The super-admin password}';

    protected $description = 'Create or promote a platform super-admin (central user)';

    public function handle(): int
    {
        $email = $this->argument('email') ?: text('Email', required: true);

        $existing = User::where('email', $email)->first();

        if ($existing) {
            // is_super_admin is not mass-assignable, so set it directly.
            $existing->is_super_admin = true;
            $existing->save();
            $this->info("Promoted existing user [{$email}] to super-admin.");

            return self::SUCCESS;
        }

        $name = $this->option('name') ?: text('Name', required: true);
        $plainPassword = $this->option('password') ?: password('Password', required: true);

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($plainPassword),
            'email_verified_at' => now(),
        ]);

        $user->is_super_admin = true;
        $user->save();

        $this->info("Created super-admin [{$email}].");

        return self::SUCCESS;
    }
}
