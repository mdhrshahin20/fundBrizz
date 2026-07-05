<?php

namespace App\Mail;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Emails a donor their tax receipt with the PDF attached. Constructed with a flat
 * data array (see ReceiptController::receiptData) so it queues cleanly.
 */
class ReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your donation receipt '.$this->data['reference'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.receipt',
            with: $this->data,
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $pdf = Pdf::loadView('receipts.pdf', $this->data);

        return [
            Attachment::fromData(fn (): string => $pdf->output(), $this->data['reference'].'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
