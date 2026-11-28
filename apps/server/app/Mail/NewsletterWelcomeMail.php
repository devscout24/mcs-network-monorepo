<?php

namespace App\Mail;

use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewsletterWelcomeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Subscriber $subscriber
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to the MCS Network Newsletter - UK Leisure Vehicle Servicing',
        );
    }

    public function content(): Content
    {
        $token = base64_encode($this->subscriber->email . '|' . $this->subscriber->id);
        $unsubscribeUrl = url('/api/newsletter/unsubscribe?token=' . urlencode($token));

        return new Content(
            view: 'emails.newsletter-welcome',
            with: [
                'unsubscribeUrl' => $unsubscribeUrl,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
