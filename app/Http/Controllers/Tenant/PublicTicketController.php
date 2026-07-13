<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketOrderRequest;
use App\Mail\TenantNotificationMail;
use App\Models\Donor;
use App\Models\Event;
use App\Models\PaymentGateway;
use App\Models\Ticket;
use App\Support\Payments\DonationCheckout;
use App\Support\Payments\PayPalCheckout;
use App\Support\Qr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Public (unauthenticated) ticket checkout + the shareable confirmation page.
 * Free and demo-mode purchases confirm instantly; when a live payment gateway
 * is configured, paid tickets are reserved pending payment.
 */
class PublicTicketController extends Controller
{
    public function store(
        StoreTicketOrderRequest $request,
        Event $event,
        DonationCheckout $checkout,
        PayPalCheckout $paypal,
    ): RedirectResponse {
        abort_unless($event->isPublished() && ! $event->isPast(), 404);

        $data = $request->validated();
        $ticketType = $event->ticketTypes()->find((int) $data['ticket_type_id']);

        if ($ticketType === null) {
            abort(404);
        }

        $qty = (int) $data['quantity'];
        $remaining = $ticketType->remaining();
        $capacityRemaining = $event->capacityRemaining();

        if ($ticketType->isSoldOut()
            || ($remaining !== null && $remaining < $qty)
            || ($capacityRemaining !== null && $capacityRemaining < $qty)) {
            return back()->withErrors(['quantity' => 'Not enough tickets available.']);
        }

        $amount = $ticketType->price * $qty;
        $live = $checkout->enabled() || $paypal->enabled() || PaymentGateway::current()->usesOffline();
        $status = ($amount === 0 || ! $live) ? Ticket::STATUS_CONFIRMED : Ticket::STATUS_RESERVED;

        $donor = Donor::firstOrCreate(
            ['email' => $data['email']],
            ['name' => $data['name']],
        );
        $reference = Ticket::newOrderReference();

        DB::transaction(function () use ($event, $ticketType, $donor, $data, $qty, $status, $reference): void {
            for ($i = 0; $i < $qty; $i++) {
                $event->tickets()->create([
                    'ticket_type_id' => $ticketType->id,
                    'donor_id' => $donor->id,
                    'order_reference' => $reference,
                    'code' => Ticket::newCode(),
                    'holder_name' => $data['name'],
                    'holder_email' => $data['email'],
                    'amount' => $ticketType->price,
                    'status' => $status,
                ]);
            }

            $ticketType->increment('sold', $qty);
        });

        $this->emailTickets($event, $data['name'], (string) $data['email'], $reference, $qty);

        return redirect()
            ->route('public.tickets.show', $reference)
            ->with('status', $status === Ticket::STATUS_RESERVED
                ? 'Your tickets are reserved — payment details to follow.'
                : 'Your tickets are confirmed!');
    }

    public function show(string $reference): Response
    {
        $tickets = Ticket::query()
            ->where('order_reference', $reference)
            ->with(['event', 'ticketType'])
            ->get();

        abort_if($tickets->isEmpty(), 404);

        $event = $tickets->first()->event;

        return Inertia::render('public/tickets', [
            'tenant' => [
                'name' => tenant()->name,
                'branding' => tenant()->branding(),
            ],
            'event' => [
                'title' => $event->title,
                'slug' => $event->slug,
                'venue' => $event->venue,
                'starts_at' => $event->starts_at->toIso8601String(),
            ],
            'tickets' => $tickets->map(fn (Ticket $ticket): array => [
                'code' => $ticket->code,
                'holder_name' => $ticket->holder_name,
                'type' => $ticket->ticketType->name,
                'status' => $ticket->status,
                'qr' => Qr::svg($ticket->code, 180),
            ])->all(),
        ]);
    }

    /**
     * Email the buyer a link to their tickets. Best-effort — never blocks checkout.
     */
    private function emailTickets(Event $event, string $name, string $email, string $reference, int $qty): void
    {
        $tenant = tenant();
        $url = $tenant->url('/tickets/'.$reference);
        $count = $qty === 1 ? '1 ticket' : $qty.' tickets';
        $when = $event->starts_at->format('l, F j, Y · g:i A');
        $venueLine = $event->venue !== null ? "\nWhere: {$event->venue}" : '';

        $codes = Ticket::query()
            ->where('order_reference', $reference)
            ->pluck('code')
            ->map(fn (string $code): string => '  • '.$code)
            ->implode("\n");

        $body = "Hi {$name},\n\nYour {$count} for {$event->title} are confirmed.\n\n"
            ."When: {$when}{$venueLine}\n\n"
            .'Ticket code'.($qty === 1 ? '' : 's').":\n{$codes}\n\n"
            ."View and print your tickets (with the QR codes for entry):\n{$url}\n\n"
            ."See you there,\n{$tenant->name}";

        try {
            Mail::to($email)->queue(new TenantNotificationMail(
                'Your tickets for '.$event->title,
                $body,
                (string) $tenant->name,
                $tenant->branding(),
                $tenant->emailSettings(),
            ));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
