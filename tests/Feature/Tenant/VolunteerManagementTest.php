<?php

namespace Tests\Feature\Tenant;

use App\Models\Tenant;
use App\Models\User;
use App\Models\Volunteer;
use App\Models\VolunteerHour;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VolunteerManagementTest extends TestCase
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
            'name' => 'Helping Hands',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'help']);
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
        return 'http://help.'.Tenant::centralDomain().$path;
    }

    private function tenantUser(?string $role, string $email): User
    {
        return $this->tenant->run(function () use ($role, $email) {
            $user = User::create([
                'name' => 'User',
                'email' => $email,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            if ($role !== null) {
                $user->assignRole($role);
            }

            return $user;
        });
    }

    public function test_a_supporter_can_sign_up_to_volunteer(): void
    {
        $this->post($this->url('/volunteer'), [
            'name' => 'Sam Rivera',
            'email' => 'sam@example.com',
            'phone' => '555-1234',
            'skills' => ['Driving', 'Admin'],
            'availability' => ['Weekends'],
            'message' => 'Happy to help!',
        ])->assertRedirect();

        $this->tenant->run(function (): void {
            $volunteer = Volunteer::first();
            $this->assertNotNull($volunteer);
            $this->assertSame('Sam Rivera', $volunteer->name);
            $this->assertSame(Volunteer::STATUS_PENDING, $volunteer->status);
            $this->assertEqualsCanonicalizing(['Driving', 'Admin'], $volunteer->skills);
            $this->assertSame(['Weekends'], $volunteer->availability);
        });
    }

    public function test_signup_rejects_an_invalid_availability_option(): void
    {
        $this->post($this->url('/volunteer'), [
            'name' => 'Sam',
            'email' => 'sam@example.com',
            'availability' => ['Whenever'],
        ])->assertSessionHasErrors('availability.0');

        $this->tenant->run(fn () => $this->assertSame(0, Volunteer::count()));
    }

    public function test_the_roster_renders_with_stats(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@help.com');
        $this->tenant->run(function (): void {
            Volunteer::factory()->create();
            Volunteer::factory()->pending()->create();
        });

        $this->actingAs($admin)
            ->get($this->url('/volunteers'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/volunteers/index')
                ->has('volunteers', 2)
                ->where('stats.total', 2)
                ->where('stats.pending', 1));
    }

    public function test_the_roster_can_filter_by_skill(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@help.com');
        $this->tenant->run(function (): void {
            Volunteer::factory()->create(['name' => 'Driver', 'skills' => ['Driving']]);
            Volunteer::factory()->create(['name' => 'Cook', 'skills' => ['Catering']]);
        });

        $this->actingAs($admin)
            ->get($this->url('/volunteers?skill=Driving'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('volunteers', 1)
                ->where('volunteers.0.name', 'Driver'));
    }

    public function test_an_admin_can_log_and_remove_hours(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@help.com');
        $id = $this->tenant->run(fn () => Volunteer::factory()->create()->id);

        $this->actingAs($admin)
            ->post($this->url("/volunteers/{$id}/hours"), [
                'hours' => '2.5',
                'date' => now()->toDateString(),
                'note' => 'Gala setup',
            ])->assertRedirect();

        $hourId = $this->tenant->run(function () use ($id): int {
            $volunteer = Volunteer::find($id);
            $this->assertSame(150, $volunteer->totalMinutes());
            $this->assertSame(2.5, $volunteer->totalHours());

            return VolunteerHour::first()->id;
        });

        $this->actingAs($admin)
            ->delete($this->url("/volunteers/{$id}/hours/{$hourId}"))
            ->assertRedirect();

        $this->tenant->run(fn () => $this->assertSame(0, VolunteerHour::count()));
    }

    public function test_an_admin_can_update_a_volunteer_status(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@help.com');
        $id = $this->tenant->run(fn () => Volunteer::factory()->pending()->create()->id);

        $this->actingAs($admin)
            ->patch($this->url("/volunteers/{$id}"), [
                'name' => 'Updated Name',
                'email' => 'updated@example.com',
                'status' => Volunteer::STATUS_ACTIVE,
                'skills' => ['Outreach'],
                'availability' => ['Weekends'],
            ])->assertRedirect();

        $this->tenant->run(function () use ($id): void {
            $volunteer = Volunteer::find($id);
            $this->assertSame('Updated Name', $volunteer->name);
            $this->assertSame(Volunteer::STATUS_ACTIVE, $volunteer->status);
        });
    }

    public function test_a_certificate_pdf_downloads(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@help.com');
        $id = $this->tenant->run(function (): int {
            $volunteer = Volunteer::factory()->create();
            $volunteer->hours()->create(['minutes' => 180, 'date' => now()->toDateString()]);

            return $volunteer->id;
        });

        $response = $this->actingAs($admin)->get($this->url("/volunteers/{$id}/certificate"));

        $response->assertOk();
        $this->assertStringContainsString(
            'application/pdf',
            (string) $response->headers->get('content-type'),
        );
    }

    public function test_the_roster_requires_permission(): void
    {
        $viewer = $this->tenantUser(null, 'viewer@help.com');

        $this->actingAs($viewer)
            ->get($this->url('/volunteers'))
            ->assertForbidden();
    }
}
