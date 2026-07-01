<?php

namespace Tests\Feature\Tenant;

use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        // Always start a test in the central context.
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $this->tenant = Tenant::create([
            'name' => 'Test Co',
            'trial_ends_at' => now()->addDays(14), // keep the subscription gate open
        ]);
        $this->tenant->domains()->create(['domain' => 'test']);
    }

    protected function tearDown(): void
    {
        // A request to a tenant subdomain may leave tenancy initialized; revert
        // so the central connection is active for cleanup and the next test.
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

    /**
     * Create a user with the given role inside the tenant database.
     */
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

    public function test_an_admin_can_invite_a_member(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->post($this->url('/members'), [
                'name' => 'New Person',
                'email' => 'new@test.com',
                'role' => RolesAndPermissions::MEMBER,
            ])
            ->assertRedirect();

        $this->tenant->run(function () {
            $user = User::where('email', 'new@test.com')->first();
            $this->assertNotNull($user);
            $this->assertTrue($user->hasRole(RolesAndPermissions::MEMBER));
        });
    }

    public function test_a_member_cannot_invite_members(): void
    {
        $member = $this->tenantUser(RolesAndPermissions::MEMBER, 'member@test.com');

        $this->actingAs($member)
            ->post($this->url('/members'), [
                'name' => 'Nope',
                'email' => 'nope@test.com',
                'role' => RolesAndPermissions::MEMBER,
            ])
            ->assertForbidden();

        $this->tenant->run(function () {
            $this->assertNull(User::where('email', 'nope@test.com')->first());
        });
    }

    public function test_an_owner_can_change_a_members_role(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@test.com');
        $member = $this->tenantUser(RolesAndPermissions::MEMBER, 'm@test.com');

        $this->actingAs($owner)
            ->patch($this->url('/members/'.$member->id), [
                'role' => RolesAndPermissions::ADMIN,
            ])
            ->assertRedirect();

        $this->tenant->run(function () use ($member) {
            $this->assertTrue(
                User::find($member->id)->hasRole(RolesAndPermissions::ADMIN)
            );
        });
    }

    public function test_the_owner_cannot_be_modified(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@test.com');
        $otherOwner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner2@test.com');

        $this->actingAs($owner)
            ->from($this->url('/members'))
            ->patch($this->url('/members/'.$otherOwner->id), [
                'role' => RolesAndPermissions::MEMBER,
            ])
            ->assertSessionHasErrors('member');
    }

    public function test_a_user_cannot_remove_themselves(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@test.com');

        $this->actingAs($owner)
            ->from($this->url('/members'))
            ->delete($this->url('/members/'.$owner->id))
            ->assertSessionHasErrors('member');

        $this->tenant->run(function () use ($owner) {
            $this->assertNotNull(User::find($owner->id));
        });
    }

    public function test_an_admin_can_remove_a_member(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');
        $member = $this->tenantUser(RolesAndPermissions::MEMBER, 'm@test.com');

        $this->actingAs($admin)
            ->delete($this->url('/members/'.$member->id))
            ->assertRedirect();

        $this->tenant->run(function () use ($member) {
            $this->assertNull(User::find($member->id));
        });
    }
}
