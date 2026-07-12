<?php

namespace App\Support\Channels;

/**
 * Resolves a {@see Channel} adapter by key. Only email is wired today; sms,
 * whatsapp and push are recognised but unavailable until a provider is added.
 */
class ChannelManager
{
    public const EMAIL = 'email';

    /** Channels that exist as concepts but have no working adapter yet. */
    public const PENDING = ['sms', 'whatsapp', 'push'];

    public function __construct(private EmailChannel $email) {}

    /**
     * The adapter for a channel key, or null when unsupported/unavailable.
     */
    public function for(string $channel): ?Channel
    {
        return match ($channel) {
            self::EMAIL => $this->email,
            default => null,
        };
    }
}
