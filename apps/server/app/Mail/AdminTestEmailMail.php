<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminTestEmailMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public array $diagnostics = []
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'MCS Network — SMTP Test Email Verification',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-test-email',
            with: [
                'diagnostics' => $this->diagnostics,
                'sentAt' => now()->format('d M Y, H:i:s T'),
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
