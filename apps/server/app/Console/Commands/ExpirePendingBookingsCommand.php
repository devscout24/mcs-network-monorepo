<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Services\StripePaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExpirePendingBookingsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bookings:expire-pending {--minutes=30 : Age in minutes after which unconfirmed drafts expire}';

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

        // 2. Scan for authorized holds approaching Stripe's 7-day expiration limit (> 6 days old and still uncaptured)
        $holdsNearExpiry = Booking::where('payment_status', 'authorized')
            ->whereIn('status', ['confirmed', 'assigned'])
            ->where('created_at', '<', now()->subDays(6))
            ->get();

        if ($holdsNearExpiry->isNotEmpty()) {
            $this->warn("Found {$holdsNearExpiry->count()} active authorized hold(s) approaching 7-day card expiration window:");
            foreach ($holdsNearExpiry as $holdingBooking) {
                $msg = "ALERT: Booking [{$holdingBooking->reference}] card hold was created on {$holdingBooking->created_at->toDateString()} (>6 days ago). Hold must be captured or renewed before 7 days.";
                $this->warn(" - {$msg}");
                Log::warning($msg, [
                    'booking_id' => $holdingBooking->id,
                    'reference' => $holdingBooking->reference,
                    'stripe_payment_intent_id' => $holdingBooking->stripe_payment_intent_id,
                ]);
            }
        }

        return Command::SUCCESS;
    }
}
