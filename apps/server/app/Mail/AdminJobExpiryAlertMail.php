<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\Job;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AdminJobExpiryAlertMail extends Mailable
{
    public function __construct(
        public string $alertType,
        public Booking $booking,
        public ?Job $job = null,
        public string $details = ''
    ) {}

    public function envelope(): Envelope
    {
        $ref = $this->booking->reference ?? ('#' . $this->booking->id);

        $subject = $this->alertType === 'unaccepted_job'
            ? "Action Required: Job {$ref} Unaccepted by Engineer (24h+)"
            : "Action Required: Payment Hold Expiring Soon for {$ref}";

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        $adminUrl = $this->job
            ? rtrim(config('app.url'), '/') . '/admin/jobs/' . $this->job->id
            : rtrim(config('app.url'), '/') . '/admin/bookings/' . $this->booking->id;

        return new Content(
            view: 'emails.admin-job-expiry-alert',
            with: [
                'alertType' => $this->alertType,
                'booking' => $this->booking,
                'job' => $this->job,
                'details' => $this->details,
                'adminUrl' => $adminUrl,
            ]
        );
    }
}
