<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Analytics\DonorInsights;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DonorInsightsTest extends TestCase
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

    /**
     * Seed a donor with completed gifts on the given day-offsets (negative = past).
     *
     * @param  list<int>  $daysAgo
     */
    private function donorWithGifts(int $campaignId, string $name, array $daysAgo, int $amountCents): Donor
    {
        $donor = Donor::factory()->create(['name' => $name]);

        foreach ($daysAgo as $offset) {
            Donation::factory()->create([
                'campaign_id' => $campaignId,
                'donor_id' => $donor->id,
                'amount' => $amountCents,
                'status' => Donation::STATUS_COMPLETED,
                'donated_at' => now()->subDays($offset),
            ]);
        }

        return $donor;
    }

    public function test_it_flags_lapsing_and_upgrade_donors(): void
    {
        $this->tenant->run(function (): void {
            $campaign = Campaign::factory()->create();

            // Monthly-ish giver whose last gift was ~200 days ago → lapsing.
            $this->donorWithGifts($campaign->id, 'Lapsed Lucy', [260, 230, 200], 5000);

            // Loyal recent giver → upgrade candidate.
            $this->donorWithGifts($campaign->id, 'Loyal Liam', [70, 40, 10], 4000);

            // Single-gift donor → ignored (no established pattern).
            $this->donorWithGifts($campaign->id, 'One-time Ona', [15], 9000);

            $report = (new DonorInsights)->build();

            $this->assertCount(1, $report['lapsing']);
            $this->assertSame('Lapsed Lucy', $report['lapsing'][0]['name']);
            $this->assertSame(3, $report['lapsing'][0]['gifts']);
            $this->assertArrayHasKey('risk', $report['lapsing'][0]);

            $this->assertCount(1, $report['upgrades']);
            $this->assertSame('Loyal Liam', $report['upgrades'][0]['name']);
            // Suggested ask sits above the current average gift.
            $this->assertGreaterThan(
                $report['upgrades'][0]['average_gift'],
                $report['upgrades'][0]['suggested_ask'],
            );

            $this->assertSame(1, $report['summary']['lapsing_count']);
            $this->assertSame(1, $report['summary']['upgrade_count']);
        });
    }

    public function test_the_insights_page_renders_for_an_admin(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get($this->url('/donors/insights'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/donor-insights')
                ->has('insights.lapsing')
                ->has('insights.upgrades')
                ->has('insights.summary')
                ->where('aiAvailable', false));
    }
}
