<?php

namespace App\Support\Channels;

use App\Mail\TenantNotificationMail;
use App\Models\Donor;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Email delivery via the tenant's branded {@see TenantNotificationMail}. Respects
 * donor opt-out and appends a one-click unsubscribe link.
 */
class EmailChannel implements Channel
{
    public function isAvailable(): bool
    {
        return true;
    }

    public function send(Donor $donor, string $subject, string $body): bool
    {
        if ($donor->email_opt_out || empty($donor->email)) {
            return false;
        }

        $tenant = tenant();
        $unsubscribeUrl = $tenant->url('/unsubscribe/'.$donor->unsubscribeToken());

        try {
            Mail::to((string) $donor->email)->queue(new TenantNotificationMail(
                $subject,
                $body,
                (string) $tenant->name,
                $tenant->branding(),
                $tenant->emailSettings(),
                $unsubscribeUrl,
            ));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
