<?php

namespace Tests\Feature\Tenant;

use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $this->seed(PlanSeeder::class);

        $this->tenant = Tenant::create([
            'name' => 'Billing Co',
            'owner_email' => 'owner@test.com',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'billing']);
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
        return 'http://billing.'.Tenant::centralDomain().$path;
    }

    private function tenantUser(string $role): User
    {
        return $this->tenant->run(function () use ($role) {
            $user = User::create([
                'name' => $role,
                'email' => strtolower($role).'@test.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole($role);

            return $user;
        });
    }

    public function test_the_billing_page_lists_plans_for_the_owner(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER);

        $this->actingAs($owner)
            ->get($this->url('/billing'))
            ->assertOk();
    }

    public function test_a_member_without_billing_access_is_forbidden(): void
    {
        $member = $this->tenantUser(RolesAndPermissions::MEMBER);

        $this->actingAs($member)
            ->get($this->url('/billing'))
            ->assertForbidden();
    }

    public function test_the_app_is_accessible_during_the_trial(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER);

        $this->actingAs($owner)
            ->get($this->url('/dashboard'))
            ->assertOk();
    }

    public function test_the_app_is_gated_once_the_trial_ends(): void
    {
        $this->tenant->update(['trial_ends_at' => now()->subDay()]);
        $owner = $this->tenantUser(RolesAndPermissions::OWNER);

        $this->actingAs($owner)
            ->get($this->url('/dashboard'))
            ->assertRedirect($this->url('/billing'));
    }
}
