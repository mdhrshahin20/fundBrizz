<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Tenant;
use App\Support\Payments\DonationCheckout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Cashier\Events\WebhookReceived;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Exercises the Stripe-backed donation path. Stripe itself is never called — the
 * {@see DonationCheckout} seam is mocked, and the webhook is dispatched directly.
 */
class PublicDonationGatewayTest extends TestCase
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

    private function makeCampaign(): string
    {
        return $this->tenant->run(fn () => Campaign::factory()->create([
            'slug' => 'clean-water',
            'goal_amount' => 1000000,
            'currency' => 'USD',
            'status' => Campaign::STATUS_ACTIVE,
        ])->slug);
    }

    public function test_when_the_gateway_is_enabled_a_donation_is_pending_and_redirects_to_checkout(): void
    {
        $slug = $this->makeCampaign();

        $this->mock(DonationCheckout::class, function (MockInterface $mock): void {
            $mock->shouldReceive('enabled')->andReturnTrue();
            $mock->shouldReceive('start')->once()
                ->andReturn('https://checkout.stripe.test/session_abc');
        });

        $this->post($this->url("/c/{$slug}/donate"), [
            'amount' => '60',
            'frequency' => Donation::FREQUENCY_ONE_TIME,
            'is_anonymous' => false,
            'name' => 'Grace Hopper',
            'email' => 'grace@example.com',
        ])->assertRedirect('https://checkout.stripe.test/session_abc');

        $this->tenant->run(function () {
            $donation = Donation::first();
            $this->assertNotNull($donation);
            $this->assertSame(Donation::STATUS_PENDING, $donation->status);
            $this->assertSame('stripe', $donation->payment_method);
            $this->assertSame(6000, $donation->amount);
        });
    }

    public function test_returning_from_a_paid_checkout_completes_the_donation(): void
    {
        $slug = $this->makeCampaign();

        $donationId = $this->tenant->run(fn () => Donation::factory()->create([
            'campaign_id' => Campaign::first()->id,
            'status' => Donation::STATUS_PENDING,
            'payment_method' => 'stripe',
            'transaction_reference' => 'cs_test_123',
        ])->id);

        $this->mock(DonationCheckout::class, function (MockInterface $mock): void {
            $mock->shouldReceive('enabled')->andReturnTrue();
            $mock->shouldReceive('sessionIsPaid')->with('cs_test_123')->andReturnTrue();
        });

        $this->get($this->url("/c/{$slug}?checkout=cs_test_123"))
            ->assertRedirect($this->url("/c/{$slug}"));

        $this->tenant->run(function () use ($donationId) {
            $this->assertSame(
                Donation::STATUS_COMPLETED,
                Donation::find($donationId)->status,
            );
        });
    }

    public function test_a_cancelled_return_leaves_the_donation_pending(): void
    {
        $slug = $this->makeCampaign();

        $donationId = $this->tenant->run(fn () => Donation::factory()->create([
            'campaign_id' => Campaign::first()->id,
            'status' => Donation::STATUS_PENDING,
            'transaction_reference' => 'cs_test_456',
        ])->id);

        $this->get($this->url("/c/{$slug}?checkout=cancelled"))
            ->assertRedirect($this->url("/c/{$slug}"));

        $this->tenant->run(function () use ($donationId) {
            $this->assertSame(
                Donation::STATUS_PENDING,
                Donation::find($donationId)->status,
            );
        });
    }

    public function test_the_webhook_completes_a_pending_donation_in_the_right_tenant(): void
    {
        $donationId = $this->tenant->run(fn () => Donation::factory()->create([
            'campaign_id' => Campaign::factory()->create()->id,
            'status' => Donation::STATUS_PENDING,
            'payment_method' => 'stripe',
        ])->id);

        // Ensure we dispatch from the central context, as a real webhook would.
        $this->assertFalse(tenancy()->initialized);

        event(new WebhookReceived([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'payment_status' => 'paid',
                    'metadata' => [
                        'donation_id' => (string) $donationId,
                        'tenant_id' => (string) $this->tenant->getTenantKey(),
                    ],
                ],
            ],
        ]));

        $this->tenant->run(function () use ($donationId) {
            $this->assertSame(
                Donation::STATUS_COMPLETED,
                Donation::find($donationId)->status,
            );
        });
    }

    public function test_the_webhook_ignores_unpaid_sessions(): void
    {
        $donationId = $this->tenant->run(fn () => Donation::factory()->create([
            'campaign_id' => Campaign::factory()->create()->id,
            'status' => Donation::STATUS_PENDING,
        ])->id);

        event(new WebhookReceived([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'payment_status' => 'unpaid',
                    'metadata' => [
                        'donation_id' => (string) $donationId,
                        'tenant_id' => (string) $this->tenant->getTenantKey(),
                    ],
                ],
            ],
        ]));

        $this->tenant->run(function () use ($donationId) {
            $this->assertSame(
                Donation::STATUS_PENDING,
                Donation::find($donationId)->status,
            );
        });
    }
}
