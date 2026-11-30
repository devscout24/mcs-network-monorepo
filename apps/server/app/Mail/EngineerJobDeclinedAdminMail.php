<?php

namespace App\Mail;

use App\Models\Engineer;
use App\Models\Job;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EngineerJobDeclinedAdminMail extends Mailable
{
    public function __construct(
        public Job $job,
        public ?Engineer $engineer,
        public string $reason
    ) {}

    public function envelope(): Envelope
    {
        $ref = $this->job->booking?->reference ?? ('#' . $this->job->id);

        return new Envelope(
            subject: "Action Required: Job {$ref} Declined by Engineer",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-job-declined',
            with: [
                'job' => $this->job,
                'engineer' => $this->engineer,
                'reason' => $this->reason,
                'adminJobUrl' => rtrim(config('app.url'), '/') . '/admin/jobs/' . $this->job->id,
            ]
        );
    }
}
