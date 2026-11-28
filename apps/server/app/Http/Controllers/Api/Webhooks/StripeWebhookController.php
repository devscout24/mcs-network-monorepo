<?php

namespace App\Http\Controllers\Api\Webhooks;

use App\Http\Controllers\Controller;
use App\Mail\BookingConfirmedMail;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\StripeEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    /**
     * Handle incoming Stripe webhook events.
     */
    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();
        $eventType = $payload['type'] ?? null;
        $eventId = $payload['id'] ?? null;
        $eventData = $payload['data']['object'] ?? [];

        // 1. Verify webhook signature if endpoint secret configured
        $endpointSecret = config('services.stripe.webhook_secret');
        if (!empty($endpointSecret) && !app()->runningUnitTests()) {
            $sigHeader = $request->header('Stripe-Signature');
            if (empty($sigHeader)) {
                Log::warning('Stripe webhook missing Stripe-Signature header.');
                return response()->json(['error' => 'Missing signature header.'], 400);
            }

            try {
                $event = Webhook::constructEvent(
                    $request->getContent(),
                    $sigHeader,
                    $endpointSecret
                );
                $eventType = $event->type;
                $eventId = $event->id;
                $eventData = $event->data->object->toArray();
            } catch (SignatureVerificationException $e) {
                Log::warning('Stripe webhook signature verification failed: ' . $e->getMessage());
                return response()->json(['error' => 'Invalid webhook signature.'], 400);
            } catch (\Throwable $e) {
                Log::error('Stripe webhook construction error: ' . $e->getMessage());
                return response()->json(['error' => 'Webhook parsing error.'], 400);
            }
        }

        // 2. Deduplicate events
        if (!empty($eventId)) {
            if (StripeEvent::where('event_id', $eventId)->exists()) {
                Log::info("Stripe webhook event {$eventId} already processed, skipping.");
                return response()->json(['received' => true, 'duplicate' => true]);
            }

            StripeEvent::create([
                'event_id' => $eventId,
                'event_type' => $eventType ?? 'unknown',
                'payload' => $eventData,
            ]);
        }

        Log::info('Stripe webhook received', ['type' => $eventType, 'event_id' => $eventId]);

        $intentId = $eventData['id'] ?? null;
        if (!$intentId && isset($eventData['payment_intent'])) {
            $intentId = $eventData['payment_intent'];
        }

        if ($intentId) {
            $booking = Booking::where('stripe_payment_intent_id', $intentId)->first();

            switch ($eventType) {
                case 'checkout.session.completed':
                    $sessionIntentId = $eventData['payment_intent'] ?? null;
                    $clientRef = $eventData['client_reference_id'] ?? ($eventData['metadata']['booking_reference'] ?? null);
                    $bookingId = $eventData['metadata']['booking_id'] ?? null;

                    $sessionBooking = null;
                    if ($clientRef) {
                        $sessionBooking = Booking::where('reference', $clientRef)->first();
                    }
                    if (!$sessionBooking && $bookingId) {
                        $sessionBooking = Booking::find($bookingId);
                    }
                    if (!$sessionBooking && $sessionIntentId) {
                        $sessionBooking = Booking::where('stripe_payment_intent_id', $sessionIntentId)->first();
                    }

                    if ($sessionBooking) {
                        $wasAlreadyConfirmed = in_array($sessionBooking->status, ['confirmed', 'assigned', 'in_progress', 'completed']);
                        $sessionPaymentStatus = (($eventData['payment_status'] ?? '') === 'paid') ? 'captured' : 'authorized';

                        $sessionBooking->update([
                            'stripe_payment_intent_id' => $sessionIntentId ?? $sessionBooking->stripe_payment_intent_id,
                            'payment_status' => $sessionPaymentStatus,
                            'status' => $wasAlreadyConfirmed ? $sessionBooking->status : 'confirmed',
                        ]);

                        Payment::updateOrCreate(
                            ['booking_id' => $sessionBooking->id],
                            [
                                'stripe_payment_intent_id' => $sessionIntentId ?? $sessionBooking->stripe_payment_intent_id,
                                'amount' => (float) $sessionBooking->total_amount,
                                'status' => $sessionPaymentStatus,
                            ]
                        );

                        // Auto-match and assign engineer ONLY if this booking originated from an engineer QR flyer or dedicated booking link
                        $isReferralOrFlyer = !empty($sessionBooking->notes) && preg_match('/\[REF:eng=(\d+):flyer=([01])\]/', $sessionBooking->notes);
                        if ($isReferralOrFlyer && $sessionBooking->status !== 'assigned') {
                            try {
                                app(\App\Services\EngineerMatchingService::class)->matchAndAssignEngineer($sessionBooking);
                                $sessionBooking->refresh();
                            } catch (\Throwable $e) {
                                Log::warning("Engineer referral matching failed for {$sessionBooking->reference}: " . $e->getMessage());
                            }
                        } else {
                            $existingJob = \App\Models\Job::where('booking_id', $sessionBooking->id)->first();
                            if (!$existingJob) {
                                \App\Models\Job::create([
                                    'booking_id' => $sessionBooking->id,
                                    'engineer_id' => null,
                                    'status' => 'new',
                                    'is_referral' => false,
                                    'is_flyer_booking' => false,
                                ]);
                            }
                        }

                        if (is_null($sessionBooking->confirmation_email_sent_at) && !empty($sessionBooking->customer_email)) {
                            try {
                                Mail::to($sessionBooking->customer_email)->send(new BookingConfirmedMail($sessionBooking));
                                $sessionBooking->update(['confirmation_email_sent_at' => now()]);
                            } catch (\Throwable $e) {
                                Log::warning("Failed to send booking confirmation email for {$sessionBooking->reference}: " . $e->getMessage());
                            }
                        }
                    }
                    break;

                case 'payment_intent.amount_capturable_updated':
                    // Pre-authorization hold confirmed by customer's bank
                    if ($booking) {
                        $wasAlreadyConfirmed = in_array($booking->status, ['confirmed', 'assigned', 'in_progress', 'completed']);

                        $booking->update([
                            'payment_status' => 'authorized',
                            'status' => $wasAlreadyConfirmed ? $booking->status : 'confirmed',
                        ]);

                        Payment::where('stripe_payment_intent_id', $intentId)->update([
                            'status' => 'authorized',
                        ]);

                        // Auto-match and assign engineer ONLY if this booking originated from an engineer QR flyer or dedicated booking link
                        $isReferralOrFlyer = !empty($booking->notes) && preg_match('/\[REF:eng=(\d+):flyer=([01])\]/', $booking->notes);
                        if ($isReferralOrFlyer && $booking->status !== 'assigned') {
                            try {
                                app(\App\Services\EngineerMatchingService::class)->matchAndAssignEngineer($booking);
                                $booking->refresh();
                            } catch (\Throwable $e) {
                                Log::warning("Engineer referral matching failed for {$booking->reference}: " . $e->getMessage());
                            }
                        } else {
                            $existingJob = \App\Models\Job::where('booking_id', $booking->id)->first();
                            if (!$existingJob) {
                                \App\Models\Job::create([
                                    'booking_id' => $booking->id,
                                    'engineer_id' => null,
                                    'status' => 'new',
                                    'is_referral' => false,
                                    'is_flyer_booking' => false,
                                ]);
                            }
                        }

                        // Send confirmation email if booking just became confirmed (idempotent)
                        if (is_null($booking->confirmation_email_sent_at) && !empty($booking->customer_email)) {
                            try {
                                Mail::to($booking->customer_email)->send(new BookingConfirmedMail($booking));
                                $booking->update(['confirmation_email_sent_at' => now()]);
                            } catch (\Throwable $e) {
                                Log::warning("Failed to send booking confirmation email for {$booking->reference}: " . $e->getMessage());
                            }
                        }
                    }
                    break;

                case 'payment_intent.succeeded':
                    // Funds successfully captured
                    if ($booking) {
                        $capturedAmount = isset($eventData['amount_received'])
                            ? round($eventData['amount_received'] / 100, 2)
                            : (float) $booking->total_amount;

                        $booking->update([
                            'payment_status' => 'captured',
                        ]);

                        Payment::where('stripe_payment_intent_id', $intentId)->update([
                            'status' => 'captured',
                            'captured_amount' => $capturedAmount,
                        ]);
                    }
                    break;

                case 'payment_intent.payment_failed':
                    if ($booking) {
                        $errorMsg = $eventData['last_payment_error']['message'] ?? 'Payment pre-authorization declined';

                        $booking->update([
                            'payment_status' => 'failed',
                        ]);

                        Payment::where('stripe_payment_intent_id', $intentId)->update([
                            'status' => 'failed',
                            'failure_message' => $errorMsg,
                        ]);

                        try {
                            if (!empty($booking->customer_email)) {
                                Mail::to($booking->customer_email)->send(new \App\Mail\PaymentFailedMail($booking, $errorMsg));
                            }
                        } catch (\Throwable $e) {
                            Log::warning("Failed to dispatch PaymentFailedMail: " . $e->getMessage());
                        }
                    }
                    break;

                case 'payment_intent.canceled':
                    if ($booking) {
                        $booking->update([
                            'payment_status' => 'refunded',
                            'status' => 'cancelled',
                        ]);

                        Payment::where('stripe_payment_intent_id', $intentId)->update([
                            'status' => 'refunded',
                            'failure_message' => 'Payment intent was canceled',
                        ]);
                    }
                    break;

                case 'charge.refunded':
                    if ($booking) {
                        $refundedAmount = isset($eventData['amount_refunded'])
                            ? round($eventData['amount_refunded'] / 100, 2)
                            : (float) $booking->total_amount;

                        $bookingUpdates = ['payment_status' => 'refunded'];
                        if ($booking->status !== 'completed') {
                            $bookingUpdates['status'] = 'cancelled';
                        }
                        $booking->update($bookingUpdates);

                        Payment::where('stripe_payment_intent_id', $intentId)->update([
                            'status' => 'refunded',
                            'refunded_amount' => $refundedAmount,
                        ]);

                        try {
                            if (!empty($booking->customer_email)) {
                                Mail::to($booking->customer_email)->send(new \App\Mail\PaymentRefundedMail($booking, $refundedAmount, 'Refund confirmed via Stripe'));
                            }
                        } catch (\Throwable $e) {
                            Log::warning("Failed to dispatch PaymentRefundedMail from webhook: " . $e->getMessage());
                        }
                    }
                    break;
            }
        }

        return response()->json(['received' => true]);
    }
}
