<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Outgoing webhook endpoints and their delivery logs. The platform signs and
 * POSTs event payloads; operators can send a test "ping" and inspect results.
 */
class WebhookController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/webhooks', [
            'endpoints' => WebhookEndpoint::query()->latest()->get()->map(fn (WebhookEndpoint $e): array => [
                'id' => $e->id,
                'url' => $e->url,
                'events' => $e->events,
                'is_active' => $e->is_active,
                'last_delivery_at' => $e->last_delivery_at?->diffForHumans(),
            ])->all(),
            'availableEvents' => WebhookEndpoint::EVENTS,
            'recentDeliveries' => WebhookDelivery::query()
                ->latest()
                ->take(15)
                ->get()
                ->map(fn (WebhookDelivery $d): array => [
                    'id' => $d->id,
                    'event' => $d->event,
                    'status' => $d->status,
                    'response_code' => $d->response_code,
                    'at' => $d->created_at?->diffForHumans(),
                ])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'url' => ['required', 'url', 'max:255'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => [Rule::in(WebhookEndpoint::EVENTS)],
        ]);

        WebhookEndpoint::query()->create([
            'url' => $data['url'],
            'events' => $data['events'],
            'secret' => 'whsec_'.Str::random(40),
            'is_active' => true,
        ]);

        Audit::record('webhook.created', 'webhooks', $data['url']);

        return back()->with('status', 'Webhook endpoint created.');
    }

    /**
     * Send a signed test event to the endpoint and log the delivery.
     */
    public function ping(WebhookEndpoint $endpoint): RedirectResponse
    {
        $payload = ['event' => 'ping', 'sent_at' => now()->toIso8601String()];
        $status = 'failed';
        $code = null;

        try {
            $response = Http::timeout(5)
                ->withHeaders(['X-Bloom-Signature' => hash_hmac('sha256', json_encode($payload) ?: '', $endpoint->secret)])
                ->post($endpoint->url, $payload);

            $code = $response->status();
            $status = $response->successful() ? 'delivered' : 'failed';
        } catch (Throwable) {
            // Network failure — recorded as a failed delivery below.
        }

        $endpoint->deliveries()->create([
            'event' => 'ping',
            'status' => $status,
            'response_code' => $code,
            'payload' => $payload,
        ]);
        $endpoint->update(['last_delivery_at' => now()]);

        return back()->with('status', "Test event {$status}.");
    }

    public function destroy(WebhookEndpoint $endpoint): RedirectResponse
    {
        $url = $endpoint->url;
        $endpoint->delete();

        Audit::record('webhook.deleted', 'webhooks', $url);

        return back()->with('status', 'Webhook endpoint removed.');
    }
}
