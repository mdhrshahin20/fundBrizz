<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\TicketType;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public (unauthenticated) hosted event pages: a listing of published events and
 * a per-event detail page with its ticket tiers. Ticket checkout is handled
 * separately (reuses the donation/payment pipeline).
 */
class PublicEventController extends Controller
{
    public function index(): Response
    {
        $events = Event::query()
            ->where('status', Event::STATUS_PUBLISHED)
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Event $event): array => $this->card($event))
            ->all();

        return Inertia::render('public/events', [
            'tenant' => $this->tenantPayload(),
            'events' => $events,
        ]);
    }

    public function show(Event $event): Response
    {
        abort_unless($event->isPublished(), 404);

        $event->load('ticketTypes');

        return Inertia::render('public/event', [
            'tenant' => $this->tenantPayload(),
            'event' => [
                'title' => $event->title,
                'slug' => $event->slug,
                'description' => $event->description,
                'venue' => $event->venue,
                'starts_at' => $event->starts_at->toIso8601String(),
                'ends_at' => $event->ends_at?->toIso8601String(),
                'image_url' => $event->imageUrl(),
                'is_past' => $event->isPast(),
                'is_sold_out' => $event->isSoldOut(),
                'ticket_types' => $event->ticketTypes->map(fn (TicketType $t): array => [
                    'id' => $t->id,
                    'name' => $t->name,
                    'price' => $t->price,
                    'is_free' => $t->isFree(),
                    'remaining' => $t->remaining(),
                    'is_sold_out' => $t->isSoldOut(),
                ])->all(),
            ],
            'eventsUrl' => url('/e'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function card(Event $event): array
    {
        $from = $event->ticketTypes()->min('price');

        return [
            'title' => $event->title,
            'slug' => $event->slug,
            'venue' => $event->venue,
            'starts_at' => $event->starts_at->toIso8601String(),
            'image_url' => $event->imageUrl(),
            'is_past' => $event->isPast(),
            'is_sold_out' => $event->isSoldOut(),
            'price_from' => $from !== null ? (int) $from : null,
            'currency' => is_string(tenant()->currency) && tenant()->currency !== '' ? tenant()->currency : 'USD',
        ];
    }

    /**
     * @return array{name: string, branding: array<string, mixed>}
     */
    private function tenantPayload(): array
    {
        return [
            'name' => tenant()->name,
            'branding' => tenant()->branding(),
        ];
    }
}
