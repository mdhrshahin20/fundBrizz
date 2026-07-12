<?php

namespace App\Support\Webhooks;

use App\Jobs\DeliverWebhook;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\TenantWebhookDelivery;
use App\Models\TenantWebhookEndpoint;

/**
 * Fans a domain event out to every active tenant webhook endpoint subscribed to
 * it, creating a {@see TenantWebhookDelivery} and queueing its delivery. Scoped
 * to the current tenant; a no-op outside tenancy or with no matching endpoints.
 */
class WebhookDispatcher
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function dispatch(string $event, array $payload): void
    {
        if (! tenancy()->initialized) {
            return;
        }

        TenantWebhookEndpoint::query()->active()->get()
            ->filter(fn (TenantWebhookEndpoint $endpoint): bool => $endpoint->subscribesTo($event))
            ->each(function (TenantWebhookEndpoint $endpoint) use ($event, $payload): void {
                $delivery = $endpoint->deliveries()->create([
                    'event' => $event,
                    'payload' => $payload,
                    'status' => TenantWebhookDelivery::STATUS_PENDING,
                ]);

                DeliverWebhook::dispatch($delivery->id);
            });
    }

    public function donationCreated(Donation $donation): void
    {
        $this->dispatch('donation.created', $this->donationPayload($donation));
    }

    public function donationCompleted(Donation $donation): void
    {
        $this->dispatch('donation.completed', $this->donationPayload($donation));
    }

    public function donorCreated(Donor $donor): void
    {
        $this->dispatch('donor.created', [
            'id' => $donor->id,
            'name' => $donor->name,
            'email' => $donor->email,
            'created_at' => $donor->created_at?->toIso8601String(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function donationPayload(Donation $donation): array
    {
        return [
            'id' => $donation->id,
            'campaign_id' => $donation->campaign_id,
            'campaign_title' => $donation->campaign?->title,
            'donor_id' => $donation->donor_id,
            'donor_name' => $donation->is_anonymous ? null : $donation->donor?->name,
            'amount' => $donation->amount,
            'currency' => $donation->currency,
            'frequency' => $donation->frequency,
            'status' => $donation->status,
            'created_at' => $donation->created_at?->toIso8601String(),
        ];
    }
}
