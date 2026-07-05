<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\DonorSegment;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DonorCrmDepthTest extends TestCase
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
            'name' => 'CRM Co',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'crm']);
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
        return 'http://crm.'.Tenant::centralDomain().$path;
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

    public function test_a_donor_can_be_created_with_tags(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@crm.test');

        $this->actingAs($admin)
            ->post($this->url('/donors'), [
                'name' => 'Jane',
                'email' => 'jane@example.com',
                'tags' => ['major-donor', 'monthly', 'major-donor'],
            ])
            ->assertRedirect();

        $this->tenant->run(function () {
            $donor = Donor::where('email', 'jane@example.com')->first();
            // Duplicates are stripped by the request normalization.
            $this->assertSame(['major-donor', 'monthly'], $donor->tags);
        });
    }

    public function test_donors_can_be_filtered_by_tag(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@crm.test');

        $this->tenant->run(function () {
            Donor::factory()->create(['name' => 'VIP', 'tags' => ['vip']]);
            Donor::factory()->create(['name' => 'Regular', 'tags' => []]);
        });

        $this->actingAs($admin)
            ->get($this->url('/donors?tag=vip'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/donors/index')
                ->where('activeTag', 'vip')
                ->has('donors.data', 1)
                ->where('donors.data.0.name', 'VIP')
            );
    }

    public function test_importing_donors_creates_new_and_updates_by_email(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@crm.test');

        $this->tenant->run(fn () => Donor::factory()->create([
            'name' => 'Old Name',
            'email' => 'existing@example.com',
        ]));

        $this->actingAs($admin)
            ->post($this->url('/donors/import'), [
                'rows' => [
                    ['name' => 'Updated Name', 'email' => 'existing@example.com', 'phone' => '555'],
                    ['name' => 'Brand New', 'email' => 'new@example.com', 'phone' => ''],
                ],
            ])
            ->assertRedirect($this->url('/donors'));

        $this->tenant->run(function () {
            $this->assertSame(2, Donor::count());
            $this->assertSame('Updated Name', Donor::where('email', 'existing@example.com')->value('name'));
            $this->assertNotNull(Donor::where('email', 'new@example.com')->first());
        });
    }

    public function test_exporting_donors_returns_a_csv(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@crm.test');

        $this->tenant->run(fn () => Donor::factory()->create(['name' => 'Exported Person']));

        $response = $this->actingAs($admin)->get($this->url('/donors/export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('Exported Person', $response->streamedContent());
    }

    public function test_a_member_cannot_import_donors(): void
    {
        $member = $this->tenantUser(RolesAndPermissions::MEMBER, 'member@crm.test');

        $this->actingAs($member)
            ->post($this->url('/donors/import'), [
                'rows' => [['name' => 'Nope']],
            ])
            ->assertForbidden();
    }

    public function test_major_and_recurring_donors_are_flagged(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@crm.test');

        $this->tenant->run(function () {
            $campaign = Campaign::factory()->create();

            $big = Donor::factory()->create(['name' => 'Big']);
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $big->id,
                'amount' => 60000,
                'status' => Donation::STATUS_COMPLETED,
                'frequency' => Donation::FREQUENCY_ONE_TIME,
            ]);

            $monthly = Donor::factory()->create(['name' => 'Monthly']);
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $monthly->id,
                'amount' => 1000,
                'status' => Donation::STATUS_COMPLETED,
                'frequency' => Donation::FREQUENCY_MONTHLY,
            ]);
        });

        $this->actingAs($admin)
            ->get($this->url('/donors'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('donors.data.0.name', 'Big')
                ->where('donors.data.0.is_major', true)
                ->where('donors.data.1.name', 'Monthly')
                ->where('donors.data.1.is_recurring', true)
            );
    }

    public function test_a_saved_segment_filters_by_minimum_lifetime_value(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@crm.test');

        $this->tenant->run(function () {
            $campaign = Campaign::factory()->create();

            $rich = Donor::factory()->create(['name' => 'Rich']);
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $rich->id,
                'amount' => 100000,
                'status' => Donation::STATUS_COMPLETED,
            ]);

            $small = Donor::factory()->create(['name' => 'Small']);
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $small->id,
                'amount' => 1000,
                'status' => Donation::STATUS_COMPLETED,
            ]);
        });

        $this->actingAs($admin)
            ->post($this->url('/donor-segments'), [
                'name' => 'Big givers',
                'min_value' => '500',
            ])
            ->assertRedirect();

        $segmentId = $this->tenant->run(fn () => DonorSegment::first()->id);

        $this->actingAs($admin)
            ->get($this->url("/donors?segment={$segmentId}"))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('activeSegment', $segmentId)
                ->has('donors.data', 1)
                ->where('donors.data.0.name', 'Rich')
            );
    }
}
