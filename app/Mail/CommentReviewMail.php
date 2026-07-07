<?php

namespace App\Mail;

use App\Actions\NotifyCommentModerators;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Notifies a blog moderator that a new comment is awaiting review. Constructed
 * with a flat data array so it queues cleanly. Sent by
 * {@see NotifyCommentModerators}.
 */
class CommentReviewMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array{post_title: string, author: string, excerpt: string, moderate_url: string}  $data
     */
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'New comment awaiting review');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.comment-review', with: $this->data);
    }
}
