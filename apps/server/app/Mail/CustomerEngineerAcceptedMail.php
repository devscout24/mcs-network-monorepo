<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\Engineer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomerEngineerAcceptedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public Engineer $engineer
    ) {}

    public function envelope(): Envelope
    {
        $engineerName = $this->engineer->user?->name ?? 'Your Engineer';
        return new Envelope(
            subject: "{$engineerName} Has Confirmed Your Appointment - [{$this->booking->reference}]",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.customer-engineer-accepted',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}

