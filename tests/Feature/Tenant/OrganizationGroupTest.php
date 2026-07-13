<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\EnterpriseAccount;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlanFeatures;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrganizationGroupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (tenancy()->initialized) {
            tenancy()->end();
        }
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    private function plan(bool $multiWorkspace): Plan
    {
        return Plan::create([
            'id' => 'grp-plan-'.($multiWorkspace ? 'on' : 'off'),
            'name' => 'Group Plan',
            'price' => 1000,
            'entitlements' => ['flags' => [PlanFeatures::MULTI_WORKSPACE => $multiWorkspace]],
        ]);
    }

    private function makeTenant(string $subdomain, ?int $accountId, ?string $planId): Tenant
    {
        $tenant = Tenant::create([
            'name' => ucfirst($subdomain),
            'plan_id' => $planId,
            'enterprise_account_id' => $accountId,
            'trial_ends_at' => now()->addDays(14),
        ]);
        $tenant->domains()->create(['domain' => $subdomain]);

        return $tenant;
    }

    private function admin(Tenant $tenant): User
    {
        return $tenant->run(function () {
            $user = User::create([
                'name' => 'Admin',
                'email' => 'admin@'.Str::random(6).'.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::ADMIN);

            return $user;
        });
    }

    private function url(string $host, string $path): string
    {
        return 'http://'.$host.'.'.Tenant::centralDomain().$path;
    }

    public function test_it_aggregates_metrics_across_grouped_workspaces(): void
    {
        $account = EnterpriseAccount::create(['name' => 'Big Group']);
        $plan = $this->plan(true);

        $hub = $this->makeTenant('hub', $account->id, $plan->id);
        $branch = $this->makeTenant('branch', $account->id, $plan->id);

        // Seed some real fundraising data into each workspace.
        $hub->run(function (): void {
            $campaign = Campaign::factory()->create(['status' => Campaign::STATUS_ACTIVE]);
            $donor = Donor::factory()->create();
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'amount' => 10000,
                'status' => Donation::STATUS_COMPLETED,
            ]);
        });
        $branch->run(function (): void {
            $campaign = Campaign::factory()->create(['status' => Campaign::STATUS_ACTIVE]);
            $donor = Donor::factory()->create();
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'amount' => 25000,
                'status' => Donation::STATUS_COMPLETED,
            ]);
        });

        $admin = $this->admin($hub);

        $this->actingAs($admin)
            ->get($this->url('hub', '/organizations'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/organizations')
                ->where('planAllows', true)
                ->where('inGroup', true)
                ->where('overview.totals.workspaces', 2)
                ->where('overview.totals.donors', 2)
                ->where('overview.totals.raised', 35000)
                ->where('overview.totals.campaigns', 2));
    }

    public function test_the_console_is_gated_without_the_plan(): void
    {
        $account = EnterpriseAccount::create(['name' => 'Big Group']);
        $plan = $this->plan(false);

        $hub = $this->makeTenant('hub', $account->id, $plan->id);
        $this->makeTenant('branch', $account->id, $plan->id);
        $admin = $this->admin($hub);

        $this->actingAs($admin)
            ->get($this->url('hub', '/organizations'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/organizations')
                ->where('planAllows', false)
                ->where('inGroup', true)
                ->where('overview.totals.workspaces', 0)); // hidden behind the gate
    }

    public function test_a_standalone_workspace_shows_the_empty_state(): void
    {
        $plan = $this->plan(true);
        $solo = $this->makeTenant('solo', null, $plan->id);
        $admin = $this->admin($solo);

        $this->actingAs($admin)
            ->get($this->url('solo', '/organizations'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/organizations')
                ->where('inGroup', false)
                ->where('overview.totals.workspaces', 0));
    }
}
