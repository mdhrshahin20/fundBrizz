<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\CampaignVisit;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InsightsAnalyticsTest extends TestCase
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
            'name' => 'Metrics Org',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'metrics']);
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
        return 'http://metrics.'.Tenant::centralDomain().$path;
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

    public function test_the_funnel_reflects_visits_and_donations(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@metrics.com');

        $this->tenant->run(function (): void {
            $campaign = Campaign::factory()->create();
            $donor = Donor::factory()->create();

            for ($i = 0; $i < 3; $i++) {
                CampaignVisit::create([
                    'campaign_id' => $campaign->id,
                    'visited_at' => now()->subDays($i),
                ]);
            }

            Donation::factory()->count(2)->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'status' => Donation::STATUS_COMPLETED,
                'donated_at' => now(),
            ]);
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'status' => Donation::STATUS_PENDING,
            ]);
        });

        $this->actingAs($admin)
            ->get($this->url('/insights'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/insights')
                ->where('report.funnel.visits', 3)
                ->where('report.funnel.started', 3)
                ->where('report.funnel.completed', 2)
                ->has('report.forecast.forecast', 3)
                ->has('report.cohorts'));
    }

    public function test_revenue_is_grouped_by_traffic_source(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@metrics.com');

        $this->tenant->run(function (): void {
            $campaign = Campaign::factory()->create();
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'status' => Donation::STATUS_COMPLETED,
                'donated_at' => now(),
                'amount' => 10000,
                'utm_source' => 'google',
            ]);
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'status' => Donation::STATUS_COMPLETED,
                'donated_at' => now(),
                'amount' => 5000,
                'utm_source' => null,
                'referrer_host' => null,
            ]);
        });

        $this->actingAs($admin)
            ->get($this->url('/insights'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('report.sources.0.source', 'google')
                ->where('report.sources.0.revenue', 10000)
                ->where('report.sources.1.source', 'Direct'));
    }

    public function test_a_share_link_can_be_enabled_and_viewed_publicly(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@metrics.com');

        $this->actingAs($admin)
            ->post($this->url('/insights/share'), ['action' => 'enable'])
            ->assertRedirect();

        $token = Tenant::find($this->tenant->getKey())?->getAttribute('insights_share_token');
        $this->assertNotEmpty($token);

        // Public, no auth.
        $this->get($this->url('/insights/'.$token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('public/insights'));

        // A wrong token is not found.
        $this->get($this->url('/insights/ins_wrongtoken'))->assertNotFound();
    }

    public function test_disabling_the_share_link_makes_it_inaccessible(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@metrics.com');

        $this->actingAs($admin)->post($this->url('/insights/share'), ['action' => 'enable']);
        $token = Tenant::find($this->tenant->getKey())?->getAttribute('insights_share_token');

        $this->actingAs($admin)
            ->post($this->url('/insights/share'), ['action' => 'disable'])
            ->assertRedirect();

        $this->get($this->url('/insights/'.$token))->assertNotFound();
    }

    public function test_sharing_requires_settings_manage(): void
    {
        $viewer = $this->tenantUser(null, 'viewer@metrics.com');

        $this->actingAs($viewer)
            ->post($this->url('/insights/share'), ['action' => 'enable'])
            ->assertForbidden();
    }

    public function test_insights_require_donations_view(): void
    {
        $viewer = $this->tenantUser(null, 'noview@metrics.com');

        $this->actingAs($viewer)
            ->get($this->url('/insights'))
            ->assertForbidden();
    }
}
