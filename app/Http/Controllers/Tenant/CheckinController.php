<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Staff QR check-in for an event: a mobile-web scanner page plus a JSON endpoint
 * the scanner hits per scan. Gated by campaigns.update.
 */
class CheckinController extends Controller
{
    public function scanner(Event $event): Response
    {
        return Inertia::render('tenant/events/check-in', [
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'slug' => $event->slug,
                'starts_at' => $event->starts_at->toIso8601String(),
            ],
            'attendees' => $event->tickets()
                ->with('ticketType:id,name')
                ->orderBy('holder_name')
                ->get()
                ->map(fn (Ticket $t): array => $this->ticketPayload($t))
                ->all(),
            'stats' => $this->stats($event),
            'checkinUrl' => route('tenant.events.checkin.store', $event->slug),
        ]);
    }

    /**
     * Check a scanned (or typed) code in. Returns JSON so the scanner can update
     * without a full page reload.
     */
    public function checkin(Request $request, Event $event): JsonResponse
    {
        $code = trim((string) $request->input('code'));

        $ticket = $event->tickets()->with('ticketType:id,name')->where('code', $code)->first();

        if ($ticket === null) {
            return response()->json([
                'status' => 'not_found',
                'ticket' => null,
                'stats' => $this->stats($event),
            ]);
        }

        if ($ticket->status === Ticket::STATUS_RESERVED) {
            return response()->json([
                'status' => 'unpaid',
                'ticket' => $this->ticketPayload($ticket),
                'stats' => $this->stats($event),
            ]);
        }

        if ($ticket->isCheckedIn()) {
            return response()->json([
                'status' => 'already',
                'ticket' => $this->ticketPayload($ticket),
                'stats' => $this->stats($event),
            ]);
        }

        $ticket->forceFill(['checked_in_at' => now()])->save();

        return response()->json([
            'status' => 'ok',
            'ticket' => $this->ticketPayload($ticket),
            'stats' => $this->stats($event),
        ]);
    }

    /**
     * @return array{code: string, holder_name: string, type: string|null, status: string, checked_in_at: string|null}
     */
    private function ticketPayload(Ticket $ticket): array
    {
        return [
            'code' => $ticket->code,
            'holder_name' => $ticket->holder_name,
            'type' => $ticket->ticketType->name,
            'status' => $ticket->status,
            'checked_in_at' => $ticket->checked_in_at?->toIso8601String(),
        ];
    }

    /**
     * @return array{checked_in: int, total: int}
     */
    private function stats(Event $event): array
    {
        return [
            'checked_in' => (int) $event->tickets()
                ->where('status', Ticket::STATUS_CONFIRMED)
                ->whereNotNull('checked_in_at')
                ->count(),
            'total' => (int) $event->tickets()
                ->where('status', Ticket::STATUS_CONFIRMED)
                ->count(),
        ];
    }
}
