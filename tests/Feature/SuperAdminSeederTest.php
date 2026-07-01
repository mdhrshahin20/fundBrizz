<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_super_admin_from_config(): void
    {
        config([
            'superadmin.name' => 'Root',
            'superadmin.email' => 'root@example.com',
            'superadmin.password' => 'sup3r-secret',
        ]);

        $this->seed(SuperAdminSeeder::class);

        $user = User::where('email', 'root@example.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->isSuperAdmin());
        $this->assertTrue(Hash::check('sup3r-secret', $user->password));
    }

    public function test_it_promotes_an_existing_user_without_changing_their_password(): void
    {
        $user = User::factory()->create([
            'email' => 'existing@example.com',
            'password' => Hash::make('their-own-password'),
        ]);

        config(['superadmin.email' => 'existing@example.com']);

        $this->seed(SuperAdminSeeder::class);

        $user->refresh();
        $this->assertTrue($user->isSuperAdmin());
        $this->assertTrue(Hash::check('their-own-password', $user->password));
    }

    public function test_it_is_idempotent(): void
    {
        config(['superadmin.email' => 'admin@example.com']);

        $this->seed(SuperAdminSeeder::class);
        $this->seed(SuperAdminSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@example.com')->count());
    }

    public function test_it_refuses_the_default_password_in_production(): void
    {
        $this->app['env'] = 'production';
        config([
            'superadmin.email' => 'admin@example.com',
            'superadmin.password' => 'password',
        ]);

        // Invoke the seeder directly: running it through db:seed would trigger
        // the command's interactive production confirmation prompt.
        (new SuperAdminSeeder)->setContainer($this->app)->run();

        $this->assertSame(0, User::where('email', 'admin@example.com')->count());
    }
}
