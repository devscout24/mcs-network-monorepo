<?php

namespace App\Mail;

use App\Models\PayoutRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PayoutProcessedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public PayoutRequest $payoutRequest
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your Payout #{$this->payoutRequest->reference_number} Has Been Processed",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payout-processed',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
