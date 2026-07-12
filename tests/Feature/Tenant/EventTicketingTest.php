<?php

namespace Tests\Feature\Tenant;

use App\Models\Event;
use App\Models\Tenant;
use App\Models\TicketType;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EventTicketingTest extends TestCase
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
            'name' => 'Gala Org',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'gala']);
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
        return 'http://gala.'.Tenant::centralDomain().$path;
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

    public function test_an_admin_can_create_an_event_with_ticket_types(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@gala.com');

        $this->actingAs($admin)
            ->post($this->url('/events'), [
                'title' => 'Spring Gala',
                'description' => 'A night for a cause.',
                'venue' => 'Grand Hall',
                'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'),
                'ends_at' => null,
                'capacity' => 200,
                'status' => Event::STATUS_PUBLISHED,
                'ticket_types' => [
                    ['name' => 'General', 'price' => '75.00', 'quantity' => 150],
                    ['name' => 'VIP', 'price' => '250', 'quantity' => null],
                ],
            ])
            ->assertRedirect();

        $this->tenant->run(function (): void {
            $event = Event::first();
            $this->assertSame('Spring Gala', $event->title);
            $this->assertSame(200, $event->capacity);
            $this->assertCount(2, $event->ticketTypes);
            $this->assertSame(7500, $event->ticketTypes()->where('name', 'General')->value('price'));
            $this->assertSame(25000, $event->ticketTypes()->where('name', 'VIP')->value('price'));
        });
    }

    public function test_updating_an_event_upserts_ticket_types(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@gala.com');
        [$slug, $ticketId] = $this->tenant->run(function (): array {
            $event = Event::factory()->create(['slug' => 'benefit-dinner']);
            $ticket = $event->ticketTypes()->create(['name' => 'General', 'price' => 5000]);

            return [$event->slug, $ticket->id];
        });

        $this->actingAs($admin)
            ->post($this->url("/events/{$slug}"), [
                'title' => 'Benefit Dinner',
                'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'),
                'status' => Event::STATUS_PUBLISHED,
                'ticket_types' => [
                    ['id' => $ticketId, 'name' => 'General', 'price' => '60', 'quantity' => 100],
                    ['name' => 'Table of 8', 'price' => '400', 'quantity' => 10],
                ],
            ])
            ->assertRedirect();

        $this->tenant->run(function () use ($ticketId): void {
            $this->assertSame(6000, TicketType::find($ticketId)->price);
            $this->assertSame(2, TicketType::count());
        });
    }

    public function test_a_ticket_type_with_sold_tickets_is_not_deleted(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@gala.com');
        $slug = $this->tenant->run(function (): string {
            $event = Event::factory()->create(['slug' => 'sold-out-show']);
            $event->ticketTypes()->create(['name' => 'General', 'price' => 5000, 'sold' => 5]);

            return $event->slug;
        });

        // Submit with an empty ticket list — the sold tier must survive.
        $this->actingAs($admin)
            ->post($this->url("/events/{$slug}"), [
                'title' => 'Sold Out Show',
                'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'),
                'status' => Event::STATUS_PUBLISHED,
                'ticket_types' => [],
            ])
            ->assertRedirect();

        $this->tenant->run(fn () => $this->assertSame(1, TicketType::count()));
    }

    public function test_the_public_index_lists_only_published_events(): void
    {
        $this->tenant->run(function (): void {
            Event::factory()->create(['title' => 'Live Gala']);
            Event::factory()->draft()->create(['title' => 'Secret Draft']);
        });

        $this->get($this->url('/e'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/events')
                ->has('events', 1)
                ->where('events.0.title', 'Live Gala'));
    }

    public function test_the_public_event_page_renders_with_tickets(): void
    {
        $slug = $this->tenant->run(function (): string {
            $event = Event::factory()->create(['slug' => 'charity-run', 'capacity' => null]);
            $event->ticketTypes()->create(['name' => 'Entry', 'price' => 3000, 'quantity' => 50]);

            return $event->slug;
        });

        $this->get($this->url("/e/{$slug}"))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/event')
                ->where('event.ticket_types.0.name', 'Entry')
                ->where('event.ticket_types.0.remaining', 50));
    }

    public function test_a_draft_event_is_not_publicly_visible(): void
    {
        $slug = $this->tenant->run(fn () => Event::factory()->draft()->create(['slug' => 'hidden'])->slug);

        $this->get($this->url("/e/{$slug}"))->assertNotFound();
    }

    public function test_capacity_drives_the_sold_out_flag(): void
    {
        $slug = $this->tenant->run(function (): string {
            $event = Event::factory()->create(['slug' => 'full-house', 'capacity' => 2]);
            $event->ticketTypes()->create(['name' => 'Entry', 'price' => 1000, 'sold' => 2]);

            return $event->slug;
        });

        $this->get($this->url("/e/{$slug}"))
            ->assertInertia(fn (Assert $page) => $page->where('event.is_sold_out', true));
    }

    public function test_creating_an_event_requires_permission(): void
    {
        $viewer = $this->tenantUser(null, 'viewer@gala.com');

        $this->actingAs($viewer)
            ->get($this->url('/events/create'))
            ->assertForbidden();
    }
}
