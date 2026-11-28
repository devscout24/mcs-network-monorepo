<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentFailedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public ?string $errorMessage = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Action Required: Payment Pre-Authorization Unsuccessful - MCS Network [{$this->booking->reference}]",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-failed',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
