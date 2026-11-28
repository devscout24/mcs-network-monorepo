<?php

namespace App\Mail;

use App\Models\EngineerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EngineerApplicationReceivedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public EngineerApplication $application
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'We Received Your Application - MCS Network Engineer Partnership',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.engineer-application-received',
            with: [
                'application' => $this->application,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
