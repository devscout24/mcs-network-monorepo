<?php

namespace App\Mail;

use App\Models\Job;
use App\Models\RepairProof;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RepairCompleteMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Job $job,
        public ?RepairProof $proof,
        public string $reviewToken
    ) {}

    public function envelope(): Envelope
    {
        $ref = $this->job->booking?->reference ?? 'MCS-' . $this->job->id;
        return new Envelope(
            subject: "Your repair is complete - [{$ref}]",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.repair-complete',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}

