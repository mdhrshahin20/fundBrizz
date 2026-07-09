<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicDonationTest extends TestCase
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

    private function makeCampaign(string $status = Campaign::STATUS_ACTIVE): string
    {
        return $this->tenant->run(fn () => Campaign::factory()->create([
            'title' => 'Clean Water',
            'slug' => 'clean-water',
            'goal_amount' => 1000000,
            'currency' => 'USD',
            'status' => $status,
        ])->slug);
    }

    public function test_anyone_can_view_an_active_campaigns_public_page(): void
    {
        $slug = $this->makeCampaign();

        $this->get($this->url("/c/{$slug}"))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/campaign')
                ->where('campaign.title', 'Clean Water')
                ->where('acceptsDonations', true)
            );
    }

    public function test_a_draft_campaign_is_not_publicly_visible(): void
    {
        $slug = $this->makeCampaign(Campaign::STATUS_DRAFT);

        $this->get($this->url("/c/{$slug}"))->assertNotFound();
    }

    public function test_the_thank_you_page_shows_the_gift_and_receipt(): void
    {
        $slug = $this->makeCampaign();

        $location = $this->post($this->url("/c/{$slug}/donate"), [
            'amount' => '75',
            'frequency' => Donation::FREQUENCY_ONE_TIME,
            'is_anonymous' => false,
            'name' => 'Grace Hopper',
            'email' => 'grace@example.com',
        ])->headers->get('Location');

        $this->assertIsString($location);

        $this->get($location)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/thank-you')
                ->where('donation.amount', 7500)
                ->where('donation.donor_name', 'Grace Hopper')
                ->where('donation.campaign_title', 'Clean Water')
                ->has('receipt.pdf_url')
                ->has('receipt.view_url'));
    }

    public function test_the_thank_you_page_rejects_an_unsigned_url(): void
    {
        $slug = $this->makeCampaign();
        $donationId = $this->tenant->run(fn () => Donation::factory()->create([
            'status' => Donation::STATUS_COMPLETED,
        ])->id);

        // No valid signature → forbidden.
        $this->get($this->url("/thank-you/{$donationId}"))->assertForbidden();
    }

    public function test_a_guest_can_donate_and_a_donor_is_created(): void
    {
        $slug = $this->makeCampaign();

        $response = $this->post($this->url("/c/{$slug}/donate"), [
            'amount' => '75',
            'frequency' => Donation::FREQUENCY_ONE_TIME,
            'is_anonymous' => false,
            'name' => 'Grace Hopper',
            'email' => 'grace@example.com',
            'message' => 'Keep it up!',
        ]);
        // A completed gift lands on the signed thank-you page.
        $response->assertRedirectContains('/thank-you/');

        $this->tenant->run(function () {
            $donor = Donor::where('email', 'grace@example.com')->first();
            $this->assertNotNull($donor);
            $this->assertSame('Grace Hopper', $donor->name);

            $donation = Donation::first();
            $this->assertSame(7500, $donation->amount);
            $this->assertSame(Donation::STATUS_COMPLETED, $donation->status);
            $this->assertSame('online', $donation->payment_method);
            $this->assertSame($donor->id, $donation->donor_id);
            $this->assertFalse($donation->is_anonymous);
        });
    }

    public function test_repeat_donor_email_is_deduplicated(): void
    {
        $slug = $this->makeCampaign();

        $payload = [
            'amount' => '10',
            'frequency' => Donation::FREQUENCY_ONE_TIME,
            'is_anonymous' => false,
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ];

        $this->post($this->url("/c/{$slug}/donate"), $payload)->assertRedirect();
        $this->post($this->url("/c/{$slug}/donate"), $payload)->assertRedirect();

        $this->tenant->run(function () {
            $this->assertSame(1, Donor::where('email', 'ada@example.com')->count());
            $this->assertSame(2, Donation::count());
        });
    }

    public function test_an_anonymous_donation_creates_no_donor(): void
    {
        $slug = $this->makeCampaign();

        $this->post($this->url("/c/{$slug}/donate"), [
            'amount' => '40',
            'frequency' => Donation::FREQUENCY_ONE_TIME,
            'is_anonymous' => true,
        ])->assertRedirect();

        $this->tenant->run(function () {
            $this->assertSame(0, Donor::count());
            $donation = Donation::first();
            $this->assertTrue($donation->is_anonymous);
            $this->assertNull($donation->donor_id);
        });
    }

    public function test_a_named_donation_requires_name_and_email(): void
    {
        $slug = $this->makeCampaign();

        $this->from($this->url("/c/{$slug}"))
            ->post($this->url("/c/{$slug}/donate"), [
                'amount' => '40',
                'frequency' => Donation::FREQUENCY_ONE_TIME,
                'is_anonymous' => false,
            ])
            ->assertSessionHasErrors(['name', 'email']);

        $this->tenant->run(fn () => $this->assertSame(0, Donation::count()));
    }

    public function test_donations_are_rejected_for_a_completed_campaign(): void
    {
        $slug = $this->makeCampaign(Campaign::STATUS_COMPLETED);

        $this->post($this->url("/c/{$slug}/donate"), [
            'amount' => '40',
            'frequency' => Donation::FREQUENCY_ONE_TIME,
            'is_anonymous' => true,
        ])->assertNotFound();
    }
}
