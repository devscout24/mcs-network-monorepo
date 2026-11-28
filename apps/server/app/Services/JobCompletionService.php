<?php

namespace App\Services;

use App\Jobs\SendReviewRequestJob;
use App\Models\Earning;
use App\Models\Engineer;
use App\Models\Job;
use App\Models\Review;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class JobCompletionService
{
    public function __construct(
        protected StripePaymentService $stripeService
    ) {}

    /**
     * Complete job: transition status, capture Stripe funds, create earning, sync metrics, and issue review token.
     *
     * @return array{job: Job, review: Review, earning: Earning, review_token: string}
     */
    public function completeJob(Job $job, Engineer $engineer, ?float $captureAmount = null, ?string $notes = null): array
    {
        return DB::transaction(function () use ($job, $engineer, $captureAmount, $notes) {
            $job->update([
                'status' => 'completed',
                'completed_at' => now(),
                'engineer_notes' => $notes,
            ]);

            if ($job->booking) {
                $this->stripeService->capturePayment($job->booking, $captureAmount);
                $job->booking->update(['status' => 'completed']);
            }

            $gross = $job->booking ? (float) $job->booking->total_amount : 0.00;
            $feePercent = (float) SiteSetting::get('platform_fee_percent', 15);
            $platformFee = round($gross * ($feePercent / 100), 2);
            $net = $gross - $platformFee;

            $earning = Earning::firstOrCreate(
                [
                    'engineer_id' => $engineer->id,
                    'job_id' => $job->id,
                ],
                [
                    'gross_amount' => $gross,
                    'platform_fee' => $platformFee,
                    'net_amount' => $net,
                    'status' => 'available',
                ]
            );

            $engineer->syncPerformanceMetrics();

            $token = Str::random(60);
            $review = Review::create([
                'job_id' => $job->id,
                'engineer_id' => $engineer->id,
                'token' => $token,
                'is_published' => false,
            ]);

            SendReviewRequestJob::dispatch($job->id, $review->id);

            \Illuminate\Support\Facades\Log::info('Job completed and funds captured', [
                'job_id' => $job->id,
                'engineer_id' => $engineer->id,
                'booking_id' => $job->booking_id,
                'gross_amount' => $gross,
                'platform_fee' => $platformFee,
                'net_amount' => $net,
                'capture_amount' => $captureAmount,
            ]);

            return [
                'job' => $job,
                'review' => $review,
                'earning' => $earning,
                'review_token' => $token,
            ];
        });
    }
}
