<?php

namespace Tests\Feature\Tenant;

use App\Models\Event;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EventCheckinTest extends TestCase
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
            'name' => 'Door Org',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'door']);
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
        return 'http://door.'.Tenant::centralDomain().$path;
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

    /**
     * @return array{0: string, 1: string, 2: string} [slug, confirmed code, reserved code]
     */
    private function makeEventWithTickets(): array
    {
        return $this->tenant->run(function (): array {
            $event = Event::factory()->create(['slug' => 'door-gala']);
            $type = $event->ticketTypes()->create(['name' => 'General', 'price' => 5000]);

            $confirmed = $event->tickets()->create([
                'ticket_type_id' => $type->id,
                'order_reference' => 'REF1',
                'code' => 'TKT-CONFIRMED',
                'holder_name' => 'Ada Lovelace',
                'amount' => 5000,
                'status' => Ticket::STATUS_CONFIRMED,
            ]);
            $reserved = $event->tickets()->create([
                'ticket_type_id' => $type->id,
                'order_reference' => 'REF2',
                'code' => 'TKT-RESERVED',
                'holder_name' => 'Grace Hopper',
                'amount' => 5000,
                'status' => Ticket::STATUS_RESERVED,
            ]);

            return [$event->slug, $confirmed->code, $reserved->code];
        });
    }

    public function test_a_confirmed_ticket_can_be_checked_in(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@door.com');
        [$slug, $code] = $this->makeEventWithTickets();

        $this->actingAs($admin)
            ->postJson($this->url("/events/{$slug}/check-in"), ['code' => $code])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('ticket.holder_name', 'Ada Lovelace')
            ->assertJsonPath('stats.checked_in', 1);

        $this->tenant->run(function () use ($code): void {
            $this->assertNotNull(Ticket::where('code', $code)->value('checked_in_at'));
        });
    }

    public function test_a_second_scan_reports_already_checked_in(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@door.com');
        [$slug, $code] = $this->makeEventWithTickets();

        $this->actingAs($admin)->postJson($this->url("/events/{$slug}/check-in"), ['code' => $code]);

        $this->actingAs($admin)
            ->postJson($this->url("/events/{$slug}/check-in"), ['code' => $code])
            ->assertOk()
            ->assertJsonPath('status', 'already')
            ->assertJsonPath('stats.checked_in', 1);
    }

    public function test_a_reserved_ticket_is_rejected_as_unpaid(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@door.com');
        [$slug, , $reservedCode] = $this->makeEventWithTickets();

        $this->actingAs($admin)
            ->postJson($this->url("/events/{$slug}/check-in"), ['code' => $reservedCode])
            ->assertOk()
            ->assertJsonPath('status', 'unpaid');

        $this->tenant->run(function () use ($reservedCode): void {
            $this->assertNull(Ticket::where('code', $reservedCode)->value('checked_in_at'));
        });
    }

    public function test_an_unknown_code_is_not_found(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@door.com');
        [$slug] = $this->makeEventWithTickets();

        $this->actingAs($admin)
            ->postJson($this->url("/events/{$slug}/check-in"), ['code' => 'TKT-NOPE'])
            ->assertOk()
            ->assertJsonPath('status', 'not_found');
    }

    public function test_a_code_from_another_event_is_not_accepted(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@door.com');
        [$slug, $code] = $this->makeEventWithTickets();

        $otherSlug = $this->tenant->run(function (): string {
            $event = Event::factory()->create(['slug' => 'other-gala']);
            $event->ticketTypes()->create(['name' => 'General', 'price' => 0]);

            return $event->slug;
        });

        // The confirmed code belongs to door-gala, not other-gala.
        $this->actingAs($admin)
            ->postJson($this->url("/events/{$otherSlug}/check-in"), ['code' => $code])
            ->assertJsonPath('status', 'not_found');
    }

    public function test_the_scanner_page_renders(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@door.com');
        [$slug] = $this->makeEventWithTickets();

        $this->actingAs($admin)
            ->get($this->url("/events/{$slug}/check-in"))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/events/check-in')
                ->has('attendees', 2)
                ->where('stats.total', 1));
    }

    public function test_check_in_requires_permission(): void
    {
        $viewer = $this->tenantUser(null, 'viewer@door.com');
        [$slug] = $this->makeEventWithTickets();

        $this->actingAs($viewer)
            ->get($this->url("/events/{$slug}/check-in"))
            ->assertForbidden();
    }
}
