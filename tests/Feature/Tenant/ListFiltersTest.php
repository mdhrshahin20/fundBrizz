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

/**
 * Advanced filtering, sorting and stats on the campaign, donation and donor lists.
 */
class ListFiltersTest extends TestCase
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

    public function test_campaigns_can_be_filtered_by_search_and_status(): void
    {
        $admin = $this->admin();

        $this->tenant->run(function () {
            Campaign::factory()->create(['title' => 'Clean Water Fund', 'status' => Campaign::STATUS_ACTIVE]);
            Campaign::factory()->create(['title' => 'Winter Coats', 'status' => Campaign::STATUS_DRAFT]);
        });

        $this->actingAs($admin)
            ->get($this->url('/campaigns?search=water'))
            ->assertInertia(fn ($page) => $page
                ->component('tenant/campaigns/index')
                ->has('campaigns', 1)
                ->where('campaigns.0.title', 'Clean Water Fund')
                ->where('filters.search', 'water'));

        $this->actingAs($admin)
            ->get($this->url('/campaigns?status=draft'))
            ->assertInertia(fn ($page) => $page
                ->has('campaigns', 1)
                ->where('campaigns.0.title', 'Winter Coats'));
    }

    public function test_donations_can_be_filtered_by_status_amount_and_stats_follow(): void
    {
        $admin = $this->admin();

        $this->tenant->run(function () {
            $campaign = Campaign::factory()->create();
            Donation::factory()->for($campaign)->create([
                'amount' => 5000,
                'status' => Donation::STATUS_COMPLETED,
            ]);
            Donation::factory()->for($campaign)->create([
                'amount' => 20000,
                'status' => Donation::STATUS_COMPLETED,
            ]);
            Donation::factory()->for($campaign)->create([
                'amount' => 9999,
                'status' => Donation::STATUS_PENDING,
            ]);
        });

        // Amount floor of $100 keeps only the $200 completed gift.
        $this->actingAs($admin)
            ->get($this->url('/donations?min=100'))
            ->assertInertia(fn ($page) => $page
                ->component('tenant/donations/index')
                ->has('donations.data', 1)
                ->where('donations.data.0.amount', 20000)
                ->where('totals.raised', 20000)
                ->where('totals.count', 1));

        // Status filter narrows to the single pending gift.
        $this->actingAs($admin)
            ->get($this->url('/donations?status=pending'))
            ->assertInertia(fn ($page) => $page
                ->has('donations.data', 1)
                ->where('donations.data.0.status', 'pending')
                ->where('totals.raised', 0));
    }

    public function test_donations_can_be_sorted_by_amount(): void
    {
        $admin = $this->admin();

        $this->tenant->run(function () {
            $campaign = Campaign::factory()->create();
            Donation::factory()->for($campaign)->create(['amount' => 5000, 'status' => Donation::STATUS_COMPLETED]);
            Donation::factory()->for($campaign)->create(['amount' => 30000, 'status' => Donation::STATUS_COMPLETED]);
        });

        $this->actingAs($admin)
            ->get($this->url('/donations?sort=amount_high'))
            ->assertInertia(fn ($page) => $page
                ->where('donations.data.0.amount', 30000)
                ->where('donations.data.1.amount', 5000));
    }

    public function test_donors_can_be_filtered_by_search_and_major_type(): void
    {
        $admin = $this->admin();

        $this->tenant->run(function () {
            $campaign = Campaign::factory()->create();

            $whale = Donor::factory()->create(['name' => 'Grace Whale', 'email' => 'grace@example.com']);
            Donation::factory()->for($campaign)->for($whale)->create([
                'amount' => Donor::MAJOR_DONOR_CENTS + 100,
                'status' => Donation::STATUS_COMPLETED,
            ]);

            $minnow = Donor::factory()->create(['name' => 'Sam Minnow', 'email' => 'sam@example.com']);
            Donation::factory()->for($campaign)->for($minnow)->create([
                'amount' => 2500,
                'status' => Donation::STATUS_COMPLETED,
            ]);
        });

        // Search matches the donor name.
        $this->actingAs($admin)
            ->get($this->url('/donors?search=minnow'))
            ->assertInertia(fn ($page) => $page
                ->component('tenant/donors/index')
                ->has('donors.data', 1)
                ->where('donors.data.0.name', 'Sam Minnow'));

        // Major-donor type keeps only the whale; stats report both donors overall.
        $this->actingAs($admin)
            ->get($this->url('/donors?type=major'))
            ->assertInertia(fn ($page) => $page
                ->has('donors.data', 1)
                ->where('donors.data.0.name', 'Grace Whale')
                ->where('stats.total', 2)
                ->where('stats.major', 1));
    }
}
