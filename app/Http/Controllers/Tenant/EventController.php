<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveEventRequest;
use App\Models\Event;
use App\Models\TicketType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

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
                'is_past' => $event->isPast(),
            ])
            ->all();

        return Inertia::render('tenant/events/index', [
            'events' => $events,
            'stats' => [
                'total' => count($events),
                'published' => Event::where('status', Event::STATUS_PUBLISHED)->count(),
                'tickets_sold' => (int) TicketType::sum('sold'),
            ],
        ]);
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
        ]);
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
