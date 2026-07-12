<?php

namespace App\Actions;

use App\Mail\TenantNotificationMail;
use App\Models\Donor;
use App\Models\EmailCampaign;
use App\Models\Message;
use App\Support\TenantEmailTemplates;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Renders and queues a marketing broadcast to every contactable donor in its
 * segment, logging one {@see Message} per recipient and respecting opt-outs.
 * Merge tags: {{ donor_name }}, {{ first_name }}, {{ organization }}.
 */
class SendEmailCampaign
{
    public function handle(EmailCampaign $campaign): void
    {
        $tenant = tenant();
        $settings = $tenant->emailSettings();
        $branding = $tenant->branding();
        $organization = (string) $tenant->name;

        $campaign->update(['status' => EmailCampaign::STATUS_SENDING]);

        $sent = 0;
        $total = 0;

        $campaign->recipientDonors()
            ->select(['id', 'name', 'email', 'unsubscribe_token'])
            ->chunkById(200, function ($donors) use ($campaign, $settings, $branding, $organization, &$sent, &$total): void {
                foreach ($donors as $donor) {
                    $total++;
                    $status = $this->deliver($campaign, $donor, $settings, $branding, $organization)
                        ? Message::STATUS_SENT
                        : Message::STATUS_FAILED;

                    if ($status === Message::STATUS_SENT) {
                        $sent++;
                    }

                    Message::create([
                        'email_campaign_id' => $campaign->id,
                        'donor_id' => $donor->id,
                        'channel' => Message::CHANNEL_EMAIL,
                        'to_address' => (string) $donor->email,
                        'status' => $status,
                        'sent_at' => now(),
                    ]);
                }
            });

        $campaign->update([
            'status' => EmailCampaign::STATUS_SENT,
            'recipients_count' => $total,
            'sent_count' => $sent,
            'sent_at' => now(),
        ]);
    }

    /**
     * @param  array{enabled: bool, from_name: string, from_address: string|null, reply_to: string|null}  $settings
     * @param  array<string, mixed>  $branding
     */
    private function deliver(EmailCampaign $campaign, Donor $donor, array $settings, array $branding, string $organization): bool
    {
        $context = [
            'donor_name' => (string) $donor->name,
            'first_name' => Str::of((string) $donor->name)->trim()->explode(' ')->first() ?: (string) $donor->name,
            'organization' => $organization,
        ];

        $subject = TenantEmailTemplates::render($campaign->subject, $context);
        $body = TenantEmailTemplates::render($campaign->body, $context);
        $unsubscribeUrl = tenant()->url('/unsubscribe/'.$donor->unsubscribeToken());

        try {
            Mail::to((string) $donor->email)->queue(new TenantNotificationMail(
                $subject,
                $body,
                $organization,
                $branding,
                $settings,
                $unsubscribeUrl,
            ));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
