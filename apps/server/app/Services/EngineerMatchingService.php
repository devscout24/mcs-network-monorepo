<?php

namespace App\Services;

use App\Mail\CustomerEngineerAssignedMail;
use App\Mail\EngineerJobAssignedMail;
use App\Models\Booking;
use App\Models\Engineer;
use App\Models\Job;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EngineerMatchingService
{
    public function __construct(
        protected AvailabilityService $availabilityService
    ) {}

    /**
     * Match and automatically assign best-fit engineer for a booking.
     */
    public function matchAndAssignEngineer(Booking $booking, array $options = []): ?Engineer
    {
        // Idempotency: If a job has already been created for this booking, return existing engineer
        $existingJob = Job::where('booking_id', $booking->id)->first();
        if ($existingJob) {
            return $existingJob->engineer;
        }

        $referredEngineerId = $options['referred_engineer_id'] ?? null;
        $isFlyerBooking = (bool) ($options['is_flyer_booking'] ?? false);

        // Detect flyer or engineer referral metadata embedded in booking notes
        if (! $referredEngineerId && $booking->notes && preg_match('/\[REF:eng=(\d+):flyer=([01])\]/', $booking->notes, $matches)) {
            $referredEngineerId = (int) $matches[1];
            $isFlyerBooking = $matches[2] === '1';
        }

        $isReferral = ! empty($referredEngineerId) || $isFlyerBooking;

        $covering = $this->availabilityService->findCoveringEngineers($booking->customer_postcode);
        $bookingDateStr = Carbon::parse($booking->preferred_date)->format('Y-m-d');
        $preferredSlot = $booking->preferred_time_slot;

        if (empty($covering)) {
            // Create unassigned job for manual admin dispatch
            Job::create([
                'booking_id' => $booking->id,
                'engineer_id' => null,
                'status' => 'new',
                'is_referral' => $isReferral,
                'is_flyer_booking' => $isFlyerBooking,
                'referred_engineer_id' => $referredEngineerId,
                'referred_unavailable_reason' => $this->describeWhyReferredEngineerIsUnavailable($referredEngineerId, $covering),
            ]);

            return null;
        }

        // Check if referred engineer covers this customer and is available on that exact date & slot
        $chosenEngineer = null;
        $referredUnavailableReason = null;
        if ($referredEngineerId) {
            foreach ($covering as $cov) {
                if ($cov['engineer']->id == $referredEngineerId) {
                    if ($this->availabilityService->isEngineerAvailableOnDateSlot($cov['engineer'], $bookingDateStr, $preferredSlot)) {
                        $chosenEngineer = $cov['engineer'];
                        break;
                    }
                }
            }

            // Requested engineer cannot take it: hand over to the nearest engineer who is genuinely free.
            // If nobody is free, the job stays unassigned for the Super Admin instead of double-booking someone.
            if (! $chosenEngineer) {
                $referredUnavailableReason = $this->describeWhyReferredEngineerIsUnavailable($referredEngineerId, $covering);
                $chosenEngineer = $this->availabilityService->findNearestFreeEngineer(
                    $booking->customer_postcode,
                    $bookingDateStr,
                    $preferredSlot,
                    (int) $referredEngineerId
                );
            }
        }

        if (! $chosenEngineer && ! $referredEngineerId) {
            // If caller specifies referral_only (e.g. standard checkout), do not auto-match
            if (! empty($options['referral_only']) && ! $isReferral) {
                Job::create([
                    'booking_id' => $booking->id,
                    'engineer_id' => null,
                    'status' => 'new',
                    'is_referral' => false,
                    'is_flyer_booking' => false,
                ]);

                return null;
            }

            // Filter engineers genuinely available in their diary on that date & time slot
            $candidates = array_filter($covering, function ($item) use ($bookingDateStr, $preferredSlot) {
                return $this->availabilityService->isEngineerAvailableOnDateSlot(
                    $item['engineer'],
                    $bookingDateStr,
                    $preferredSlot
                );
            });

            if (empty($candidates)) {
                $candidates = $covering; // Fallback to nearest covering
            }

            // Rank by lowest distance, then highest rating
            usort($candidates, function ($a, $b) {
                if ($a['distance_miles'] == $b['distance_miles']) {
                    return $b['engineer']->average_rating <=> $a['engineer']->average_rating;
                }

                return $a['distance_miles'] <=> $b['distance_miles'];
            });

            $chosenCandidate = reset($candidates);
            $chosenEngineer = $chosenCandidate ? $chosenCandidate['engineer'] : null;
        }

        if (! $chosenEngineer) {
            Job::create([
                'booking_id' => $booking->id,
                'engineer_id' => null,
                'status' => 'new',
                'is_referral' => $isReferral,
                'is_flyer_booking' => $isFlyerBooking,
                'referred_engineer_id' => $referredEngineerId,
                'referred_unavailable_reason' => $referredUnavailableReason,
            ]);

            Log::info("Booking {$booking->reference} routed to unassigned dispatch queue (awaiting Super Admin allocation).");

            return null;
        }

        // Create job for chosen engineer
        $job = Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $chosenEngineer->id,
            'status' => 'new',
            'is_referral' => $isReferral,
            'is_flyer_booking' => $isFlyerBooking,
            'referred_engineer_id' => $referredEngineerId,
            'referred_unavailable_reason' => $referredUnavailableReason,
            'auto_reassigned_at' => $referredUnavailableReason ? now() : null,
        ]);

        $booking->update([
            'status' => 'assigned',
        ]);

        if (! empty($booking->customer_email)) {
            try {
                Mail::to($booking->customer_email)->send(new CustomerEngineerAssignedMail($booking, $chosenEngineer));
            } catch (\Throwable $e) {
                Log::warning("Failed to dispatch CustomerEngineerAssignedMail for booking #{$booking->id}: ".$e->getMessage());
            }
        }

        if ($chosenEngineer && $chosenEngineer->user && $chosenEngineer->user->email) {
            try {
                Mail::to($chosenEngineer->user->email)->send(new EngineerJobAssignedMail($chosenEngineer, $job));
            } catch (\Throwable $e) {
                Log::warning("Failed to dispatch EngineerJobAssignedMail for job #{$job->id}: ".$e->getMessage());
            }
        }

        return $chosenEngineer;
    }

    /**
     * Explain, in words the Super Admin sees on the dashboard, why the requested engineer could not take the job.
     *
     * @param  list<array{engineer: Engineer, distance_miles: float}>  $covering
     */
    private function describeWhyReferredEngineerIsUnavailable(?int $referredEngineerId, array $covering): ?string
    {
        if (! $referredEngineerId) {
            return null;
        }

        $engineer = Engineer::with('user')->find($referredEngineerId);
        if (! $engineer || ! $engineer->is_available || ! $engineer->user?->is_active) {
            return 'Engineer is switched off (not taking jobs)';
        }

        $coversPostcode = collect($covering)->contains(fn (array $item) => $item['engineer']->id === $engineer->id);

        return $coversPostcode
            ? 'Not free in their diary on this date and time'
            : 'Does not cover this postcode';
    }
}
