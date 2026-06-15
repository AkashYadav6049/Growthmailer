<?php

namespace App\Mail;

use App\Models\ReplyDraft;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReplyDraftEmail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ReplyDraft $replyDraft)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->replyDraft->subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reply-draft');
    }
}
