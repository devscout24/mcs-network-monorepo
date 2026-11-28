<?php

namespace App\Jobs;

use App\Mail\JobCompletedMail;
use App\Models\Job;
use App\Models\Review;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendReviewRequestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $jobId,
        public ?int $reviewId = null
    ) {}

    public function handle(): void
    {
        $job = Job::with(['booking.items.service', 'booking.vehicle', 'engineer.user', 'inspection'])->find($this->jobId);
        if (!$job || !$job->booking) {
            return;
        }

        $review = $this->reviewId ? Review::find($this->reviewId) : null;

        Mail::to($job->booking->customer_email)
            ->send(new JobCompletedMail($job, $review));
    }
}
