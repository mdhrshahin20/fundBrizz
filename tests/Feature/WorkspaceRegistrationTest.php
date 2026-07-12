<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        // Delete any tenants created during the test so their on-disk SQLite
        // databases are removed (RefreshDatabase only rolls back the central DB).
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    public function test_the_registration_screen_can_be_rendered(): void
    {
        $this->get(route('register'))->assertOk();
    }

    public function test_a_workspace_and_its_owner_are_provisioned(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Acme Inc',
            'subdomain' => 'acmetest',
            'owner_name' => 'Jane Doe',
            'owner_email' => 'jane@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $tenant = Tenant::first();

        $this->assertNotNull($tenant);
        $this->assertSame('Acme Inc', $tenant->name);
        $this->assertSame('jane@example.com', $tenant->owner_email);
        $this->assertNotNull($tenant->trial_ends_at);
        $this->assertDatabaseHas('domains', ['domain' => 'acmetest']);

        // Redirects to the new tenant subdomain to exchange the impersonation token.
        $response->assertRedirectContains('acmetest.'.Tenant::centralDomain());
        $response->assertRedirectContains('/welcome/');

        // The owner user lives inside the isolated tenant database, not the central one.
        $this->assertDatabaseCount('users', 0); // central users table
        $tenant->run(function () {
            $this->assertSame(1, User::count());

            // Default roles were seeded and the owner has full access.
            $this->assertCount(3, RolesAndPermissions::assignableRoles());
            $this->assertDatabaseCount('roles', 3);

            $owner = User::where('email', 'jane@example.com')->firstOrFail();
            $this->assertTrue($owner->hasRole(RolesAndPermissions::OWNER));
            $this->assertTrue($owner->can(RolesAndPermissions::BILLING_MANAGE));
        });
    }

    public function test_an_inertia_request_gets_a_full_page_location_visit(): void
    {
        // Inertia submits registration over XHR. The cross-domain bounce to the
        // tenant subdomain must be a 409 + X-Inertia-Location (full-page visit),
        // not a 302 the XHR would try to follow cross-origin and hit CORS on.
        $response = $this->withHeaders(['X-Inertia' => 'true'])
            ->post(route('register.store'), [
                'name' => 'Acme Inc',
                'subdomain' => 'acmetest',
                'owner_name' => 'Jane Doe',
                'owner_email' => 'jane@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

        $response->assertStatus(409);
        $this->assertStringContainsString(
            'acmetest.'.Tenant::centralDomain(),
            $response->headers->get('X-Inertia-Location') ?? '',
        );
        $this->assertStringContainsString('/welcome/', $response->headers->get('X-Inertia-Location') ?? '');
    }

    public function test_the_welcome_redirect_keeps_the_serving_port_when_app_url_omits_it(): void
    {
        // Fresh-setup regression: APP_URL without a port (as in .env.example on a
        // clone) must not drop the :8000 the app is actually served on — otherwise
        // the post-registration bounce lands on port 80 and errors.
        config(['app.url' => 'http://localhost']);
        $path = parse_url(route('register.store'), PHP_URL_PATH);

        $response = $this->withHeaders(['X-Inertia' => 'true'])
            ->post('http://localhost:8000'.$path, [
                'name' => 'Port Co',
                'subdomain' => 'portco',
                'owner_name' => 'Pat',
                'owner_email' => 'pat@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

        $response->assertStatus(409);
        $this->assertStringContainsString(
            'portco.'.Tenant::centralDomain().':8000/welcome/',
            $response->headers->get('X-Inertia-Location') ?? '',
        );
    }

    public function test_reserved_subdomains_are_rejected(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Admin Co',
            'subdomain' => 'admin',
            'owner_name' => 'Jane Doe',
            'owner_email' => 'jane@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('subdomain');

        $this->assertSame(0, Tenant::count());
    }

    public function test_duplicate_subdomains_are_rejected(): void
    {
        $tenant = Tenant::create(['name' => 'First']);
        $tenant->domains()->create(['domain' => 'taken']);

        $this->post(route('register.store'), [
            'name' => 'Second',
            'subdomain' => 'taken',
            'owner_name' => 'Jane Doe',
            'owner_email' => 'jane@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('subdomain');

        $this->assertSame(1, Tenant::count());
    }
}
