<?php

namespace App\Jobs;

use App\Models\TenantWebhookDelivery;
use App\Models\TenantWebhookEndpoint;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Throwable;

/**
 * Delivers one {@see TenantWebhookDelivery} to its endpoint: builds the payload
 * (JSON envelope or a Slack message), HMAC-signs it (JSON only), POSTs it, and
 * records the outcome. It never throws — a failed delivery must not break the
 * request that triggered the event. On a real queue it retries with backoff.
 */
class DeliverWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Total delivery attempts before giving up (real queues only). */
    private const MAX_ATTEMPTS = 4;

    /** Backoff schedule in seconds, indexed by attempt number. */
    private const BACKOFF = [1 => 10, 2 => 60, 3 => 300];

    public function __construct(public int $deliveryId) {}

    public function handle(): void
    {
        $delivery = TenantWebhookDelivery::query()->with('endpoint')->find($this->deliveryId);

        if ($delivery === null) {
            return;
        }

        $endpoint = $delivery->endpoint;

        if (! $endpoint->is_active) {
            $delivery->update(['status' => TenantWebhookDelivery::STATUS_FAILED]);

            return;
        }

        $delivery->increment('attempts');

        try {
            [$code, $body] = $this->send($endpoint, $delivery);
        } catch (Throwable $e) {
            $code = null;
            $body = $e->getMessage();
        }

        if ($code !== null && $code >= 200 && $code < 300) {
            $delivery->update([
                'status' => TenantWebhookDelivery::STATUS_DELIVERED,
                'response_code' => $code,
                'response_body' => Str::limit((string) $body, 500),
                'delivered_at' => now(),
            ]);
            $endpoint->forceFill(['last_delivery_at' => now()])->save();

            return;
        }

        $delivery->update([
            'status' => TenantWebhookDelivery::STATUS_FAILED,
            'response_code' => $code,
            'response_body' => Str::limit((string) $body, 500),
        ]);

        // Retry with backoff on a real queue; under the sync driver the admin can
        // replay a failed delivery manually.
        if (config('queue.default') !== 'sync'
            && $delivery->attempts < self::MAX_ATTEMPTS) {
            self::dispatch($this->deliveryId)
                ->delay(now()->addSeconds(self::BACKOFF[$delivery->attempts] ?? 300));
        }
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function send(TenantWebhookEndpoint $endpoint, TenantWebhookDelivery $delivery): array
    {
        if ($endpoint->format === TenantWebhookEndpoint::FORMAT_SLACK) {
            $response = Http::asJson()->post($endpoint->url, ['text' => $this->slackText($delivery)]);

            return [$response->status(), $response->body()];
        }

        $body = (string) json_encode([
            'id' => $delivery->id,
            'event' => $delivery->event,
            'created' => now()->toIso8601String(),
            'data' => $delivery->payload,
        ]);
        $timestamp = (string) now()->getTimestamp();
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, $endpoint->secret);

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'X-Webhook-Event' => $delivery->event,
            'X-Webhook-Id' => (string) $delivery->id,
            'X-Webhook-Timestamp' => $timestamp,
            'X-Webhook-Signature' => 'sha256='.$signature,
        ])->withBody($body, 'application/json')->post($endpoint->url);

        return [$response->status(), $response->body()];
    }

    /**
     * A human-readable Slack message for the event.
     */
    private function slackText(TenantWebhookDelivery $delivery): string
    {
        $data = $delivery->payload;

        if (str_starts_with($delivery->event, 'donation.')) {
            $amount = Number::currency(((int) ($data['amount'] ?? 0)) / 100, (string) ($data['currency'] ?? 'USD'));
            $campaign = $data['campaign_title'] ?? 'a campaign';

            return "💚 New donation: {$amount} to {$campaign}";
        }

        if ($delivery->event === 'donor.created') {
            return '🎉 New donor: '.($data['name'] ?? 'Someone');
        }

        return 'Event: '.$delivery->event;
    }
}
