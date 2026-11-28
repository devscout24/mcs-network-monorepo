<?php

namespace App\Mail;

use App\Models\Engineer;
use App\Models\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EngineerJobAssignedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Engineer $engineer,
        public Job $job
    ) {}

    public function envelope(): Envelope
    {
        $this->job->loadMissing(['booking.items.service', 'booking.vehicle']);
        $bookingRef = $this->job->booking->reference ?? "JOB-{$this->job->id}";
        $serviceName = $this->job->booking?->items->first()?->service->name ?? 'Motorhome Service';

        return new Envelope(
            subject: "New Job Dispatched: {$bookingRef} - {$serviceName}",
        );
    }

    public function content(): Content
    {
        $this->job->loadMissing(['booking.items.service', 'booking.vehicle']);
        $this->engineer->loadMissing('user');

        $frontendUrl = rtrim(config('services.frontend_url', 'http://localhost:3000'), '/');
        $jobsUrl = "{$frontendUrl}/dashboard/jobs";

        return new Content(
            view: 'emails.engineer-job-assigned',
            with: [
                'engineer' => $this->engineer,
                'job' => $this->job,
                'booking' => $this->job->booking,
                'jobsUrl' => $jobsUrl,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
