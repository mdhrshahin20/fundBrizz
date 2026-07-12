<?php

namespace App\Support\Channels;

use App\Models\Donor;

/**
 * A messaging channel adapter. Email is implemented today; SMS/WhatsApp/push are
 * reserved behind this interface, gated on provider credentials + feature flags.
 */
interface Channel
{
    /**
     * Deliver a rendered message to a donor. Returns whether it was sent.
     */
    public function send(Donor $donor, string $subject, string $body): bool;

    /**
     * Whether this channel is configured and usable for the current tenant.
     */
    public function isAvailable(): bool;
}
