<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\PaymentGateway;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PayPalPaymentTest extends TestCase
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
            'name' => 'PayPal Co',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'paypal']);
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
        return 'http://paypal.'.Tenant::centralDomain().$path;
    }

    private function owner(): User
    {
        return $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Owner User',
                'email' => 'owner@paypal.test',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::OWNER);

            return $user;
        });
    }

    private function enablePayPal(): void
    {
        $this->tenant->run(fn () => PaymentGateway::create([
            'mode' => PaymentGateway::MODE_PAYPAL,
            'paypal_client_id' => 'client-123',
            'paypal_secret' => 'secret-123',
            'paypal_environment' => 'sandbox',
            'is_active' => true,
        ]));
    }

    public function test_an_admin_can_connect_paypal(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->put($this->url('/payment-gateway/paypal'), [
                'paypal_client_id' => 'AeA1QI-live-id',
                'paypal_secret' => 'EO2c8-secret',
                'paypal_environment' => 'live',
            ])
            ->assertRedirect();

        $gateway = $this->tenant->run(fn () => PaymentGateway::current());
        $this->assertTrue($gateway->usesPayPal());
        $this->assertSame('live', $gateway->paypal_environment);
        $this->assertSame('EO2c8-secret', $gateway->paypal_secret);
    }

    public function test_a_paypal_donation_redirects_to_the_approval_url(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'tok-abc']),
            '*/v2/checkout/orders' => Http::response([
                'id' => 'ORDER-XYZ',
                'status' => 'CREATED',
                'links' => [
                    ['rel' => 'self', 'href' => 'https://api-m.sandbox.paypal.com/v2/checkout/orders/ORDER-XYZ'],
                    ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-XYZ'],
                ],
            ]),
        ]);

        $this->enablePayPal();
        $slug = $this->tenant->run(fn () => Campaign::factory()->create([
            'status' => Campaign::STATUS_ACTIVE,
            'slug' => 'appeal',
        ])->slug);

        $this->post($this->url("/c/{$slug}/donate"), [
            'amount' => '80',
            'frequency' => Donation::FREQUENCY_ONE_TIME,
            'is_anonymous' => false,
            'name' => 'Grace Hopper',
            'email' => 'grace@example.com',
        ])->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-XYZ');

        $this->tenant->run(function () {
            $donation = Donation::query()->latest('id')->first();
            $this->assertSame(Donation::STATUS_PENDING, $donation->status);
            $this->assertSame('paypal', $donation->payment_method);
            $this->assertSame('ORDER-XYZ', $donation->transaction_reference);
        });
    }

    public function test_returning_from_paypal_captures_and_completes_the_gift(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'tok-abc']),
            '*/v2/checkout/orders/ORDER-XYZ/capture' => Http::response([
                'id' => 'ORDER-XYZ',
                'status' => 'COMPLETED',
            ]),
        ]);

        $this->enablePayPal();

        $slug = $this->tenant->run(function () {
            $campaign = Campaign::factory()->create([
                'status' => Campaign::STATUS_ACTIVE,
                'slug' => 'appeal',
            ]);

            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'amount' => 8000,
                'status' => Donation::STATUS_PENDING,
                'payment_method' => 'paypal',
                'transaction_reference' => 'ORDER-XYZ',
            ]);

            return $campaign->slug;
        });

        $this->get($this->url("/c/{$slug}?token=ORDER-XYZ&PayerID=PAYER1"))
            ->assertRedirect($this->url("/c/{$slug}"));

        $this->tenant->run(function () {
            $donation = Donation::query()->where('transaction_reference', 'ORDER-XYZ')->first();
            $this->assertSame(Donation::STATUS_COMPLETED, $donation->status);
        });
    }

    public function test_cancelling_at_paypal_leaves_the_gift_pending(): void
    {
        $this->enablePayPal();
        $slug = $this->tenant->run(fn () => Campaign::factory()->create([
            'status' => Campaign::STATUS_ACTIVE,
            'slug' => 'appeal',
        ])->slug);

        $this->get($this->url("/c/{$slug}?paypal=cancelled"))
            ->assertRedirect($this->url("/c/{$slug}"))
            ->assertSessionHas('donation_cancelled');
    }
}
