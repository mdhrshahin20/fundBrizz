<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\CampaignVisit;
use App\Models\Donation;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Advanced campaign SEO, per-campaign analytics + marketing traffic sources,
 * and the public campaigns directory.
 */
class CampaignSeoAnalyticsTest extends TestCase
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

    private function admin(): User
    {
        return $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Admin',
                'email' => 'admin@test.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::ADMIN);

            return $user;
        });
    }

    public function test_a_campaign_stores_and_exposes_seo_meta(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post($this->url('/campaigns'), [
                'title' => 'Clean Water',
                'goal_amount' => 1000,
                'currency' => 'USD',
                'status' => 'active',
                'meta_title' => 'Give clean water today',
                'meta_description' => 'Your gift funds wells for five villages.',
            ])
            ->assertRedirect();

        $campaign = $this->tenant->run(fn () => Campaign::firstWhere('title', 'Clean Water'));
        $this->assertSame('Give clean water today', $campaign->meta_title);

        // The public page renders the SEO override, not the raw title.
        $this->get($this->url('/c/'.$campaign->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/campaign')
                ->where('seo.title', 'Give clean water today · Test Co')
                ->where('seo.description', 'Your gift funds wells for five villages.')
                ->where('seo.canonical', 'http://test.'.Tenant::centralDomain().'/c/'.$campaign->slug));
    }

    public function test_viewing_a_public_campaign_records_a_visit_with_its_source(): void
    {
        $campaign = $this->tenant->run(fn () => Campaign::factory()->active()->create());

        $this->get(
            $this->url('/c/'.$campaign->slug.'?utm_source=newsletter&utm_medium=email&utm_campaign=spring'),
            ['referer' => 'https://facebook.com/some/post'],
        )->assertOk();

        $this->tenant->run(function () use ($campaign) {
            $visit = CampaignVisit::firstWhere('campaign_id', $campaign->id);
            $this->assertNotNull($visit);
            $this->assertSame('facebook.com', $visit->referrer_host);
            $this->assertSame('newsletter', $visit->utm_source);
            $this->assertSame('email', $visit->utm_medium);
            $this->assertSame('spring', $visit->utm_campaign);
        });
    }

    public function test_the_analytics_page_reports_kpis_and_traffic_sources(): void
    {
        $admin = $this->admin();

        $campaign = $this->tenant->run(function () {
            $campaign = Campaign::factory()->active()->create(['goal_amount' => 100000]);

            Donation::factory()->count(3)->for($campaign)->create([
                'amount' => 10000,
                'status' => Donation::STATUS_COMPLETED,
                'donated_at' => now(),
            ]);

            // 10 visits, 6 from google / cpc (the majority), 4 direct.
            foreach (range(1, 10) as $i) {
                CampaignVisit::create([
                    'campaign_id' => $campaign->id,
                    'referrer_host' => $i <= 6 ? 'google.com' : null,
                    'utm_source' => $i <= 6 ? 'google' : null,
                    'utm_medium' => $i <= 6 ? 'cpc' : null,
                    'utm_campaign' => null,
                    'visited_at' => now()->subDays($i % 5),
                ]);
            }

            return $campaign;
        });

        $this->actingAs($admin)
            ->get($this->url('/campaigns/'.$campaign->id.'/analytics'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/campaigns/analytics')
                ->where('kpis.raised', 30000)
                ->where('kpis.donations', 3)
                ->where('kpis.views', 10)
                ->where('kpis.conversion_rate', 30)
                ->has('series', 30)
                ->where('sources.referrers.0.label', 'google.com')
                ->where('sources.referrers.0.count', 6)
                ->has('sources.utm_source'));
    }

    public function test_a_donation_is_attributed_to_its_first_touch_source(): void
    {
        $campaign = $this->tenant->run(fn () => Campaign::factory()->active()->create());

        // Land on the campaign from a UTM-tagged newsletter link (captures source).
        $this->get(
            $this->url('/c/'.$campaign->slug.'?utm_source=newsletter&utm_medium=email&utm_campaign=spring'),
            ['referer' => 'https://mail.example.com/x'],
        )->assertOk();

        // Donate later in the same session (demo mode completes instantly).
        $this->post($this->url('/c/'.$campaign->slug.'/donate'), [
            'amount' => 50,
            'frequency' => Donation::FREQUENCY_ONE_TIME,
            'name' => 'Grace',
            'email' => 'grace@example.com',
        ])->assertRedirect();

        $this->tenant->run(function () use ($campaign) {
            $donation = Donation::firstWhere('campaign_id', $campaign->id);
            $this->assertNotNull($donation);
            $this->assertSame('newsletter', $donation->utm_source);
            $this->assertSame('email', $donation->utm_medium);
            $this->assertSame('spring', $donation->utm_campaign);
            $this->assertSame('mail.example.com', $donation->referrer_host);
        });
    }

    public function test_analytics_attributes_conversions_and_revenue_by_source(): void
    {
        $admin = $this->admin();

        $campaign = $this->tenant->run(function () {
            $campaign = Campaign::factory()->active()->create();

            Donation::factory()->count(2)->for($campaign)->create([
                'amount' => 20000,
                'status' => Donation::STATUS_COMPLETED,
                'donated_at' => now(),
                'utm_source' => 'google',
            ]);
            Donation::factory()->for($campaign)->create([
                'amount' => 5000,
                'status' => Donation::STATUS_COMPLETED,
                'donated_at' => now(),
                'utm_source' => null, // Direct
            ]);

            return $campaign;
        });

        $this->actingAs($admin)
            ->get($this->url('/campaigns/'.$campaign->id.'/analytics'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('attribution.0.label', 'google')
                ->where('attribution.0.conversions', 2)
                ->where('attribution.0.revenue', 40000)
                ->where('attribution.1.label', 'Direct'));
    }

    public function test_the_public_directory_lists_active_and_completed_campaigns(): void
    {
        $this->tenant->run(function () {
            Campaign::factory()->active()->create(['title' => 'Live']);
            Campaign::factory()->create(['title' => 'Draft', 'status' => Campaign::STATUS_DRAFT]);
            Campaign::factory()->create(['title' => 'Done', 'status' => Campaign::STATUS_COMPLETED]);
        });

        $this->get($this->url('/c'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/campaigns')
                ->has('campaigns', 2));
    }
}
