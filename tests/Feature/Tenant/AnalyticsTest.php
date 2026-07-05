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
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AnalyticsTest extends TestCase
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
            'name' => 'Analytics Co',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'analytics']);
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
        return 'http://analytics.'.Tenant::centralDomain().$path;
    }

    private function owner(): User
    {
        return $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Owner User',
                'email' => 'owner@analytics.test',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::OWNER);

            return $user;
        });
    }

    public function test_the_analytics_page_reports_metrics_and_prior_period_change(): void
    {
        $owner = $this->owner();

        $this->tenant->run(function () {
            $campaign = Campaign::factory()->create(['title' => 'Clean Water']);
            $donor = Donor::factory()->create();

            // Current period (within the default last-30-days window).
            Donation::factory()->count(2)->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'amount' => 5000,
                'status' => Donation::STATUS_COMPLETED,
                'frequency' => Donation::FREQUENCY_ONE_TIME,
                'donated_at' => now()->subDays(3),
            ]);

            // Prior period (31-60 days ago) — one $50 gift, so raised doubled.
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'amount' => 5000,
                'status' => Donation::STATUS_COMPLETED,
                'frequency' => Donation::FREQUENCY_MONTHLY,
                'donated_at' => now()->subDays(40),
            ]);
        });

        $this->actingAs($owner)
            ->get($this->url('/analytics'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/analytics')
                ->where('stats.raised.value', 10000)
                ->where('stats.raised.previous', 5000)
                ->where('stats.raised.change', 100)
                ->where('stats.donations.value', 2)
                ->where('channels.one_time.raised', 10000)
                ->has('series')
                ->has('topCampaigns', 1)
                ->where('topCampaigns.0.title', 'Clean Water')
                ->has('recent', 2)
            );
    }

    public function test_change_is_null_when_there_is_no_prior_baseline(): void
    {
        $owner = $this->owner();

        $this->tenant->run(function () {
            Donation::factory()->create([
                'campaign_id' => Campaign::factory()->create()->id,
                'amount' => 2500,
                'status' => Donation::STATUS_COMPLETED,
                'donated_at' => now()->subDay(),
            ]);
        });

        $this->actingAs($owner)
            ->get($this->url('/analytics'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.raised.value', 2500)
                ->where('stats.raised.previous', 0)
                ->where('stats.raised.change', null)
            );
    }

    public function test_a_member_without_donation_access_cannot_view_analytics(): void
    {
        $member = $this->tenant->run(function () {
            $user = User::create([
                'name' => 'No Access',
                'email' => 'noaccess@analytics.test',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            // A bare user with no roles has no donations.view permission.

            return $user;
        });

        $this->actingAs($member)
            ->get($this->url('/analytics'))
            ->assertForbidden();
    }
}
