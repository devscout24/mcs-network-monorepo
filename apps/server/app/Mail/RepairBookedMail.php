<?php

namespace App\Mail;

use App\Models\Job;
use App\Models\RepairAppointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RepairBookedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Job $job,
        public RepairAppointment $appointment
    ) {}

    public function envelope(): Envelope
    {
        $ref = $this->job->booking?->reference ?? 'MCS-' . $this->job->id;
        return new Envelope(
            subject: "Your repair is booked - [{$ref}]",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.repair-booked',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}

