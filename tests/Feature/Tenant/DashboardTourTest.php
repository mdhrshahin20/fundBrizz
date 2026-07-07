<?php

namespace Tests\Feature\Tenant;

use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTourTest extends TestCase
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

    public function test_a_new_member_has_not_completed_the_tour(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->get($this->url('/dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('tenant.tour_completed', false)
            );
    }

    public function test_completing_the_tour_persists_and_hides_it(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)
            ->post($this->url('/tour/complete'))
            ->assertRedirect();

        $this->tenant->run(function () {
            $this->assertNotNull(User::first()->tour_completed_at);
        });

        // The shared prop now reports it as done.
        $this->actingAs($owner)
            ->get($this->url('/dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('tenant.tour_completed', true)
            );
    }

    public function test_the_tour_endpoint_requires_authentication(): void
    {
        $this->post($this->url('/tour/complete'))
            ->assertRedirect();

        $this->tenant->run(function () {
            $this->assertDatabaseCount('users', 0);
        });
    }
}
