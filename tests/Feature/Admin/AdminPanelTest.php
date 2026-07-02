<?php

namespace Tests\Feature\Admin;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->is_super_admin = true;
        $user->save();

        return $user;
    }

    public function test_a_regular_central_user_cannot_access_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_a_super_admin_can_access_the_admin_panel(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/admin')
            ->assertOk();
    }

    public function test_a_super_admin_is_redirected_from_the_central_dashboard_to_the_admin_panel(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/dashboard')
            ->assertRedirect('/admin');
    }

    public function test_a_regular_central_user_still_sees_the_central_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_a_super_admin_can_suspend_and_reactivate_a_tenant(): void
    {
        $admin = $this->superAdmin();
        $tenant = Tenant::create(['name' => 'Acme', 'trial_ends_at' => now()->addDays(7)]);
        $tenant->domains()->create(['domain' => 'acme']);

        $this->actingAs($admin)
            ->post("/admin/tenants/{$tenant->id}/suspend")
            ->assertRedirect();
        $this->assertTrue($tenant->fresh()->isSuspended());

        $this->actingAs($admin)
            ->post("/admin/tenants/{$tenant->id}/unsuspend")
            ->assertRedirect();
        $this->assertFalse($tenant->fresh()->isSuspended());
    }

    public function test_a_suspended_workspace_is_blocked_for_its_users(): void
    {
        $tenant = Tenant::create([
            'name' => 'Acme',
            'trial_ends_at' => now()->addDays(7),
            'suspended_at' => now(),
        ]);
        $tenant->domains()->create(['domain' => 'acme']);

        $user = $tenant->run(fn () => User::create([
            'name' => 'Owner',
            'email' => 'owner@test.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]));

        $this->actingAs($user)
            ->get('http://acme.'.Tenant::centralDomain().'/dashboard')
            ->assertForbidden();
    }
}
