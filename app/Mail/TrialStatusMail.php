<?php

namespace App\Mail;

use App\Console\Commands\ProcessTrials;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A trial-lifecycle email (reminder that the trial is ending, or a payment-
 * required notice once it has). Constructed with a flat data array so it queues
 * cleanly. Sent by {@see ProcessTrials}.
 */
class TrialStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array{workspace: string, subject: string, heading: string, body: string, days_left: int, billing_url: string}  $data
     */
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->data['subject']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.trial-status', with: $this->data);
    }
}
