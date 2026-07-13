<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A branded transactional email for a tenant (donor thank-you, owner alert, …).
 * Constructed with already-rendered subject + body text and the tenant's branding
 * + from settings, so it queues cleanly and matches the editor preview exactly.
 */
class TenantNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array{primary_color?: string, logo_url?: string|null, email_header_url?: string|null}  $branding
     * @param  array{enabled: bool, from_name: string, from_address: string|null, reply_to: string|null}  $settings
     */
    public function __construct(
        public string $subjectLine,
        public string $bodyText,
        public string $organization,
        public array $branding,
        public array $settings,
        public ?string $unsubscribeUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine,
            from: $this->settings['from_address'] !== null
                ? new Address($this->settings['from_address'], $this->settings['from_name'])
                : null,
            replyTo: $this->settings['reply_to'] !== null
                ? [new Address($this->settings['reply_to'])]
                : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.notification',
            with: [
                'bodyText' => $this->bodyText,
                'organization' => $this->organization,
                'branding' => $this->branding,
                'unsubscribeUrl' => $this->unsubscribeUrl,
                // Resolved from the active tenant at render time so every caller
                // gets the plan-gated white-label footer without threading it in.
                'whiteLabel' => tenant()->whiteLabel(),
            ],
        );
    }
}
