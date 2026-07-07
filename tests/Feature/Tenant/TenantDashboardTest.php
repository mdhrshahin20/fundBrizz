<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\PaymentGateway;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TenantDashboardTest extends TestCase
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
            'name' => 'Dash Co',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'dash']);
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    public function test_the_dashboard_reports_tenant_scoped_fundraising_metrics(): void
    {
        $owner = $this->tenant->run(function () {
            $donor = Donor::factory()->create();
            $campaign = Campaign::factory()->active()->create(['goal_amount' => 100000]);

            Donation::factory()->count(2)->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'amount' => 25000,
                'status' => Donation::STATUS_COMPLETED,
                'donated_at' => now(),
            ]);
            // A pending donation should not count toward the raised total.
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'amount' => 99999,
                'status' => Donation::STATUS_PENDING,
                'donated_at' => now(),
            ]);

            $user = User::create([
                'name' => 'Owner',
                'email' => 'owner@dash.test',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::OWNER);

            return $user;
        });

        $this->actingAs($owner)
            ->get('http://dash.'.Tenant::centralDomain().'/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/dashboard')
                ->where('totals.campaigns', 1)
                ->where('totals.active_campaigns', 1)
                ->where('totals.donors', 1)
                ->where('totals.lifetime_raised', 50000)
                ->where('totals.members', 1)
                // KPIs cover the last 30 days; the pending gift is excluded.
                ->where('kpis.raised.value', 50000)
                ->where('kpis.donations.value', 2)
                ->where('kpis.donors.value', 1)
                ->has('topCampaigns', 1)
                ->has('recentDonations', 2)
                ->has('series')
                // No payment method connected yet → not ready.
                ->where('paymentReadiness.ready', false)
            );
    }

    public function test_the_dashboard_reports_payment_ready_once_a_gateway_is_connected(): void
    {
        $owner = $this->tenant->run(function () {
            PaymentGateway::create([
                'mode' => PaymentGateway::MODE_PAYPAL,
                'paypal_client_id' => 'client-id',
                'paypal_secret' => 'secret',
                'paypal_environment' => 'sandbox',
                'is_active' => true,
            ]);

            $user = User::create([
                'name' => 'Owner',
                'email' => 'owner@dash.test',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::OWNER);

            return $user;
        });

        $this->actingAs($owner)
            ->get('http://dash.'.Tenant::centralDomain().'/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('paymentReadiness.ready', true)
                ->where('paymentReadiness.method', 'paypal')
            );
    }
}
