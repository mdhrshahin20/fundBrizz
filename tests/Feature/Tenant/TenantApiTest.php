<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Tenant;
use App\Models\TenantApiKey;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class TenantApiTest extends TestCase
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
            'name' => 'Apex Org',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'apex']);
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
        return 'http://apex.'.Tenant::centralDomain().$path;
    }

    /**
     * @param  list<string>  $scopes
     */
    private function apiKey(array $scopes): string
    {
        return $this->tenant->run(function () use ($scopes): string {
            [, $token] = TenantApiKey::mint('Test key', $scopes);

            return $token;
        });
    }

    /**
     * @return array<string, string>
     */
    private function auth(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'];
    }

    public function test_a_valid_key_can_read_campaigns(): void
    {
        $token = $this->apiKey(['campaigns:read']);
        $this->tenant->run(fn () => Campaign::factory()->create([
            'title' => 'Clean Water',
            'status' => Campaign::STATUS_ACTIVE,
        ]));

        $this->getJson($this->url('/api/v1/campaigns'), $this->auth($token))
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Clean Water')
            ->assertHeader('X-RateLimit-Limit', '120');
    }

    public function test_a_request_without_a_key_is_unauthorized(): void
    {
        $this->getJson($this->url('/api/v1/campaigns'))->assertUnauthorized();
    }

    public function test_an_invalid_key_is_unauthorized(): void
    {
        $this->getJson($this->url('/api/v1/campaigns'), $this->auth('sk_not_a_real_key'))
            ->assertUnauthorized();
    }

    public function test_a_key_without_the_scope_is_forbidden(): void
    {
        $token = $this->apiKey(['campaigns:read']); // no donors:read

        $this->getJson($this->url('/api/v1/donors'), $this->auth($token))
            ->assertForbidden()
            ->assertJsonPath('message', 'This API key is missing the required scope: donors:read');
    }

    public function test_a_donation_can_be_recorded_and_rolls_up(): void
    {
        $token = $this->apiKey(['donations:write']);
        $campaignId = $this->tenant->run(fn () => Campaign::factory()->create([
            'status' => Campaign::STATUS_ACTIVE,
            'currency' => 'USD',
        ])->id);

        $this->postJson($this->url('/api/v1/donations'), [
            'campaign_id' => $campaignId,
            'amount' => 5000,
            'donor' => ['name' => 'Grace Hopper', 'email' => 'grace@example.com'],
        ], $this->auth($token))
            ->assertCreated()
            ->assertJsonPath('data.amount', 5000)
            ->assertJsonPath('data.status', Donation::STATUS_COMPLETED)
            ->assertJsonPath('data.payment_method', 'api');

        $this->tenant->run(function () use ($campaignId): void {
            $this->assertSame(5000, Campaign::find($campaignId)->raisedAmount());
            $this->assertSame('Grace Hopper', Donor::first()->name);
        });
    }

    public function test_recording_a_donation_requires_the_write_scope(): void
    {
        $token = $this->apiKey(['donations:read']); // read only
        $campaignId = $this->tenant->run(fn () => Campaign::factory()->create([
            'status' => Campaign::STATUS_ACTIVE,
        ])->id);

        $this->postJson($this->url('/api/v1/donations'), [
            'campaign_id' => $campaignId,
            'amount' => 5000,
        ], $this->auth($token))->assertForbidden();
    }

    public function test_a_donor_can_be_created_via_the_api(): void
    {
        $token = $this->apiKey(['donors:write']);

        $this->postJson($this->url('/api/v1/donors'), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'tags' => ['vip'],
        ], $this->auth($token))
            ->assertCreated()
            ->assertJsonPath('data.name', 'Ada Lovelace');

        $this->tenant->run(fn () => $this->assertSame(1, Donor::count()));
    }

    public function test_the_me_endpoint_returns_the_key_identity(): void
    {
        $token = $this->apiKey(['campaigns:read']);

        $this->getJson($this->url('/api/v1/me'), $this->auth($token))
            ->assertOk()
            ->assertJsonPath('name', 'Test key')
            ->assertJsonPath('scopes', ['campaigns:read']);
    }

    public function test_an_over_limit_key_is_throttled(): void
    {
        $token = $this->apiKey(['campaigns:read']);

        // Pre-fill the limiter so the next request trips the 120/min cap.
        $keyId = $this->tenant->run(fn () => TenantApiKey::first()->id);
        for ($i = 0; $i < 120; $i++) {
            RateLimiter::hit('api-key:'.$keyId, 60);
        }

        $this->getJson($this->url('/api/v1/campaigns'), $this->auth($token))
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    private function tenantUser(?string $role, string $email): User
    {
        return $this->tenant->run(function () use ($role, $email) {
            $user = User::create([
                'name' => 'User',
                'email' => $email,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            if ($role !== null) {
                $user->assignRole($role);
            }

            return $user;
        });
    }

    public function test_an_admin_can_mint_a_key_and_see_it_once(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@apex.com');

        $this->actingAs($admin)
            ->post($this->url('/api-keys'), [
                'name' => 'Zapier',
                'scopes' => ['campaigns:read', 'donations:write'],
            ])
            ->assertRedirect()
            ->assertSessionHas('new_api_key', fn (string $token): bool => str_starts_with($token, 'sk_'));

        $this->tenant->run(function (): void {
            $key = TenantApiKey::first();
            $this->assertSame('Zapier', $key->name);
            $this->assertEqualsCanonicalizing(['campaigns:read', 'donations:write'], $key->scopes);
        });
    }

    public function test_an_admin_can_revoke_a_key(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@apex.com');
        $id = $this->tenant->run(fn () => TenantApiKey::mint('Temp', ['campaigns:read'])[0]->id);

        $this->actingAs($admin)
            ->delete($this->url("/api-keys/{$id}"))
            ->assertRedirect();

        $this->tenant->run(fn () => $this->assertSame(0, TenantApiKey::count()));
    }

    public function test_minting_a_key_requires_settings_manage(): void
    {
        $viewer = $this->tenantUser(null, 'viewer@apex.com');

        $this->actingAs($viewer)
            ->post($this->url('/api-keys'), ['name' => 'X', 'scopes' => ['campaigns:read']])
            ->assertForbidden();
    }
}
