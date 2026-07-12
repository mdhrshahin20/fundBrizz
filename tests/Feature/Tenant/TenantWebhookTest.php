<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Tenant;
use App\Models\TenantWebhookDelivery;
use App\Models\TenantWebhookEndpoint;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TenantWebhookTest extends TestCase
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
            'name' => 'Hook Org',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'hook']);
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
        return 'http://hook.'.Tenant::centralDomain().$path;
    }

    /**
     * @param  list<string>  $events
     */
    private function endpoint(array $events, string $format = 'json', bool $active = true, string $secret = 'whsec_test'): void
    {
        TenantWebhookEndpoint::create([
            'url' => 'https://example.test/hook',
            'secret' => $secret,
            'events' => $events,
            'format' => $format,
            'is_active' => $active,
        ]);
    }

    private function makeCompletedDonation(): void
    {
        $campaign = Campaign::factory()->create(['title' => 'Clean Water']);
        $donor = Donor::factory()->create(['name' => 'Grace Hopper']);
        Donation::factory()->create([
            'campaign_id' => $campaign->id,
            'donor_id' => $donor->id,
            'status' => Donation::STATUS_COMPLETED,
            'amount' => 5000,
            'currency' => 'USD',
            'is_anonymous' => false,
        ]);
    }

    public function test_a_completed_donation_delivers_a_signed_webhook(): void
    {
        Http::fake();

        $this->tenant->run(function (): void {
            $this->endpoint(['donation.completed']);
            $this->makeCompletedDonation();

            $delivery = TenantWebhookDelivery::first();
            $this->assertNotNull($delivery);
            $this->assertSame('donation.completed', $delivery->event);
            $this->assertSame(TenantWebhookDelivery::STATUS_DELIVERED, $delivery->status);
            $this->assertSame(200, $delivery->response_code);
        });

        Http::assertSent(function (Request $request): bool {
            $timestamp = $request->header('X-Webhook-Timestamp')[0] ?? '';
            $signature = $request->header('X-Webhook-Signature')[0] ?? '';
            $expected = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$request->body(), 'whsec_test');

            return $request->url() === 'https://example.test/hook'
                && $request->header('X-Webhook-Event')[0] === 'donation.completed'
                && hash_equals($expected, $signature);
        });
    }

    public function test_an_endpoint_only_receives_its_subscribed_events(): void
    {
        Http::fake();

        $this->tenant->run(function (): void {
            $this->endpoint(['donor.created']); // not donation.*
            $this->makeCompletedDonation();

            // donor.created fired (the factory donor) → 1 delivery; no donation.* one.
            $this->assertSame(0, TenantWebhookDelivery::where('event', 'like', 'donation.%')->count());
            $this->assertSame(1, TenantWebhookDelivery::where('event', 'donor.created')->count());
        });
    }

    public function test_an_inactive_endpoint_receives_nothing(): void
    {
        Http::fake();

        $this->tenant->run(function (): void {
            $this->endpoint(['donation.completed', 'donor.created'], active: false);
            $this->makeCompletedDonation();

            $this->assertSame(0, TenantWebhookDelivery::count());
        });

        Http::assertNothingSent();
    }

    public function test_a_non_2xx_response_marks_the_delivery_failed(): void
    {
        Http::fake(['example.test/*' => Http::response('nope', 500)]);

        $this->tenant->run(function (): void {
            $this->endpoint(['donation.completed']);
            $this->makeCompletedDonation();

            $delivery = TenantWebhookDelivery::first();
            $this->assertSame(TenantWebhookDelivery::STATUS_FAILED, $delivery->status);
            $this->assertSame(500, $delivery->response_code);
        });
    }

    public function test_a_slack_endpoint_gets_a_text_message_without_a_signature(): void
    {
        Http::fake();

        $this->tenant->run(function (): void {
            $this->endpoint(['donation.completed'], format: 'slack');
            $this->makeCompletedDonation();
        });

        Http::assertSent(function (Request $request): bool {
            return str_contains((string) ($request->data()['text'] ?? ''), 'New donation')
                && empty($request->header('X-Webhook-Signature'));
        });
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

    public function test_an_admin_can_register_an_endpoint_with_a_secret(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@hook.com');

        $this->actingAs($admin)
            ->post($this->url('/webhooks'), [
                'url' => 'https://example.com/hook',
                'events' => ['donation.completed'],
                'format' => 'json',
            ])
            ->assertRedirect();

        $this->tenant->run(function (): void {
            $endpoint = TenantWebhookEndpoint::first();
            $this->assertSame('https://example.com/hook', $endpoint->url);
            $this->assertStringStartsWith('whsec_', $endpoint->secret);
        });
    }

    public function test_an_admin_can_replay_a_delivery(): void
    {
        Http::fake();
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@hook.com');

        $deliveryId = $this->tenant->run(function (): int {
            $endpoint = TenantWebhookEndpoint::create([
                'url' => 'https://example.test/hook',
                'secret' => 'whsec_test',
                'events' => ['donation.completed'],
                'format' => 'json',
                'is_active' => true,
            ]);

            return $endpoint->deliveries()->create([
                'event' => 'donation.completed',
                'payload' => ['id' => 1, 'amount' => 5000, 'currency' => 'USD'],
                'status' => TenantWebhookDelivery::STATUS_FAILED,
            ])->id;
        });

        $this->actingAs($admin)
            ->post($this->url("/webhooks/deliveries/{$deliveryId}/replay"))
            ->assertRedirect();

        $this->tenant->run(function (): void {
            // Original + the replayed (now delivered) copy.
            $this->assertSame(2, TenantWebhookDelivery::count());
            $this->assertSame(1, TenantWebhookDelivery::where('status', TenantWebhookDelivery::STATUS_DELIVERED)->count());
        });

        Http::assertSentCount(1);
    }

    public function test_registering_an_endpoint_requires_settings_manage(): void
    {
        $viewer = $this->tenantUser(null, 'viewer@hook.com');

        $this->actingAs($viewer)
            ->post($this->url('/webhooks'), [
                'url' => 'https://example.com/hook',
                'events' => ['donation.completed'],
                'format' => 'json',
            ])
            ->assertForbidden();
    }
}
