<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TenantHomeTest extends TestCase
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

    private function url(string $path = '/'): string
    {
        return 'http://hope.'.Tenant::centralDomain().$path;
    }

    public function test_a_guest_sees_the_public_tenant_home_page(): void
    {
        $this->tenant->run(fn () => Campaign::factory()->create([
            'title' => 'Clean Water',
            'status' => Campaign::STATUS_ACTIVE,
        ]));

        $this->get($this->url('/'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/home')
                ->where('tenant.name', 'Hope Foundation')
                ->has('campaigns', 1)
                ->has('stats.raised')
                ->where('campaigns.0.title', 'Clean Water'));
    }

    public function test_an_authenticated_member_can_also_view_the_home_page(): void
    {
        $user = $this->tenant->run(function () {
            $u = User::create([
                'name' => 'Owner',
                'email' => 'owner@test.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $u->assignRole(RolesAndPermissions::OWNER);

            return $u;
        });

        $this->actingAs($user)
            ->get($this->url('/'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/home')
                ->where('tenant.name', 'Hope Foundation'));
    }
}
