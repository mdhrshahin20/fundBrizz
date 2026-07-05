<?php

namespace Tests\Feature\Tenant;

use App\Mail\ReceiptMail;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\PaymentGateway;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OfflinePaymentTest extends TestCase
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
            'name' => 'Offline Co',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'offline']);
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
        return 'http://offline.'.Tenant::centralDomain().$path;
    }

    private function owner(): User
    {
        return $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Owner User',
                'email' => 'owner@offline.test',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::OWNER);

            return $user;
        });
    }

    public function test_an_admin_can_enable_offline_donations(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->put($this->url('/payment-gateway/offline'), [
                'instructions' => 'Bank transfer to Offline Co, acct 123.',
            ])
            ->assertRedirect();

        $gateway = $this->tenant->run(fn () => PaymentGateway::current());
        $this->assertTrue($gateway->usesOffline());
        $this->assertSame('Bank transfer to Offline Co, acct 123.', $gateway->instructions);
    }

    public function test_an_offline_pledge_is_recorded_as_pending_with_instructions(): void
    {
        $slug = $this->tenant->run(function () {
            PaymentGateway::create([
                'mode' => PaymentGateway::MODE_OFFLINE,
                'instructions' => 'Send a cheque to PO Box 1.',
                'is_active' => true,
            ]);

            return Campaign::factory()->create([
                'status' => Campaign::STATUS_ACTIVE,
                'slug' => 'appeal',
            ])->slug;
        });

        $this->post($this->url("/c/{$slug}/donate"), [
            'amount' => '75',
            'frequency' => Donation::FREQUENCY_ONE_TIME,
            'is_anonymous' => false,
            'name' => 'Grace Hopper',
            'email' => 'grace@example.com',
        ])
            ->assertRedirect()
            ->assertSessionHas('pledged');

        $this->tenant->run(function () {
            $donation = Donation::query()->latest('id')->first();
            $this->assertNotNull($donation);
            $this->assertSame(Donation::STATUS_PENDING, $donation->status);
            $this->assertSame('offline', $donation->payment_method);
            $this->assertSame(7500, $donation->amount);
        });
    }

    public function test_confirming_a_pending_gift_completes_it_and_emails_a_receipt(): void
    {
        Mail::fake();
        $owner = $this->owner();

        $donationId = $this->tenant->run(fn () => Donation::factory()->create([
            'campaign_id' => Campaign::factory()->create()->id,
            'donor_id' => Donor::factory()->create(['email' => 'grace@example.com'])->id,
            'amount' => 7500,
            'status' => Donation::STATUS_PENDING,
            'payment_method' => 'offline',
            'is_anonymous' => false,
        ])->id);

        $this->actingAs($owner)
            ->patch($this->url("/donations/{$donationId}/confirm"))
            ->assertRedirect();

        $this->tenant->run(function () use ($donationId) {
            $donation = Donation::query()->find($donationId);
            $this->assertSame(Donation::STATUS_COMPLETED, $donation->status);
        });

        Mail::assertQueued(ReceiptMail::class);
    }

    public function test_a_completed_gift_cannot_be_confirmed_again(): void
    {
        $owner = $this->owner();

        $donationId = $this->tenant->run(fn () => Donation::factory()->create([
            'campaign_id' => Campaign::factory()->create()->id,
            'status' => Donation::STATUS_COMPLETED,
        ])->id);

        $this->actingAs($owner)
            ->patch($this->url("/donations/{$donationId}/confirm"))
            ->assertNotFound();
    }
}
