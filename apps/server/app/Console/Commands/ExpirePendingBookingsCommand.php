<?php

namespace App\Console\Commands;

use App\Mail\AdminJobExpiryAlertMail;
use App\Models\Booking;
use App\Models\Job;
use App\Models\SiteSetting;
use App\Services\StripePaymentService;
use App\Support\Company;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ExpirePendingBookingsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bookings:expire-pending
        {--minutes=30 : Age in minutes after which unconfirmed drafts expire}
        {--unaccepted-hours=24 : Age in hours after which an unaccepted assigned job triggers an Admin alert}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up abandoned pending booking drafts and cancel stale payment pre-authorizations';

    public function __construct(
        protected StripePaymentService $stripeService
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $minutes = (int) $this->option('minutes');
        $cutoffTime = now()->subMinutes($minutes);

        $this->info("Scanning for abandoned booking drafts older than {$minutes} minutes (before {$cutoffTime->toDateTimeString()})...");

        // 1. Expire unconfirmed pending drafts
        $stalePending = Booking::where('status', 'pending')
            ->where('payment_status', 'pending')
            ->where('created_at', '<', $cutoffTime)
            ->get();

        $expiredCount = 0;
        foreach ($stalePending as $booking) {
            $this->line("Expiring draft [{$booking->reference}] created at {$booking->created_at}...");

            if ($booking->stripe_payment_intent_id) {
                $this->stripeService->cancelHold($booking, 'abandoned_session');
            }

            $booking->update([
                'status' => 'cancelled',
                'payment_status' => 'failed',
                'notes' => ($booking->notes ? $booking->notes . "\n" : '') . "System: Auto-expired after {$minutes}m of inactivity without payment pre-auth.",
            ]);

            $expiredCount++;
        }

        $this->info("Successfully expired {$expiredCount} abandoned booking draft(s).");

        $adminEmail = SiteSetting::get('admin_notification_email') ?: Company::email();

        // 2. Scan for authorized holds approaching Stripe's 7-day expiration limit (> 6 days old and still uncaptured)
        $holdsNearExpiry = Booking::with('job.engineer.user')
            ->where('payment_status', 'authorized')
            ->whereIn('status', ['confirmed', 'assigned'])
            ->where('created_at', '<', now()->subDays(6))
            ->get();

        if ($holdsNearExpiry->isNotEmpty()) {
            $this->warn("Found {$holdsNearExpiry->count()} active authorized hold(s) approaching 7-day card expiration window:");
            foreach ($holdsNearExpiry as $holdingBooking) {
                $msg = "Booking [{$holdingBooking->reference}] card hold was created on {$holdingBooking->created_at->toDateString()} (>6 days ago). Please capture or renew the hold before Stripe's 7-day window expires.";
                $this->warn(" - ALERT: {$msg}");
                Log::warning("ALERT: {$msg}", [
                    'booking_id' => $holdingBooking->id,
                    'reference' => $holdingBooking->reference,
                    'stripe_payment_intent_id' => $holdingBooking->stripe_payment_intent_id,
                ]);

                if ($adminEmail && Cache::add("admin_expiry_alert_hold_{$holdingBooking->id}", true, now()->addHours(24))) {
                    try {
                        Mail::to($adminEmail)->send(new AdminJobExpiryAlertMail(
                            alertType: 'payment_hold_expiring',
                            booking: $holdingBooking,
                            job: $holdingBooking->job,
                            details: $msg,
                        ));
                    } catch (\Throwable $e) {
                        Log::warning("Failed to dispatch AdminJobExpiryAlertMail for hold #{$holdingBooking->id}: " . $e->getMessage());
                    }
                }
            }
        }

        // 3. Scan for assigned jobs left unaccepted past threshold (default 24h) and alert Admin for reassignment
        $unacceptedHours = max(1, (int) $this->option('unaccepted-hours'));
        $unacceptedJobs = Job::with(['booking', 'engineer.user'])
            ->where('status', 'new')
            ->whereNotNull('engineer_id')
            ->where('created_at', '<', now()->subHours($unacceptedHours))
            ->get();

        if ($unacceptedJobs->isNotEmpty()) {
            $this->warn("Found {$unacceptedJobs->count()} assigned job(s) unaccepted for >{$unacceptedHours}h:");
            foreach ($unacceptedJobs as $staleJob) {
                if (!$staleJob->booking) {
                    continue;
                }
                $engineerName = $staleJob->engineer?->user?->name ?? 'Assigned Engineer';
                $msg = "Job [{$staleJob->booking->reference}] was assigned to {$engineerName} over {$unacceptedHours} hours ago and has still not been accepted. Please follow up or reassign the job.";
                $this->warn(" - ALERT: {$msg}");
                Log::warning("ALERT: {$msg}", [
                    'job_id' => $staleJob->id,
                    'booking_id' => $staleJob->booking_id,
                    'engineer_id' => $staleJob->engineer_id,
                ]);

                if ($adminEmail && Cache::add("admin_expiry_alert_unaccepted_{$staleJob->id}", true, now()->addHours(24))) {
                    try {
                        Mail::to($adminEmail)->send(new AdminJobExpiryAlertMail(
                            alertType: 'unaccepted_job',
                            booking: $staleJob->booking,
                            job: $staleJob,
                            details: $msg,
                        ));
                    } catch (\Throwable $e) {
                        Log::warning("Failed to dispatch AdminJobExpiryAlertMail for unaccepted job #{$staleJob->id}: " . $e->getMessage());
                    }
                }
            }
        }

        return Command::SUCCESS;
    }
}
