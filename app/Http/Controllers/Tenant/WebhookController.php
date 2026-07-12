<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveWebhookEndpointRequest;
use App\Jobs\DeliverWebhook;
use App\Models\TenantWebhookDelivery;
use App\Models\TenantWebhookEndpoint;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tenant-admin management of outbound webhooks: register endpoints, browse the
 * delivery log, and replay a delivery. Delivery itself is done by {@see DeliverWebhook}.
 */
class WebhookController extends Controller
{
    public function index(): Response
    {
        $endpoints = TenantWebhookEndpoint::query()
            ->withCount('deliveries')
            ->latest()
            ->get()
            ->map(fn (TenantWebhookEndpoint $e): array => [
                'id' => $e->id,
                'url' => $e->url,
                'events' => $e->events,
                'format' => $e->format,
                'secret' => $e->secret,
                'is_active' => $e->is_active,
                'deliveries_count' => (int) $e->getAttribute('deliveries_count'),
                'last_delivery_at' => $e->last_delivery_at?->diffForHumans(),
            ])
            ->all();

        $deliveries = TenantWebhookDelivery::query()
            ->with('endpoint:id,url')
            ->latest('id')
            ->take(30)
            ->get()
            ->map(fn (TenantWebhookDelivery $d): array => [
                'id' => $d->id,
                'event' => $d->event,
                'status' => $d->status,
                'response_code' => $d->response_code,
                'attempts' => $d->attempts,
                'endpoint_url' => $d->endpoint->url,
                'created_at' => $d->created_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('tenant/webhooks', [
            'endpoints' => $endpoints,
            'deliveries' => $deliveries,
            'availableEvents' => TenantWebhookEndpoint::EVENTS,
        ]);
    }

    public function store(SaveWebhookEndpointRequest $request): RedirectResponse
    {
        $data = $request->validated();

        TenantWebhookEndpoint::create([
            'url' => $data['url'],
            'events' => $data['events'],
            'format' => $data['format'],
            'secret' => TenantWebhookEndpoint::newSecret(),
            'is_active' => $data['is_active'] ?? true,
        ]);

        return back()->with('status', 'Webhook endpoint added.');
    }

    public function update(SaveWebhookEndpointRequest $request, TenantWebhookEndpoint $webhook): RedirectResponse
    {
        $data = $request->validated();

        $webhook->update([
            'url' => $data['url'],
            'events' => $data['events'],
            'format' => $data['format'],
            'is_active' => $data['is_active'] ?? $webhook->is_active,
        ]);

        return back()->with('status', 'Webhook endpoint updated.');
    }

    public function destroy(TenantWebhookEndpoint $webhook): RedirectResponse
    {
        $webhook->delete();

        return back()->with('status', 'Webhook endpoint deleted.');
    }

    /**
     * Re-send a past delivery: clone it as a fresh pending delivery and queue it.
     */
    public function replay(TenantWebhookDelivery $delivery): RedirectResponse
    {
        $replay = $delivery->endpoint->deliveries()->create([
            'event' => $delivery->event,
            'payload' => $delivery->payload,
            'status' => TenantWebhookDelivery::STATUS_PENDING,
        ]);

        DeliverWebhook::dispatch($replay->id);

        return back()->with('status', 'Delivery replayed.');
    }
}
