<?php

namespace Tests\Feature\Tenant;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlanFeatures;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SsoTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $plan = Plan::create([
            'id' => 'sso-plan',
            'name' => 'SSO Plan',
            'price' => 1000,
            'entitlements' => ['flags' => [PlanFeatures::SSO => true]],
        ]);

        $this->tenant = Tenant::create([
            'name' => 'Test Co',
            'plan_id' => $plan->id,
            'trial_ends_at' => now()->addDays(14),
        ]);
        $this->tenant->domains()->create(['domain' => 'test']);
    }

    protected function tearDown(): void
    {
        Cache::flush();
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    private function url(string $path): string
    {
        return 'http://test.'.Tenant::centralDomain().$path;
    }

    private function configureSso(): void
    {
        $this->tenant->forceFill([
            'sso_enabled' => true,
            'sso_issuer' => 'https://idp.example.com',
            'sso_client_id' => 'client-123',
            'sso_client_secret' => Crypt::encryptString('secret-xyz'),
            'sso_default_role' => RolesAndPermissions::MEMBER,
        ])->save();
    }

    private function admin(): User
    {
        return $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Admin',
                'email' => 'admin@test.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::ADMIN);

            return $user;
        });
    }

    private function fakeDiscovery(): void
    {
        Http::fake([
            'idp.example.com/.well-known/openid-configuration' => Http::response([
                'authorization_endpoint' => 'https://idp.example.com/authorize',
                'token_endpoint' => 'https://idp.example.com/token',
            ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function idToken(array $overrides = []): string
    {
        $payload = array_merge([
            'aud' => 'client-123',
            'exp' => now()->addHour()->getTimestamp(),
            'nonce' => 'nonce-123',
            'email' => 'jane@corp.com',
            'name' => 'Jane Doe',
        ], $overrides);

        $encode = fn (array $a): string => rtrim(strtr(base64_encode((string) json_encode($a)), '+/', '-_'), '=');

        return $encode(['alg' => 'RS256']).'.'.$encode($payload).'.signature';
    }

    public function test_the_settings_page_renders_with_the_plan_gate(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get($this->url('/sso'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/sso')
                ->where('planAllows', true)
                ->where('canManage', true)
                ->has('loginUrl')
                ->has('callbackUrl'));
    }

    public function test_an_admin_can_save_sso_settings_and_the_secret_is_encrypted(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put($this->url('/sso'), [
                'enabled' => true,
                'issuer' => 'https://idp.example.com',
                'client_id' => 'client-123',
                'client_secret' => 'top-secret',
                'default_role' => RolesAndPermissions::MEMBER,
            ])
            ->assertRedirect();

        $this->tenant->refresh();
        $this->assertTrue((bool) $this->tenant->sso_enabled);
        $this->assertNotSame('top-secret', $this->tenant->sso_client_secret);
        $this->assertSame('top-secret', $this->tenant->ssoClientSecret());
    }

    public function test_redirect_sends_the_visitor_to_the_identity_provider(): void
    {
        $this->configureSso();
        $this->fakeDiscovery();

        $response = $this->get($this->url('/sso/redirect'));

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertNotNull($location);
        $this->assertStringContainsString('idp.example.com/authorize', $location);
        $this->assertStringContainsString('client_id=client-123', $location);
    }

    public function test_the_callback_provisions_and_signs_in_a_member(): void
    {
        $this->configureSso();
        $this->fakeDiscovery();

        Http::fake([
            'idp.example.com/.well-known/openid-configuration' => Http::response([
                'authorization_endpoint' => 'https://idp.example.com/authorize',
                'token_endpoint' => 'https://idp.example.com/token',
            ]),
            'idp.example.com/token' => Http::response(['id_token' => $this->idToken()]),
        ]);

        $this->withSession(['sso_state' => 'state-abc', 'sso_nonce' => 'nonce-123'])
            ->get($this->url('/sso/callback?code=auth-code&state=state-abc'))
            ->assertRedirect($this->url('/dashboard'));

        $this->tenant->run(function (): void {
            $user = User::where('email', 'jane@corp.com')->first();
            $this->assertNotNull($user);
            $this->assertTrue($user->hasRole(RolesAndPermissions::MEMBER));
        });
    }

    public function test_the_callback_rejects_a_mismatched_state(): void
    {
        $this->configureSso();
        $this->fakeDiscovery();

        $this->withSession(['sso_state' => 'the-real-state', 'sso_nonce' => 'nonce-123'])
            ->get($this->url('/sso/callback?code=auth-code&state=forged-state'))
            ->assertRedirect();

        $this->tenant->run(function (): void {
            $this->assertNull(User::where('email', 'jane@corp.com')->first());
        });
    }

    public function test_the_callback_enforces_the_allowed_domain(): void
    {
        $this->configureSso();
        $this->tenant->forceFill(['sso_allowed_domain' => 'allowed.org'])->save();
        $this->fakeDiscovery();

        Http::fake([
            'idp.example.com/.well-known/openid-configuration' => Http::response([
                'authorization_endpoint' => 'https://idp.example.com/authorize',
                'token_endpoint' => 'https://idp.example.com/token',
            ]),
            'idp.example.com/token' => Http::response(['id_token' => $this->idToken(['email' => 'jane@corp.com'])]),
        ]);

        $this->withSession(['sso_state' => 'state-abc', 'sso_nonce' => 'nonce-123'])
            ->get($this->url('/sso/callback?code=auth-code&state=state-abc'))
            ->assertRedirect();

        $this->tenant->run(function (): void {
            $this->assertNull(User::where('email', 'jane@corp.com')->first());
        });
    }

    public function test_sso_endpoints_404_when_not_active(): void
    {
        // SSO not configured on this tenant.
        $this->get($this->url('/sso/redirect'))->assertNotFound();
    }
}
