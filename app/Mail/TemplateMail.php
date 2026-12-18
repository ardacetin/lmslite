<?php

namespace App\Mail;

use App\Support\Markdown;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/** A rendered lifecycle email: subject and Markdown body with placeholders already filled in. */
class TemplateMail extends Mailable
{
    public function __construct(
        public string $subjectLine,
        public string $bodyMarkdown,
        public ?string $unsubscribeUrl = null,
        public ?string $unsubscribeLabel = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.template',
            text: 'emails.template-text',
            with: [
                'html' => Markdown::render($this->bodyMarkdown),
                'text' => $this->bodyMarkdown,
                'unsubscribeUrl' => $this->unsubscribeUrl,
                'unsubscribeLabel' => $this->unsubscribeLabel,
            ],
        );
    }

    public function headers(): Headers
    {
        return new Headers(
            text: $this->unsubscribeUrl ? ['List-Unsubscribe' => '<'.$this->unsubscribeUrl.'>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click'] : [],
        );
    }
}
