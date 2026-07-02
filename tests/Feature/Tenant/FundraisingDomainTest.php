<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FundraisingDomainTest extends TestCase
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
            'name' => 'Give Co',
            'trial_ends_at' => now()->addDays(14),
        ]);
        $this->tenant->domains()->create(['domain' => 'give']);
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    public function test_a_campaign_only_counts_completed_donations_toward_its_raised_amount(): void
    {
        $this->tenant->run(function (): void {
            $campaign = Campaign::factory()->create(['goal_amount' => 500000]);

            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'amount' => 10000,
                'status' => Donation::STATUS_COMPLETED,
            ]);
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'amount' => 5000,
                'status' => Donation::STATUS_COMPLETED,
            ]);
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'amount' => 99999,
                'status' => Donation::STATUS_REFUNDED,
            ]);

            $this->assertSame(15000, $campaign->fresh()->raisedAmount());
            $this->assertCount(3, $campaign->donations);
        });
    }

    public function test_a_donor_lifetime_value_sums_their_completed_donations_across_campaigns(): void
    {
        $this->tenant->run(function (): void {
            $donor = Donor::factory()->create();
            $campaignA = Campaign::factory()->create();
            $campaignB = Campaign::factory()->create();

            Donation::factory()->create([
                'campaign_id' => $campaignA->id,
                'donor_id' => $donor->id,
                'amount' => 2500,
                'status' => Donation::STATUS_COMPLETED,
            ]);
            Donation::factory()->create([
                'campaign_id' => $campaignB->id,
                'donor_id' => $donor->id,
                'amount' => 7500,
                'status' => Donation::STATUS_COMPLETED,
            ]);
            Donation::factory()->create([
                'campaign_id' => $campaignB->id,
                'donor_id' => $donor->id,
                'amount' => 1000,
                'status' => Donation::STATUS_FAILED,
            ]);

            $this->assertSame(10000, $donor->fresh()->lifetimeValue());
        });
    }

    public function test_an_anonymous_donation_has_no_donor(): void
    {
        $this->tenant->run(function (): void {
            $campaign = Campaign::factory()->create();

            $donation = Donation::factory()->anonymous()->create([
                'campaign_id' => $campaign->id,
            ]);

            $this->assertNull($donation->donor_id);
            $this->assertTrue($donation->is_anonymous);
            $this->assertNull($donation->donor);
        });
    }

    public function test_recurring_donations_are_distinguished_from_one_time_gifts(): void
    {
        $this->tenant->run(function (): void {
            $campaign = Campaign::factory()->create();

            $monthly = Donation::factory()->monthly()->create(['campaign_id' => $campaign->id]);
            $oneTime = Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'frequency' => Donation::FREQUENCY_ONE_TIME,
            ]);

            $this->assertTrue($monthly->isRecurring());
            $this->assertFalse($oneTime->isRecurring());
        });
    }
}
