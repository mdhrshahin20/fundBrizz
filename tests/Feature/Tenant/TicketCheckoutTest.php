<?php

namespace Tests\Feature\Tenant;

use App\Mail\TenantNotificationMail;
use App\Models\Donor;
use App\Models\Event;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TicketCheckoutTest extends TestCase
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
            'name' => 'Tix Org',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'tix']);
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
        return 'http://tix.'.Tenant::centralDomain().$path;
    }

    /**
     * @return array{0: string, 1: int} [event slug, ticket type id]
     */
    private function makeEvent(int $price = 0, ?int $quantity = null, ?int $capacity = null): array
    {
        return $this->tenant->run(function () use ($price, $quantity, $capacity): array {
            $event = Event::factory()->create([
                'slug' => 'spring-gala',
                'capacity' => $capacity,
            ]);
            $type = $event->ticketTypes()->create([
                'name' => 'General',
                'price' => $price,
                'quantity' => $quantity,
            ]);

            return [$event->slug, $type->id];
        });
    }

    public function test_a_free_ticket_is_issued_instantly(): void
    {
        Mail::fake();
        [$slug, $typeId] = $this->makeEvent(price: 0, quantity: 100);

        $response = $this->post($this->url("/e/{$slug}/tickets"), [
            'ticket_type_id' => $typeId,
            'quantity' => 2,
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);

        $response->assertRedirect();
        $response->assertRedirectContains('/tickets/');

        $this->tenant->run(function () use ($typeId): void {
            $this->assertSame(2, Ticket::count());
            $this->assertSame(2, Ticket::where('status', Ticket::STATUS_CONFIRMED)->count());
            $this->assertSame(2, TicketType::find($typeId)->sold);
            $this->assertSame('Ada Lovelace', Donor::first()->name);
        });

        Mail::assertQueued(TenantNotificationMail::class);
    }

    public function test_a_paid_ticket_confirms_in_demo_mode_and_records_the_amount(): void
    {
        Mail::fake();
        [$slug, $typeId] = $this->makeEvent(price: 5000, quantity: 50);

        $this->post($this->url("/e/{$slug}/tickets"), [
            'ticket_type_id' => $typeId,
            'quantity' => 1,
            'name' => 'Grace Hopper',
            'email' => 'grace@example.com',
        ])->assertRedirect();

        $this->tenant->run(function (): void {
            $ticket = Ticket::first();
            $this->assertSame(Ticket::STATUS_CONFIRMED, $ticket->status);
            $this->assertSame(5000, $ticket->amount);
        });
    }

    public function test_buying_more_than_remain_is_rejected(): void
    {
        [$slug, $typeId] = $this->makeEvent(price: 1000, quantity: 2);

        $this->post($this->url("/e/{$slug}/tickets"), [
            'ticket_type_id' => $typeId,
            'quantity' => 3,
            'name' => 'Too Many',
            'email' => 'many@example.com',
        ])->assertSessionHasErrors('quantity');

        $this->tenant->run(fn () => $this->assertSame(0, Ticket::count()));
    }

    public function test_event_capacity_caps_sales(): void
    {
        [$slug, $typeId] = $this->makeEvent(price: 0, quantity: null, capacity: 1);

        $this->post($this->url("/e/{$slug}/tickets"), [
            'ticket_type_id' => $typeId,
            'quantity' => 2,
            'name' => 'Over Cap',
            'email' => 'cap@example.com',
        ])->assertSessionHasErrors('quantity');
    }

    public function test_a_sold_out_tier_cannot_be_bought(): void
    {
        [$slug, $typeId] = $this->tenant->run(function (): array {
            $event = Event::factory()->create(['slug' => 'full-gala']);
            $type = $event->ticketTypes()->create([
                'name' => 'General',
                'price' => 1000,
                'quantity' => 5,
                'sold' => 5,
            ]);

            return [$event->slug, $type->id];
        });

        $this->post($this->url("/e/{$slug}/tickets"), [
            'ticket_type_id' => $typeId,
            'quantity' => 1,
            'name' => 'Late',
            'email' => 'late@example.com',
        ])->assertSessionHasErrors('quantity');
    }

    public function test_the_confirmation_page_shows_qr_tickets(): void
    {
        [$slug, $typeId] = $this->makeEvent(price: 0, quantity: 10);

        $this->post($this->url("/e/{$slug}/tickets"), [
            'ticket_type_id' => $typeId,
            'quantity' => 1,
            'name' => 'Scan Me',
            'email' => 'scan@example.com',
        ]);

        $reference = $this->tenant->run(fn () => Ticket::first()->order_reference);

        $this->get($this->url("/tickets/{$reference}"))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/tickets')
                ->where('event.title', fn (string $t): bool => $t !== '')
                ->where('tickets.0.holder_name', 'Scan Me')
                ->where('tickets.0.qr', fn (string $qr): bool => str_contains($qr, '<svg')));
    }

    public function test_the_admin_event_page_shows_registrations(): void
    {
        [$slug, $typeId] = $this->makeEvent(price: 5000, quantity: 50);

        $this->post($this->url("/e/{$slug}/tickets"), [
            'ticket_type_id' => $typeId,
            'quantity' => 2,
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);

        $admin = $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Admin',
                'email' => 'admin@tix.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::ADMIN);

            return $user;
        });

        $this->actingAs($admin)
            ->get($this->url("/events/{$slug}/edit"))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('tenant/events/form')
                ->where('stats.registrations', 2)
                ->where('stats.revenue', 10000));
    }

    public function test_the_attendees_page_lists_registrations(): void
    {
        [$slug, $typeId] = $this->makeEvent(price: 5000, quantity: 50);

        $this->post($this->url("/e/{$slug}/tickets"), [
            'ticket_type_id' => $typeId,
            'quantity' => 2,
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);

        $admin = $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Admin',
                'email' => 'attendees@tix.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::ADMIN);

            return $user;
        });

        $this->actingAs($admin)
            ->get($this->url("/events/{$slug}/attendees"))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('tenant/events/attendees')
                ->where('event.slug', $slug)
                ->has('registrations', 2)
                ->where('registrations.0.name', 'Ada Lovelace')
                ->where('stats.revenue', 10000));
    }

    public function test_an_admin_can_export_attendees_as_csv(): void
    {
        [$slug, $typeId] = $this->makeEvent(price: 5000, quantity: 50);

        $this->post($this->url("/e/{$slug}/tickets"), [
            'ticket_type_id' => $typeId,
            'quantity' => 1,
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ]);

        $admin = $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Admin',
                'email' => 'admin2@tix.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::ADMIN);

            return $user;
        });

        $response = $this->actingAs($admin)->get($this->url("/events/{$slug}/attendees.csv"));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Name,Email', $csv);
        $this->assertStringContainsString('Ada Lovelace', $csv);
        $this->assertStringContainsString('ada@example.com,General,50.00,confirmed,no', $csv);
    }

    public function test_an_admin_can_mark_a_reserved_ticket_as_paid(): void
    {
        [$slug, $ticketId] = $this->tenant->run(function (): array {
            $event = Event::factory()->create(['slug' => 'reserved-gala']);
            $type = $event->ticketTypes()->create(['name' => 'General', 'price' => 5000]);
            $ticket = $event->tickets()->create([
                'ticket_type_id' => $type->id,
                'order_reference' => 'RSVD1',
                'code' => Ticket::newCode(),
                'holder_name' => 'Reserved Rita',
                'holder_email' => 'rita@example.com',
                'amount' => 5000,
                'status' => Ticket::STATUS_RESERVED,
            ]);

            return [$event->slug, $ticket->id];
        });

        $admin = $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Admin',
                'email' => 'paid@tix.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::ADMIN);

            return $user;
        });

        $this->actingAs($admin)
            ->patch($this->url("/events/{$slug}/tickets/{$ticketId}/paid"))
            ->assertRedirect();

        $this->tenant->run(function () use ($ticketId): void {
            $this->assertSame(Ticket::STATUS_CONFIRMED, Ticket::find($ticketId)->status);
        });
    }

    public function test_a_past_event_cannot_sell_tickets(): void
    {
        [$slug, $typeId] = $this->tenant->run(function (): array {
            $event = Event::factory()->create([
                'slug' => 'last-year',
                'starts_at' => now()->subMonth(),
                'ends_at' => now()->subMonth()->addHours(3),
            ]);
            $type = $event->ticketTypes()->create(['name' => 'General', 'price' => 0]);

            return [$event->slug, $type->id];
        });

        $this->post($this->url("/e/{$slug}/tickets"), [
            'ticket_type_id' => $typeId,
            'quantity' => 1,
            'name' => 'Nope',
            'email' => 'nope@example.com',
        ])->assertNotFound();
    }
}
