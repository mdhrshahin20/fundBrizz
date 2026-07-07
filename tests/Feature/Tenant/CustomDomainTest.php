<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Tenant;
use App\Models\User;
use App\Support\DomainVerifier;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;

class CustomDomainTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $this->tenant = Tenant::create([
            'name' => 'Hope Foundation',
            'trial_ends_at' => now()->addDays(14),
        ]);
        $this->tenant->domains()->create(['domain' => 'hope']);
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    private function url(string $path): string
    {
        return 'http://hope.'.Tenant::centralDomain().$path;
    }

    private function tenantUser(string $role, string $email): User
    {
        return $this->tenant->run(function () use ($role, $email) {
            $user = User::create([
                'name' => $role.' User',
                'email' => $email,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole($role);

            return $user;
        });
    }

    public function test_the_domain_page_renders(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@test.com');

        $this->actingAs($owner)
            ->get($this->url('/domain'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/domain')
                ->where('domain.status', 'none')
                ->where('subdomainUrl', fn ($v) => str_contains((string) $v, 'hope.'))
            );
    }

    public function test_an_admin_can_add_a_domain_which_starts_pending(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->post($this->url('/domain'), ['domain' => 'donate.hopefoundation.org'])
            ->assertRedirect();

        $this->tenant->refresh();
        $this->assertSame('donate.hopefoundation.org', $this->tenant->customDomain());
        $this->assertSame('pending', $this->tenant->customDomainStatus());
        $this->assertNotNull($this->tenant->custom_domain_token);
        // Not live in the domains table until verified.
        $this->assertFalse($this->tenant->domains()->where('domain', 'donate.hopefoundation.org')->exists());
    }

    public function test_the_domain_input_is_normalised(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->post($this->url('/domain'), ['domain' => 'HTTPS://Donate.HopeFoundation.org/give'])
            ->assertRedirect();

        $this->tenant->refresh();
        $this->assertSame('donate.hopefoundation.org', $this->tenant->customDomain());
    }

    public function test_verification_connects_the_domain_and_it_resolves(): void
    {
        // Simulated verification is on by default in the testing environment.
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $slug = $this->tenant->run(fn () => Campaign::factory()->create([
            'slug' => 'clean-water',
            'status' => Campaign::STATUS_ACTIVE,
        ])->slug);

        $this->actingAs($admin)
            ->post($this->url('/domain'), ['domain' => 'donate.hope.test'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post($this->url('/domain/verify'))
            ->assertRedirect();

        $this->tenant->refresh();
        $this->assertSame('active', $this->tenant->customDomainStatus());
        $this->assertTrue($this->tenant->domains()->where('domain', 'donate.hope.test')->exists());
        // The bare subdomain label is still resolved correctly (not the FQDN).
        $this->assertSame('hope', $this->tenant->subdomain());

        // The public campaign page now resolves on the custom domain.
        $this->get("http://donate.hope.test/c/{$slug}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('public/campaign'));
    }

    public function test_verification_fails_when_the_record_is_missing(): void
    {
        config(['domains.simulate' => false]);
        $this->mock(DomainVerifier::class, function (Mockery\MockInterface $mock) {
            $mock->shouldReceive('verificationHost')->andReturn('_bloom-verify.donate.hope.test');
            $mock->shouldReceive('verify')->andReturnFalse();
        });

        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->post($this->url('/domain'), ['domain' => 'donate.hope.test'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->from($this->url('/domain'))
            ->post($this->url('/domain/verify'))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->tenant->refresh();
        $this->assertSame('pending', $this->tenant->customDomainStatus());
        $this->assertFalse($this->tenant->domains()->where('domain', 'donate.hope.test')->exists());
    }

    public function test_a_disconnect_removes_the_domain(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)->post($this->url('/domain'), ['domain' => 'donate.hope.test']);
        $this->actingAs($admin)->post($this->url('/domain/verify'));

        $this->actingAs($admin)
            ->delete($this->url('/domain'))
            ->assertRedirect();

        $this->tenant->refresh();
        $this->assertNull($this->tenant->customDomain());
        $this->assertSame('none', $this->tenant->customDomainStatus());
        $this->assertFalse($this->tenant->domains()->where('domain', 'donate.hope.test')->exists());
    }

    public function test_a_central_domain_is_rejected(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->from($this->url('/domain'))
            ->post($this->url('/domain'), ['domain' => 'evil.'.Tenant::centralDomain()])
            ->assertSessionHasErrors('domain');
    }

    public function test_an_invalid_domain_is_rejected(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->from($this->url('/domain'))
            ->post($this->url('/domain'), ['domain' => 'not a domain'])
            ->assertSessionHasErrors('domain');
    }

    public function test_a_domain_connected_to_another_tenant_is_rejected(): void
    {
        $other = Tenant::create(['name' => 'Other', 'trial_ends_at' => now()->addDays(14)]);
        $other->domains()->create(['domain' => 'other']);
        $other->domains()->create(['domain' => 'donate.taken.test']);

        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->from($this->url('/domain'))
            ->post($this->url('/domain'), ['domain' => 'donate.taken.test'])
            ->assertSessionHasErrors('domain');
    }

    public function test_a_member_cannot_manage_the_domain(): void
    {
        $member = $this->tenantUser(RolesAndPermissions::MEMBER, 'member@test.com');

        $this->actingAs($member)
            ->post($this->url('/domain'), ['domain' => 'donate.hope.test'])
            ->assertForbidden();
    }
}
