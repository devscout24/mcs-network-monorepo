<?php

namespace App\Http\Controllers\Api\Booking;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmBookingRequest;
use App\Http\Requests\CreateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Mail\BookingConfirmedMail;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Engineer;
use App\Models\Job;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Vehicle;
use App\Services\AvailabilityService;
use App\Services\EngineerMatchingService;
use App\Services\StripePaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function __construct(
        protected StripePaymentService $stripeService,
        protected EngineerMatchingService $matchingService,
        protected AvailabilityService $availabilityService
    ) {}

    /**
     * Create a new booking draft and initialize Stripe PaymentIntent.
     */
    public function store(CreateBookingRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // 1. Fetch requested services to calculate total
        $services = Service::whereIn('id', $validated['service_ids'])->get();
        if ($services->isEmpty()) {
            return $this->errorResponse('No valid services selected.', 422);
        }

        $totalAmount = (float) $services->sum('price_from');
        if ($totalAmount <= 0) {
            $totalAmount = 50.00; // Standard diagnostic / inspection hold for Price TBC
        }
        $depositAmount = $totalAmount; // Pre-auth hold covers full booking amount

        // 2. For QR / direct engineer bookings, strictly validate postcode coverage & live diary availability
        $refSlug = ! empty($validated['engineer_slug'])
            ? trim((string) $validated['engineer_slug'])
            : (! empty($validated['referral_code']) ? trim((string) $validated['referral_code']) : null);

        $referredEngineer = null;
        if ($refSlug) {
            $referredEngineer = Engineer::whereRaw('LOWER(slug) = ?', [strtolower($refSlug)])
                ->orWhere('id', is_numeric($refSlug) ? (int) $refSlug : 0)
                ->with(['user', 'schedules', 'scheduleOverrides'])
                ->first();

            if ($referredEngineer) {
                $engName = $referredEngineer->user?->name ?? 'the selected engineer';
                $coords = $this->availabilityService->geocodePostcode($validated['customer_postcode']);
                $coverage = $this->availabilityService->engineerCoversPostcode(
                    $referredEngineer,
                    $validated['customer_postcode'],
                    $coords
                );

                if (! $coverage['covered']) {
                    return $this->errorResponse(
                        "{$engName} does not cover postcode ".strtoupper(trim($validated['customer_postcode'])).'.',
                        422
                    );
                }

                // If the chosen engineer is not free, accept the booking only when a nearby engineer can take it.
                // EngineerMatchingService then assigns that engineer once payment is authorised.
                $isReferredEngineerFree = $referredEngineer->user?->is_active
                    && $this->availabilityService->isEngineerAvailableOnDateSlot(
                        $referredEngineer,
                        $validated['preferred_date'],
                        $validated['preferred_time_slot']
                    );

                if (! $isReferredEngineerFree && ! $this->availabilityService->findNearestFreeEngineer(
                    $validated['customer_postcode'],
                    $validated['preferred_date'],
                    $validated['preferred_time_slot'],
                    $referredEngineer->id
                )) {
                    return $this->errorResponse(
                        "The selected date and time slot are not available in {$engName}'s diary, and no nearby engineer is free then. Please choose another available slot.",
                        422
                    );
                }
            }
        }

        return DB::transaction(function () use ($validated, $services, $totalAmount, $depositAmount, $referredEngineer) {
            // Generate unique reference e.g. MCS-2026-9812
            $reference = 'MCS-'.date('Y').'-'.strtoupper(Str::random(5));

            $notes = $validated['notes'] ?? null;
            $referredEngineerId = $referredEngineer?->id;
            $isFlyerBooking = ! empty($validated['is_flyer_booking']);

            if ($referredEngineerId) {
                $refTag = "[REF:eng={$referredEngineerId}:flyer=".($isFlyerBooking ? '1' : '0').']';
                $notes = $notes ? "{$refTag}\n{$notes}" : $refTag;
            }

            $booking = Booking::create([
                'reference' => $reference,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
                'customer_phone' => $validated['customer_phone'],
                'customer_address' => $validated['customer_address'],
                'customer_city' => $validated['customer_city'] ?? null,
                'customer_postcode' => strtoupper(trim($validated['customer_postcode'])),
                'preferred_date' => $validated['preferred_date'],
                'preferred_time_slot' => $validated['preferred_time_slot'],
                'notes' => $notes,
                'total_amount' => $totalAmount,
                'deposit_amount' => $depositAmount,
                'payment_status' => 'pending',
                'status' => 'pending',
            ]);

            // Save booking items
            foreach ($services as $svc) {
                BookingItem::create([
                    'booking_id' => $booking->id,
                    'service_id' => $svc->id,
                    'price_at_booking' => $svc->price_from,
                ]);
            }

            // Save vehicle record
            Vehicle::create([
                'booking_id' => $booking->id,
                'vehicle_type' => $validated['vehicle_type'],
                'make' => $validated['make'] ?? null,
                'model' => $validated['model'] ?? null,
                'year' => $validated['year'] ?? null,
                'registration_number' => $validated['registration_number'] ?? null,
                'current_location_type' => $validated['current_location_type'] ?? 'home',
                'site_location_notes' => $validated['site_location_notes'] ?? null,
            ]);

            // Initialize Stripe Hosted Checkout Session & Pre-Authorization
            $stripeData = $this->stripeService->createCheckoutSession($booking);

            $booking->load(['items.service', 'vehicle']);

            Log::info('Booking created', [
                'booking_id' => $booking->id,
                'ref' => $booking->reference,
                'customer_email' => $booking->customer_email,
                'customer_postcode' => $booking->customer_postcode,
                'services_count' => count($services),
                'total_amount' => $booking->total_amount,
            ]);

            return $this->successResponse([
                'booking' => new BookingResource($booking),
                'payment' => $stripeData,
            ], 'Booking draft created successfully.', 201);
        });
    }

    /**
     * Confirm booking after successful pre-authorization hold and dispatch engineer matching.
     */
    public function confirm(ConfirmBookingRequest $request): JsonResponse
    {
        $booking = Booking::where('reference', $request->booking_reference)->first();

        if (! $booking) {
            return $this->errorResponse('Booking not found.', 404);
        }

        if ($booking->status === 'confirmed' || $booking->status === 'assigned') {
            return $this->successResponse(
                new BookingResource($booking->load(['items.service', 'vehicle', 'job.engineer.user'])),
                'Booking is already confirmed.'
            );
        }

        // Verify with Stripe that pre-authorization hold is active
        if (! $this->stripeService->verifyAuthorization($booking)) {
            return $this->errorResponse(
                'Payment pre-authorization hold could not be verified. Please complete payment authentication to confirm your booking.',
                402
            );
        }

        $booking->update([
            'payment_status' => 'authorized',
            'status' => 'confirmed',
        ]);

        // Update Payment ledger
        if ($booking->stripe_payment_intent_id) {
            Payment::where('stripe_payment_intent_id', $booking->stripe_payment_intent_id)
                ->update(['status' => 'authorized']);
        }

        $booking->load(['items.service', 'vehicle', 'job.engineer.user']);

        // Send booking confirmation email to customer via configured mailer (idempotent)
        if (! empty($booking->customer_email) && is_null($booking->confirmation_email_sent_at)) {
            try {
                Mail::to($booking->customer_email)->send(new BookingConfirmedMail($booking));
                $booking->update(['confirmation_email_sent_at' => now()]);
            } catch (\Throwable $e) {
                Log::warning("Failed to send booking confirmation email to {$booking->customer_email}: ".$e->getMessage());
            }
        }

        Log::info('Booking confirmed', [
            'booking_id' => $booking->id,
            'ref' => $booking->reference,
            'payment_status' => $booking->payment_status,
            'status' => $booking->status,
        ]);

        return $this->successResponse([
            'booking' => new BookingResource($booking),
            'engineer_assigned' => false,
        ], 'Booking confirmed! An engineer will be allocated by dispatch.');
    }

    /**
     * Verify Stripe Checkout Session upon return from hosted payment page.
     */
    public function verifyCheckout(Request $request): JsonResponse
    {
        $sessionId = $request->input('session_id');
        $reference = $request->input('booking_reference') ?? $request->input('ref');

        if (! $sessionId && ! $reference) {
            return $this->errorResponse('Session ID or booking reference required.', 422);
        }

        $booking = null;
        if ($reference) {
            $booking = Booking::where('reference', $reference)->first();
        }

        $result = $this->stripeService->verifyCheckoutSession($sessionId, $booking);
        if (! $result || empty($result['booking'])) {
            return $this->errorResponse('Unable to verify Stripe checkout session.', 400);
        }

        $booking = $result['booking'];

        // Automatically match and assign an engineer ONLY if this booking originated from an engineer QR flyer or dedicated booking link
        $isReferralOrFlyer = ! empty($booking->notes) && preg_match('/\[REF:eng=(\d+):flyer=([01])\]/', $booking->notes);
        if ($isReferralOrFlyer && $booking->status !== 'assigned') {
            try {
                $this->matchingService->matchAndAssignEngineer($booking);
                $booking->refresh();
            } catch (\Throwable $e) {
                Log::warning("Engineer referral assignment failed for {$booking->reference}: ".$e->getMessage());
            }
        } else {
            // For standard organic bookings, ensure an unassigned Job record exists for the Super Admin dispatch queue
            $existingJob = Job::where('booking_id', $booking->id)->first();
            if (! $existingJob) {
                Job::create([
                    'booking_id' => $booking->id,
                    'engineer_id' => null,
                    'status' => 'new',
                    'is_referral' => false,
                    'is_flyer_booking' => false,
                ]);
            }
        }

        $booking->load(['items.service', 'vehicle', 'job.engineer.user']);

        // Send booking confirmation email if not already sent (idempotent)
        if (! empty($booking->customer_email) && is_null($booking->confirmation_email_sent_at)) {
            try {
                Mail::to($booking->customer_email)->send(new BookingConfirmedMail($booking));
                $booking->update(['confirmation_email_sent_at' => now()]);
            } catch (\Throwable $e) {
                Log::warning("Failed to send booking confirmation email to {$booking->customer_email}: ".$e->getMessage());
            }
        }

        Log::info('Booking confirmed via Stripe Checkout', [
            'booking_id' => $booking->id,
            'ref' => $booking->reference,
            'session_id' => $sessionId,
            'stripe_payment_intent_id' => $booking->stripe_payment_intent_id,
        ]);

        return $this->successResponse(
            new BookingResource($booking),
            'Booking payment authorized and confirmed successfully.'
        );
    }

    /**
     * Customer booking lookup by reference number or numeric ID.
     */
    public function show(string $reference): JsonResponse
    {
        $booking = Booking::where(function ($q) use ($reference) {
            if (is_numeric($reference)) {
                $q->where('id', (int) $reference);
            } else {
                $q->where('reference', $reference);
            }
        })
            ->with(['items.service', 'vehicle', 'job.engineer.user'])
            ->first();

        if (! $booking) {
            return $this->errorResponse('Booking not found with reference: '.$reference, 404);
        }

        return $this->successResponse(
            new BookingResource($booking),
            'Booking retrieved successfully.'
        );
    }
}
