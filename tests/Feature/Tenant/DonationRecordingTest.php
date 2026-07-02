<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DonationRecordingTest extends TestCase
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
            'name' => 'Test Co',
            'trial_ends_at' => now()->addDays(14),
        ]);
        $this->tenant->domains()->create(['domain' => 'test']);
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
        return 'http://test.'.Tenant::centralDomain().$path;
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

    public function test_an_admin_can_record_a_donation_with_the_amount_stored_in_cents(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        [$campaignId, $donorId] = $this->tenant->run(fn () => [
            Campaign::factory()->create()->id,
            Donor::factory()->create()->id,
        ]);

        $this->actingAs($admin)
            ->post($this->url('/donations'), [
                'campaign_id' => $campaignId,
                'donor_id' => $donorId,
                'amount' => '125.50',
                'currency' => 'usd',
                'frequency' => Donation::FREQUENCY_MONTHLY,
                'status' => Donation::STATUS_COMPLETED,
                'payment_method' => 'cheque',
            ])
            ->assertRedirect($this->url('/donations'));

        $this->tenant->run(function () use ($donorId) {
            $donation = Donation::first();
            $this->assertNotNull($donation);
            $this->assertSame(12550, $donation->amount);
            $this->assertSame('USD', $donation->currency);
            $this->assertSame($donorId, $donation->donor_id);
            $this->assertFalse($donation->is_anonymous);
        });
    }

    public function test_a_donation_without_a_donor_is_marked_anonymous(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $campaignId = $this->tenant->run(fn () => Campaign::factory()->create()->id);

        $this->actingAs($admin)
            ->post($this->url('/donations'), [
                'campaign_id' => $campaignId,
                'donor_id' => null,
                'amount' => '20',
                'currency' => 'USD',
                'frequency' => Donation::FREQUENCY_ONE_TIME,
                'status' => Donation::STATUS_COMPLETED,
            ])
            ->assertRedirect();

        $this->tenant->run(function () {
            $donation = Donation::first();
            $this->assertNull($donation->donor_id);
            $this->assertTrue($donation->is_anonymous);
        });
    }

    public function test_a_member_cannot_record_a_donation(): void
    {
        $member = $this->tenantUser(RolesAndPermissions::MEMBER, 'member@test.com');
        $campaignId = $this->tenant->run(fn () => Campaign::factory()->create()->id);

        $this->actingAs($member)
            ->post($this->url('/donations'), [
                'campaign_id' => $campaignId,
                'amount' => '20',
                'currency' => 'USD',
                'frequency' => Donation::FREQUENCY_ONE_TIME,
                'status' => Donation::STATUS_COMPLETED,
            ])
            ->assertForbidden();

        $this->tenant->run(fn () => $this->assertSame(0, Donation::count()));
    }

    public function test_recording_a_donation_requires_a_valid_campaign(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->from($this->url('/donations/create'))
            ->post($this->url('/donations'), [
                'campaign_id' => 99999,
                'amount' => '20',
                'currency' => 'USD',
                'frequency' => Donation::FREQUENCY_ONE_TIME,
                'status' => Donation::STATUS_COMPLETED,
            ])
            ->assertSessionHasErrors('campaign_id');
    }
}
