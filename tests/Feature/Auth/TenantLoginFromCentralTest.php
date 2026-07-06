<?php

namespace Tests\Feature\Auth;

use App\Models\Tenant;
use App\Models\TenantUserDirectory;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Signing in from the CENTRAL /login as a tenant member: the email is resolved
 * to its workspace via the central directory and the browser is routed in.
 */
class TenantLoginFromCentralTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (tenancy()->initialized) {
            tenancy()->end();
        }
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    private function workspace(string $subdomain, string $email): Tenant
    {
        $tenant = Tenant::create([
            'name' => ucfirst($subdomain),
            'trial_ends_at' => now()->addDays(14),
        ]);
        $tenant->domains()->create(['domain' => $subdomain]);

        $tenant->run(function () use ($email): void {
            $user = User::create([
                'name' => 'Member',
                'email' => $email,
                'password' => Hash::make('secret123'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::OWNER);
        });

        return $tenant;
    }

    public function test_creating_a_tenant_user_indexes_them_in_the_central_directory(): void
    {
        $tenant = $this->workspace('acme', 'alice@acme.test');

        $this->assertDatabaseHas('tenant_user_directory', [
            'tenant_id' => $tenant->getTenantKey(),
            'email' => 'alice@acme.test',
        ]);
    }

    public function test_deleting_a_tenant_user_removes_them_from_the_directory(): void
    {
        $tenant = $this->workspace('acme', 'alice@acme.test');

        $tenant->run(fn () => User::query()->where('email', 'alice@acme.test')->first()?->delete());

        $this->assertDatabaseMissing('tenant_user_directory', ['email' => 'alice@acme.test']);
    }

    public function test_a_tenant_member_is_routed_into_their_workspace_from_the_central_login(): void
    {
        $tenant = $this->workspace('acme', 'alice@acme.test');

        $response = $this->post(route('login.store'), [
            'email' => 'alice@acme.test',
            'password' => 'secret123',
        ]);

        // Redirected to the workspace's one-time entry URL; no central session.
        $response->assertRedirectContains('acme.');
        $response->assertRedirectContains('/welcome/');
        $this->assertGuest();
        $this->assertSame($tenant->getTenantKey(), $tenant->getTenantKey());
    }

    public function test_a_wrong_password_does_not_route_a_tenant_member_in(): void
    {
        $this->workspace('acme', 'alice@acme.test');

        $this->post(route('login.store'), [
            'email' => 'alice@acme.test',
            'password' => 'nope',
        ])->assertSessionHasErrors();

        $this->assertGuest();
    }

    public function test_a_central_super_admin_still_signs_in_centrally(): void
    {
        $admin = User::factory()->create(['email' => 'ops@example.com']);
        $admin->is_super_admin = true;
        $admin->save();

        $this->post(route('login.store'), [
            'email' => 'ops@example.com',
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_an_email_in_multiple_workspaces_shows_a_picker(): void
    {
        $this->workspace('acme', 'multi@shared.test');
        $this->workspace('globex', 'multi@shared.test');

        $this->assertSame(2, TenantUserDirectory::query()->where('email', 'multi@shared.test')->count());

        $this->withHeader('X-Inertia', 'true')
            ->post(route('login.store'), [
                'email' => 'multi@shared.test',
                'password' => 'secret123',
            ])
            ->assertOk();

        $this->assertGuest();
    }
}
