<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\PaymentGateway;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Payments\DonationCheckout;
use App\Support\Payments\StripeConnect;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Cashier\Events\WebhookReceived;
use Mockery\MockInterface;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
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

    public function test_the_gateway_page_starts_inactive(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@test.com');

        $this->actingAs($owner)
            ->get($this->url('/payment-gateway'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/payment-gateway')
                ->where('active', false)
                ->where('mode', null)
            );
    }

    public function test_the_page_reports_not_ready_until_a_method_is_connected(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@test.com');

        $this->actingAs($owner)
            ->get($this->url('/payment-gateway'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('readiness.ready', false)
                ->where('readiness.method', null)
            );
    }

    public function test_readiness_becomes_ready_after_connecting_a_method(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@test.com');

        $this->actingAs($owner)->put($this->url('/payment-gateway/keys'), [
            'publishable_key' => 'pk_test_abc123',
            'secret_key' => 'sk_test_secret456',
        ]);

        $this->actingAs($owner)
            ->get($this->url('/payment-gateway'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('readiness.ready', true)
                ->where('readiness.live', true)
                ->where('readiness.method', 'stripe_keys')
            );
    }

    public function test_offline_is_ready_but_not_live(): void
    {
        $gateway = $this->tenant->run(fn () => PaymentGateway::create([
            'mode' => PaymentGateway::MODE_OFFLINE,
            'instructions' => 'Bank transfer to...',
            'is_active' => true,
        ]));

        $readiness = $gateway->readiness();
        $this->assertTrue($readiness['ready']);
        $this->assertFalse($readiness['live']);
        $this->assertSame('offline', $readiness['method']);
    }

    public function test_connect_is_not_ready_until_stripe_onboarding_completes(): void
    {
        $gateway = $this->tenant->run(fn () => PaymentGateway::create([
            'mode' => PaymentGateway::MODE_CONNECT,
            'is_active' => true,
        ]));

        // Linked but onboarding not finished → not ready.
        $this->assertFalse($gateway->readiness(false)['ready']);
        // Onboarding complete → ready.
        $this->assertTrue($gateway->readiness(true)['ready']);
    }

    public function test_an_owner_can_save_their_own_stripe_keys(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@test.com');

        $this->actingAs($owner)
            ->put($this->url('/payment-gateway/keys'), [
                'publishable_key' => 'pk_test_abc123',
                'secret_key' => 'sk_test_secret456',
            ])
            ->assertRedirect($this->url('/payment-gateway'));

        $this->tenant->run(function () {
            $gateway = PaymentGateway::first();
            $this->assertNotNull($gateway);
            $this->assertSame(PaymentGateway::MODE_KEYS, $gateway->mode);
            $this->assertTrue($gateway->is_active);
            $this->assertSame('pk_test_abc123', $gateway->publishable_key);
            // Secret is decrypted through the cast and was stored encrypted.
            $this->assertSame('sk_test_secret456', $gateway->secret_key);
            $this->assertTrue($gateway->usesOwnKeys());
        });
    }

    public function test_saving_keys_validates_the_key_prefixes(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@test.com');

        $this->actingAs($owner)
            ->from($this->url('/payment-gateway'))
            ->put($this->url('/payment-gateway/keys'), [
                'publishable_key' => 'not-a-key',
                'secret_key' => 'also-wrong',
            ])
            ->assertSessionHasErrors(['publishable_key', 'secret_key']);
    }

    public function test_a_member_cannot_manage_the_gateway(): void
    {
        $member = $this->tenantUser(RolesAndPermissions::MEMBER, 'member@test.com');

        $this->actingAs($member)
            ->put($this->url('/payment-gateway/keys'), [
                'publishable_key' => 'pk_test_abc',
                'secret_key' => 'sk_test_abc',
            ])
            ->assertForbidden();
    }

    public function test_connect_requires_platform_stripe_to_be_configured(): void
    {
        // Test env has no platform Stripe keys → Connect is unavailable.
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@test.com');

        $this->actingAs($owner)
            ->from($this->url('/payment-gateway'))
            ->post($this->url('/payment-gateway/connect'))
            ->assertSessionHasErrors('connect');
    }

    public function test_an_owner_can_start_connect_when_available(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@test.com');

        $this->mock(StripeConnect::class, function (MockInterface $mock): void {
            $mock->shouldReceive('enabled')->andReturnTrue();
            $mock->shouldReceive('createOnboardingLink')->once()
                ->andReturn('https://connect.stripe.test/onboard/abc');
        });

        $this->actingAs($owner)
            ->post($this->url('/payment-gateway/connect'))
            ->assertRedirect('https://connect.stripe.test/onboard/abc');

        $this->tenant->run(function () {
            $gateway = PaymentGateway::first();
            $this->assertSame(PaymentGateway::MODE_CONNECT, $gateway->mode);
            $this->assertTrue($gateway->is_active);
        });
    }

    public function test_donation_checkout_with_own_keys_charges_directly_without_a_destination(): void
    {
        $params = $this->tenant->run(function () {
            PaymentGateway::create([
                'mode' => PaymentGateway::MODE_KEYS,
                'publishable_key' => 'pk_test_x',
                'secret_key' => 'sk_test_x',
                'is_active' => true,
            ]);

            $campaign = Campaign::factory()->create(['currency' => 'USD']);
            $donation = Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => Donor::factory()->create()->id,
                'amount' => 5000,
                'frequency' => Donation::FREQUENCY_ONE_TIME,
            ]);

            $checkout = app(DonationCheckout::class);
            $this->assertTrue($checkout->enabled());

            return $checkout->sessionParams($donation, $campaign);
        });

        $this->assertArrayNotHasKey('payment_intent_data', $params);
    }

    public function test_donation_checkout_in_connect_mode_routes_to_the_connected_account(): void
    {
        $this->tenant->update([
            'stripe_connect_id' => 'acct_connected',
            'stripe_connect_charges_enabled' => true,
        ]);

        $params = $this->tenant->run(function () {
            PaymentGateway::create([
                'mode' => PaymentGateway::MODE_CONNECT,
                'is_active' => true,
            ]);

            $campaign = Campaign::factory()->create();
            $donation = Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'frequency' => Donation::FREQUENCY_ONE_TIME,
            ]);

            return app(DonationCheckout::class)->sessionParams($donation, $campaign);
        });

        $this->assertSame(
            'acct_connected',
            $params['payment_intent_data']['transfer_data']['destination'],
        );
    }

    public function test_the_account_updated_webhook_syncs_connect_status(): void
    {
        $this->tenant->update(['stripe_connect_id' => 'acct_webhook']);

        event(new WebhookReceived([
            'type' => 'account.updated',
            'data' => [
                'object' => [
                    'id' => 'acct_webhook',
                    'charges_enabled' => true,
                    'details_submitted' => true,
                ],
            ],
        ]));

        $this->tenant->refresh();
        $this->assertTrue($this->tenant->stripe_connect_charges_enabled);
        $this->assertTrue($this->tenant->connectReady());
    }
}
