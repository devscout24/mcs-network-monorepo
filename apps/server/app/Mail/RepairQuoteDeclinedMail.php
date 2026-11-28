<?php

namespace App\Mail;

use App\Models\RepairQuote;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RepairQuoteDeclinedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public RepairQuote $quote
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "The customer declined your quote - [{$this->quote->quote_reference}]",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.repair-quote-declined',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}

