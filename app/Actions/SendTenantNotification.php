<?php

namespace App\Actions;

use App\Mail\TenantNotificationMail;
use App\Models\EmailTemplate;
use App\Support\TenantEmailTemplates;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Renders and queues one of the tenant's transactional emails. Respects the
 * tenant's master email switch and the per-template enabled flag. Never throws —
 * a mail failure must not block the donation flow that triggered it.
 */
class SendTenantNotification
{
    /**
     * @param  array<string, string>  $context  merge-tag values
     * @param  string|array<int, string>  $to
     */
    public function handle(string $key, array $context, string|array $to): void
    {
        $tenant = tenant();
        $settings = $tenant->emailSettings();

        if (! $settings['enabled'] || ! TenantEmailTemplates::has($key)) {
            return;
        }

        $template = EmailTemplate::resolve($key);

        if (! $template['enabled']) {
            return;
        }

        $subject = TenantEmailTemplates::render($template['subject'], $context);
        $body = TenantEmailTemplates::render($template['body'], $context);

        try {
            Mail::to($to)->queue(new TenantNotificationMail(
                $subject,
                $body,
                (string) $tenant->name,
                $tenant->branding(),
                $settings,
            ));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
