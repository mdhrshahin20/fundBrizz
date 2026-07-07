<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\PaymentGateway;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GettingStartedTest extends TestCase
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
            'onboarded_at' => now()->toIso8601String(),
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

    private function owner(): User
    {
        return $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Owner',
                'email' => 'owner@test.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::OWNER);

            return $user;
        });
    }

    public function test_a_fresh_workspace_shows_only_workspace_created_done(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->get($this->url('/getting-started'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/getting-started')
                ->where('checklist.total', 7)
                ->where('checklist.completed', 1) // only "Workspace created"
                ->where('checklist.done', false)
                ->where('checklist.percent', 14)
            );
    }

    public function test_completing_every_step_marks_the_workspace_ready(): void
    {
        // Branding, payment, campaign, team, domain, AI (org_type) all satisfied.
        $this->tenant->forceFill([
            'primary_color' => '#123456',
            'org_type' => 'charity',
            'custom_domain' => 'donate.hope.test',
            'custom_domain_verified_at' => now()->toIso8601String(),
        ])->save();
        $this->tenant->domains()->create(['domain' => 'donate.hope.test']);

        $owner = $this->owner();

        $this->tenant->run(function () {
            PaymentGateway::create([
                'mode' => PaymentGateway::MODE_PAYPAL,
                'paypal_client_id' => 'client',
                'paypal_secret' => 'secret',
                'paypal_environment' => 'sandbox',
                'is_active' => true,
            ]);
            Campaign::factory()->create(['status' => Campaign::STATUS_ACTIVE]);
            // A second user = a teammate was invited.
            User::create([
                'name' => 'Teammate',
                'email' => 'teammate@test.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ])->assignRole(RolesAndPermissions::MEMBER);
        });

        $this->actingAs($owner)
            ->get($this->url('/getting-started'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('checklist.completed', 7)
                ->where('checklist.done', true)
                ->where('checklist.percent', 100)
            );
    }

    public function test_the_dashboard_carries_the_setup_summary(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->get($this->url('/dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('setup.done', false)
                ->has('setup.items', 7)
            );
    }
}
