<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveEventRequest;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tenant-admin event management: create/edit events and their ticket tiers.
 * Ticketing checkout + check-in live in the public + scanner controllers.
 */
class EventController extends Controller
{
    public function index(): Response
    {
        $events = Event::query()
            ->withSum('ticketTypes as tickets_sold', 'sold')
            ->withSum(['tickets as revenue' => fn ($query) => $query->where('status', Ticket::STATUS_CONFIRMED)], 'amount')
            ->orderByDesc('starts_at')
            ->get()
            ->map(fn (Event $event): array => [
                'id' => $event->id,
                'title' => $event->title,
                'slug' => $event->slug,
                'status' => $event->status,
                'venue' => $event->venue,
                'starts_at' => $event->starts_at->toIso8601String(),
                'capacity' => $event->capacity,
                'tickets_sold' => (int) $event->getAttribute('tickets_sold'),
                'revenue' => (int) $event->getAttribute('revenue'),
                'is_past' => $event->isPast(),
            ])
            ->all();

        return Inertia::render('tenant/events/index', [
            'events' => $events,
            'stats' => [
                'total' => count($events),
                'published' => Event::where('status', Event::STATUS_PUBLISHED)->count(),
                'tickets_sold' => (int) TicketType::sum('sold'),
                'revenue' => (int) Ticket::where('status', Ticket::STATUS_CONFIRMED)->sum('amount'),
                'currency' => $this->currency(),
            ],
        ]);
    }

    /**
     * Stream the event's attendees as a CSV download.
     */
    public function exportAttendees(Event $event): StreamedResponse
    {
        $filename = 'attendees-'.$event->slug.'.csv';

        return response()->streamDownload(function () use ($event): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fputcsv($out, ['Name', 'Email', 'Ticket type', 'Amount', 'Status', 'Checked in', 'Purchased at']);

            $event->tickets()->with('ticketType:id,name')->orderBy('id')
                ->chunk(200, function ($tickets) use ($out): void {
                    foreach ($tickets as $ticket) {
                        fputcsv($out, [
                            $ticket->holder_name,
                            (string) $ticket->holder_email,
                            $ticket->ticketType->name,
                            number_format($ticket->amount / 100, 2, '.', ''),
                            $ticket->status,
                            $ticket->checked_in_at !== null ? 'yes' : 'no',
                            (string) $ticket->created_at?->toDateTimeString(),
                        ]);
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function currency(): string
    {
        $currency = (string) tenant()->currency;

        return $currency !== '' ? $currency : 'USD';
    }

    public function create(): Response
    {
        return Inertia::render('tenant/events/form', [
            'event' => null,
        ]);
    }

    public function store(SaveEventRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $event = Event::create([
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['title']),
            'description' => $data['description'] ?? null,
            'venue' => $data['venue'] ?? null,
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'] ?? null,
            'capacity' => $data['capacity'] ?? null,
            'status' => $data['status'],
        ]);

        if ($request->hasFile('image')) {
            $this->storeImage($request, $event);
        }

        $this->syncTicketTypes($event, $data['ticket_types'] ?? []);

        return redirect()
            ->route('tenant.events.edit', $event)
            ->with('status', 'Event created.');
    }

    public function edit(Event $event): Response
    {
        $event->load('ticketTypes');

        return Inertia::render('tenant/events/form', [
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'slug' => $event->slug,
                'description' => $event->description,
                'venue' => $event->venue,
                'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
                'ends_at' => $event->ends_at?->format('Y-m-d\TH:i'),
                'capacity' => $event->capacity,
                'status' => $event->status,
                'image_url' => $event->imageUrl(),
                'public_url' => tenant()->url('/e/'.$event->slug),
                'ticket_types' => $event->ticketTypes->map(fn (TicketType $t): array => [
                    'id' => $t->id,
                    'name' => $t->name,
                    'price' => $t->price / 100,
                    'quantity' => $t->quantity,
                    'sold' => $t->sold,
                ])->all(),
            ],
            'stats' => $this->registrationStats($event),
        ]);
    }

    /**
     * The dedicated attendees / registrations roster for an event.
     */
    public function attendees(Event $event): Response
    {
        return Inertia::render('tenant/events/attendees', [
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'slug' => $event->slug,
                'venue' => $event->venue,
                'starts_at' => $event->starts_at->toIso8601String(),
                'public_url' => tenant()->url('/e/'.$event->slug),
            ],
            ...$this->registrationsPayload($event),
        ]);
    }

    /**
     * Mark a reserved ticket as paid (confirmed) — used when a payment was
     * settled outside the app (e.g. an offline/bank transfer for the order).
     */
    public function markTicketPaid(Event $event, Ticket $ticket): RedirectResponse
    {
        abort_unless($ticket->event_id === $event->id, 404);

        if ($ticket->status === Ticket::STATUS_RESERVED) {
            $ticket->update(['status' => Ticket::STATUS_CONFIRMED]);
        }

        return back()->with('status', 'Ticket marked as paid.');
    }

    /**
     * The full registrations list + stats for the attendees roster.
     *
     * @return array{registrations: array<int, array<string, mixed>>, stats: array<string, mixed>}
     */
    private function registrationsPayload(Event $event): array
    {
        $tickets = $event->tickets()->with('ticketType:id,name')->latest('id')->get();

        return [
            'registrations' => $tickets->map(fn (Ticket $t): array => [
                'id' => $t->id,
                'name' => $t->holder_name,
                'email' => $t->holder_email,
                'type' => $t->ticketType->name,
                'amount' => $t->amount,
                'status' => $t->status,
                'checked_in' => $t->checked_in_at !== null,
                'created_at' => $t->created_at?->toDateString(),
            ])->all(),
            'stats' => $this->registrationStats($event),
        ];
    }

    /**
     * Aggregate registration stats (no full row load — cheap for large events).
     *
     * @return array{registrations: int, confirmed: int, checked_in: int, revenue: int, currency: string}
     */
    private function registrationStats(Event $event): array
    {
        return [
            'registrations' => (int) $event->tickets()->count(),
            'confirmed' => (int) $event->tickets()->where('status', Ticket::STATUS_CONFIRMED)->count(),
            'checked_in' => (int) $event->tickets()->whereNotNull('checked_in_at')->count(),
            'revenue' => (int) $event->tickets()->where('status', Ticket::STATUS_CONFIRMED)->sum('amount'),
            'currency' => $this->currency(),
        ];
    }

    public function update(SaveEventRequest $request, Event $event): RedirectResponse
    {
        $data = $request->validated();

        $event->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'venue' => $data['venue'] ?? null,
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'] ?? null,
            'capacity' => $data['capacity'] ?? null,
            'status' => $data['status'],
        ]);

        if ($request->hasFile('image')) {
            $this->storeImage($request, $event);
        }

        $this->syncTicketTypes($event, $data['ticket_types'] ?? []);

        return back()->with('status', 'Event updated.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $this->deleteImage($event);
        $event->delete();

        return redirect()
            ->route('tenant.events.index')
            ->with('status', 'Event deleted.');
    }

    /**
     * Upsert the event's ticket types from the form payload, deleting removed
     * tiers only when no tickets have been sold against them.
     *
     * @param  array<int, array{id?: int|null, name: string, price: int|float|string, quantity?: int|null}>  $rows
     */
    private function syncTicketTypes(Event $event, array $rows): void
    {
        $keptIds = [];

        foreach ($rows as $index => $row) {
            $attributes = [
                'name' => $row['name'],
                'price' => (int) round(((float) $row['price']) * 100),
                'quantity' => $row['quantity'] ?? null,
                'sort_order' => $index,
            ];

            $id = $row['id'] ?? null;
            $existing = $id !== null ? $event->ticketTypes()->find($id) : null;

            if ($existing !== null) {
                $existing->update($attributes);
                $keptIds[] = $existing->id;
            } else {
                $keptIds[] = $event->ticketTypes()->create($attributes)->id;
            }
        }

        // Remove tiers dropped from the form, but never one with sold tickets.
        $event->ticketTypes()
            ->whereNotIn('id', $keptIds)
            ->where('sold', 0)
            ->delete();
    }

    private function storeImage(Request $request, Event $event): void
    {
        $this->deleteImage($event);

        $path = $request->file('image')?->store((string) tenant()->getTenantKey(), 'campaigns');

        if (is_string($path)) {
            $event->update(['image_path' => $path]);
        }
    }

    private function deleteImage(Event $event): void
    {
        if ($event->image_path !== null) {
            Storage::disk('campaigns')->delete($event->image_path);
        }
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'event';
        $slug = $base;
        $n = 2;

        while (Event::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
