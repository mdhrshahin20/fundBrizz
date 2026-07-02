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

class DonorManagementTest extends TestCase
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

    public function test_an_admin_can_create_a_donor(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->post($this->url('/donors'), [
                'name' => 'Jane Doe',
                'email' => 'jane@example.com',
                'phone' => '555-1234',
                'notes' => 'Major donor',
            ])
            ->assertRedirect();

        $this->tenant->run(function () {
            $donor = Donor::where('email', 'jane@example.com')->first();
            $this->assertNotNull($donor);
            $this->assertSame('Jane Doe', $donor->name);
        });
    }

    public function test_a_member_can_view_but_not_create_donors(): void
    {
        $member = $this->tenantUser(RolesAndPermissions::MEMBER, 'member@test.com');

        $this->actingAs($member)->get($this->url('/donors'))->assertOk();

        $this->actingAs($member)
            ->post($this->url('/donors'), ['name' => 'Nope'])
            ->assertForbidden();

        $this->tenant->run(fn () => $this->assertSame(0, Donor::count()));
    }

    public function test_the_donor_detail_page_shows_lifetime_value_from_completed_donations(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $donorId = $this->tenant->run(function () {
            $donor = Donor::factory()->create(['name' => 'Big Giver']);
            $campaign = Campaign::factory()->create();

            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'amount' => 30000,
                'status' => Donation::STATUS_COMPLETED,
            ]);
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'amount' => 5000,
                'status' => Donation::STATUS_PENDING, // excluded
            ]);

            return $donor->id;
        });

        $this->actingAs($admin)
            ->get($this->url("/donors/{$donorId}"))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/donors/show')
                ->where('donor.lifetime_value', 30000)
                ->where('donor.donations_count', 2)
                ->has('donations', 2)
            );
    }

    public function test_an_admin_can_delete_a_donor(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $donorId = $this->tenant->run(fn () => Donor::factory()->create()->id);

        $this->actingAs($admin)
            ->delete($this->url("/donors/{$donorId}"))
            ->assertRedirect($this->url('/donors'));

        $this->tenant->run(fn () => $this->assertNull(Donor::find($donorId)));
    }
}
