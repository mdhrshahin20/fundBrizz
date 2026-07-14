<?php

namespace App\Support\Push;

use App\Models\PushSubscription as PushSubscriptionModel;
use App\Support\PlatformSettings;
use Illuminate\Support\Facades\Crypt;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

/**
 * Delivers web-push notifications to stored browser subscriptions using the
 * platform's VAPID keys (via minishlink/web-push). Expired subscriptions are
 * pruned automatically. Resolved from the container so it can be faked in tests.
 */
class PushSender
{
    /**
     * Whether the platform has VAPID keys configured (delivery is possible).
     */
    public function configured(): bool
    {
        return $this->publicKey() !== null && $this->privateKey() !== null;
    }

    /**
     * The VAPID public key (safe to expose to the browser).
     */
    public function publicKey(): ?string
    {
        $key = (string) PlatformSettings::get('vapid_public_key');

        return $key !== '' ? $key : null;
    }

    /**
     * Deliver a notification to each subscription. Returns the number of
     * successful deliveries; silently prunes subscriptions the push service
     * reports as gone (404/410).
     *
     * @param  iterable<PushSubscriptionModel>  $subscriptions
     */
    public function send(iterable $subscriptions, string $title, string $body, ?string $url = null): int
    {
        if (! $this->configured()) {
            return 0;
        }

        $webPush = new WebPush(['VAPID' => [
            'subject' => (string) PlatformSettings::get('vapid_subject'),
            'publicKey' => (string) $this->publicKey(),
            'privateKey' => (string) $this->privateKey(),
        ]]);

        $payload = (string) json_encode(array_filter([
            'title' => $title,
            'body' => $body,
            'url' => $url,
        ], fn ($value): bool => $value !== null && $value !== ''));

        /** @var array<string, PushSubscriptionModel> $byEndpoint */
        $byEndpoint = [];

        foreach ($subscriptions as $subscription) {
            $byEndpoint[$subscription->endpoint] = $subscription;
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'keys' => [
                        'p256dh' => $subscription->public_key,
                        'auth' => $subscription->auth_token,
                    ],
                ]),
                $payload,
            );
        }

        $sent = 0;

        foreach ($webPush->flush() as $report) {
            if ($report->isSuccess()) {
                $sent++;

                continue;
            }

            if ($report->isSubscriptionExpired()) {
                ($byEndpoint[$report->getEndpoint()] ?? null)?->delete();
            }
        }

        return $sent;
    }

    private function privateKey(): ?string
    {
        $stored = PlatformSettings::get('vapid_private_key');

        if (! is_string($stored) || $stored === '') {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (Throwable) {
            return null;
        }
    }
}
