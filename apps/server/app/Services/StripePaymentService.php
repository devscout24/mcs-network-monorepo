<?php

namespace App\Services;

use App\Exceptions\PaymentException;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Stripe\Exception\ApiErrorException;
use Stripe\PaymentIntent;
use Stripe\Refund;
use Stripe\Stripe;

class StripePaymentService
{
    protected ?string $secretKey;

    public function __construct()
    {
        $this->secretKey = config('services.stripe.secret');
        if ($this->secretKey) {
            Stripe::setApiKey($this->secretKey);
        }
    }

    /**
     * Check if active Stripe API calls should be attempted.
     */
    public function isLiveStripeEnabled(): bool
    {
        return !empty($this->secretKey)
            && !str_starts_with($this->secretKey, 'dummy')
            && !str_starts_with($this->secretKey, 'your_')
            && !str_starts_with($this->secretKey, 'sk_test_placeholder')
            && $this->secretKey !== 'sk_test_...'
            && !app()->runningUnitTests();
    }

    /**
     * Test connection to Stripe API and return account status.
     */
    public function testConnection(?string $customSecretKey = null): array
    {
        $secret = $customSecretKey !== null ? trim($customSecretKey) : config('services.stripe.secret');

        if (empty($secret) || str_starts_with($secret, 'dummy') || str_starts_with($secret, 'your_') || str_starts_with($secret, 'sk_test_placeholder')) {
            return [
                'success' => false,
                'message' => 'No valid Stripe Secret Key configured. Please enter a valid Stripe API key starting with sk_test_ or sk_live_.',
            ];
        }

        try {
            Stripe::setApiKey($secret);
            $balance = \Stripe\Balance::retrieve();
            $mode = str_starts_with($secret, 'sk_live') ? 'live' : 'test';

            $currencies = [];
            if (!empty($balance->available)) {
                foreach ($balance->available as $fund) {
                    $currencies[] = strtoupper($fund->currency);
                }
            }

            return [
                'success' => true,
                'mode' => $mode,
                'livemode' => (bool) $balance->livemode,
                'currencies' => !empty($currencies) ? implode(', ', array_unique($currencies)) : 'GBP',
                'message' => 'Stripe API connection verified successfully! Credentials are valid and active.',
            ];
        } catch (\Stripe\Exception\AuthenticationException $e) {
            return [
                'success' => false,
                'message' => 'Stripe Authentication Failed: Invalid API Key provided. (' . $e->getMessage() . ')',
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Stripe Connection Error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Create a pre-authorization hold PaymentIntent (capture_method = manual).
     *
     * @throws PaymentException
     */
    public function createPreAuthIntent(Booking $booking): array
    {
        $amount = (float) $booking->total_amount;
        $amountInPence = (int) round($amount * 100);
        $currency = strtolower(config('services.stripe.currency', 'gbp'));
        $idempotencyKey = "mcs_booking_{$booking->reference}_{$booking->id}";

        if ($this->isLiveStripeEnabled()) {
            try {
                $intent = PaymentIntent::create([
                    'amount' => $amountInPence,
                    'currency' => $currency,
                    'capture_method' => 'manual', // Hold funds without immediate capture
                    'description' => "MCS Network Booking: {$booking->reference}",
                    'metadata' => [
                        'booking_id' => (string) $booking->id,
                        'reference' => (string) $booking->reference,
                        'customer_email' => (string) $booking->customer_email,
                        'customer_name' => (string) $booking->customer_name,
                        'postcode' => (string) $booking->customer_postcode,
                    ],
                ], [
                    'idempotency_key' => $idempotencyKey,
                ]);

                $booking->update([
                    'stripe_payment_intent_id' => $intent->id,
                ]);

                // Record into Payment ledger
                Payment::updateOrCreate(
                    ['stripe_payment_intent_id' => $intent->id],
                    [
                        'booking_id' => $booking->id,
                        'amount' => $amount,
                        'currency' => $currency,
                        'status' => 'pending',
                        'idempotency_key' => $idempotencyKey,
                        'metadata' => [
                            'client_secret' => $intent->client_secret,
                            'status' => $intent->status,
                        ],
                    ]
                );

                return [
                    'client_secret' => $intent->client_secret,
                    'payment_intent_id' => $intent->id,
                    'amount' => $amount,
                    'currency' => strtoupper($currency),
                    'mode' => 'stripe_live',
                ];
            } catch (ApiErrorException $e) {
                Log::error("Stripe PaymentIntent create error for {$booking->reference}: " . $e->getMessage(), [
                    'stripe_code' => $e->getStripeCode(),
                    'booking_id' => $booking->id,
                ]);

                // In production or staging, NEVER silently fall back to mock
                if (!app()->isLocal()) {
                    throw new PaymentException(
                        'Unable to initialize secure payment session: ' . $e->getMessage(),
                        400,
                        $e->getStripeCode()
                    );
                }

                Log::warning('Local development fallback to mock intent due to Stripe exception: ' . $e->getMessage());
            }
        }

        // Mock / Local Test Intent (only for local development when live Stripe is not configured)
        $mockId = 'pi_test_' . Str::random(24);
        $mockSecret = $mockId . '_secret_' . Str::random(24);

        $booking->update([
            'stripe_payment_intent_id' => $mockId,
        ]);

        Payment::updateOrCreate(
            ['stripe_payment_intent_id' => $mockId],
            [
                'booking_id' => $booking->id,
                'amount' => $amount,
                'currency' => $currency,
                'status' => 'pending',
                'idempotency_key' => $idempotencyKey,
                'metadata' => ['mode' => 'mock_test'],
            ]
        );

        return [
            'client_secret' => $mockSecret,
            'payment_intent_id' => $mockId,
            'amount' => $amount,
            'currency' => strtoupper($currency),
            'mode' => 'mock_test',
        ];
    }

    /**
     * Create a Stripe Hosted Checkout Session (Payment Link) for the booking.
     *
     * @throws PaymentException
     */
    public function createCheckoutSession(Booking $booking): array
    {
        $amount = (float) $booking->total_amount;
        $currency = strtolower((string) config('services.stripe.currency', 'gbp'));
        $frontendUrl = rtrim((string) config('services.frontend_url', 'http://localhost:3000'), '/');
        $preauthEnabled = \App\Models\SiteSetting::get('stripe_preauth_enabled', 'true') === 'true';

        $lineItems = [];
        foreach ($booking->items as $item) {
            $unitAmount = (int) round(((float) $item->price_at_booking) * 100);
            if ($unitAmount > 0) {
                $lineItems[] = [
                    'price_data' => [
                        'currency' => $currency,
                        'product_data' => [
                            'name' => $item->service->name ?? 'Inspection Package',
                            'description' => $item->service->subtitle ?? 'Certified leisure vehicle service',
                        ],
                        'unit_amount' => $unitAmount,
                    ],
                    'quantity' => 1,
                ];
            }
        }

        if (empty($lineItems)) {
            $totalInPence = (int) round($amount * 100);
            $lineItems[] = [
                'price_data' => [
                    'currency' => $currency,
                    'product_data' => [
                        'name' => "MCS Network Service Appointment (#{$booking->reference})",
                    ],
                    'unit_amount' => max($totalInPence, 5000), // Minimum £50
                ],
                'quantity' => 1,
            ];
        }

        $sessionParams = [
            'payment_method_types' => ['card'],
            'mode' => 'payment',
            'customer_creation' => 'if_required',
            'line_items' => $lineItems,
            'client_reference_id' => $booking->reference,
            'success_url' => "{$frontendUrl}/booking?complete=1&ref={$booking->reference}&session_id={CHECKOUT_SESSION_ID}",
            'cancel_url' => "{$frontendUrl}/booking?cancelled=1&ref={$booking->reference}",
            'metadata' => [
                'booking_id' => (string) $booking->id,
                'booking_reference' => (string) $booking->reference,
            ],
        ];

        if ($preauthEnabled) {
            $sessionParams['payment_intent_data'] = [
                'capture_method' => 'manual',
                'description' => "MCS Network Pre-Authorization Hold: {$booking->reference}",
                'receipt_email' => $booking->customer_email,
                'metadata' => [
                    'booking_id' => (string) $booking->id,
                    'booking_reference' => (string) $booking->reference,
                ],
            ];
        } else {
            $sessionParams['payment_intent_data'] = [
                'receipt_email' => $booking->customer_email,
            ];
        }

        if ($this->isLiveStripeEnabled()) {
            try {
                $session = \Stripe\Checkout\Session::create($sessionParams);

                Payment::updateOrCreate(
                    ['booking_id' => $booking->id],
                    [
                        'amount' => $amount,
                        'currency' => $currency,
                        'status' => 'pending',
                        'metadata' => [
                            'checkout_session_id' => $session->id,
                            'payment_url' => $session->url,
                        ],
                    ]
                );

                return [
                    'session_id' => $session->id,
                    'payment_url' => $session->url,
                    'client_secret' => $session->client_secret ?? null,
                    'payment_intent_id' => is_string($session->payment_intent) ? $session->payment_intent : ($session->payment_intent->id ?? null),
                    'amount' => $amount,
                    'currency' => strtoupper($currency),
                    'mode' => 'stripe_checkout_live',
                ];
            } catch (ApiErrorException $e) {
                Log::error("Stripe Checkout Session error for {$booking->reference}: " . $e->getMessage());
                if (!app()->isLocal()) {
                    throw new PaymentException('Unable to initialize checkout session: ' . $e->getMessage(), 400);
                }
            }
        }

        // Mock / Local Test Session
        $mockSessionId = 'cs_test_' . Str::random(24);
        $mockIntentId = 'pi_test_' . Str::random(24);
        $mockUrl = "{$frontendUrl}/booking?complete=1&ref={$booking->reference}&session_id={$mockSessionId}";

        $booking->update([
            'stripe_payment_intent_id' => $mockIntentId,
        ]);

        Payment::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'stripe_payment_intent_id' => $mockIntentId,
                'amount' => $amount,
                'currency' => $currency,
                'status' => 'pending',
                'metadata' => [
                    'checkout_session_id' => $mockSessionId,
                    'payment_url' => $mockUrl,
                ],
            ]
        );

        return [
            'session_id' => $mockSessionId,
            'payment_url' => $mockUrl,
            'client_secret' => $mockIntentId . '_secret_' . Str::random(24),
            'payment_intent_id' => $mockIntentId,
            'amount' => $amount,
            'currency' => strtoupper($currency),
            'mode' => 'mock_checkout',
        ];
    }

    /**
     * Create a Stripe Hosted Checkout Session for 100% upfront payment of a Repair Quote.
     */
    public function createRepairQuoteCheckoutSession(\App\Models\RepairQuote $quote): array
    {
        $amount = (float) $quote->total_amount;
        $currency = strtolower((string) config('services.stripe.currency', 'gbp'));
        $frontendUrl = rtrim((string) config('services.frontend_url', 'http://localhost:3000'), '/');
        $customerEmail = $quote->job?->booking?->customer_email;

        $lineItems = [
            [
                'price_data' => [
                    'currency' => $currency,
                    'product_data' => [
                        'name' => "MCS Network Repair Quote: {$quote->quote_reference}",
                        'description' => "Parts, carriage, and certified mobile engineer labour",
                    ],
                    'unit_amount' => (int) round($amount * 100),
                ],
                'quantity' => 1,
            ],
        ];

        $sessionParams = [
            'payment_method_types' => ['card'],
            'mode' => 'payment',
            'customer_creation' => 'if_required',
            'line_items' => $lineItems,
            'client_reference_id' => $quote->quote_reference,
            'success_url' => "{$frontendUrl}/quote/{$quote->token}?paid=1&session_id={CHECKOUT_SESSION_ID}",
            'cancel_url' => "{$frontendUrl}/quote/{$quote->token}?cancelled=1",
            'metadata' => [
                'quote_id' => (string) $quote->id,
                'quote_reference' => (string) $quote->quote_reference,
                'job_id' => (string) $quote->job_id,
            ],
        ];

        if ($customerEmail) {
            $sessionParams['payment_intent_data'] = [
                'receipt_email' => $customerEmail,
                'description' => "MCS Network Repair: {$quote->quote_reference}",
            ];
        }

        if ($this->isLiveStripeEnabled()) {
            try {
                $session = \Stripe\Checkout\Session::create($sessionParams);

                return [
                    'session_id' => $session->id,
                    'payment_url' => $session->url,
                    'client_secret' => $session->client_secret ?? null,
                    'payment_intent_id' => is_string($session->payment_intent) ? $session->payment_intent : ($session->payment_intent->id ?? null),
                    'amount' => $amount,
                    'currency' => strtoupper($currency),
                    'mode' => 'stripe_checkout_live',
                ];
            } catch (ApiErrorException $e) {
                Log::error("Stripe Checkout Session error for repair quote {$quote->quote_reference}: " . $e->getMessage());
                if (!app()->isLocal()) {
                    throw new PaymentException('Unable to initialize checkout session: ' . $e->getMessage(), 400);
                }
            }
        }

        // Mock / Local Test Session
        $mockSessionId = 'cs_test_' . Str::random(24);
        $mockIntentId = 'pi_test_' . Str::random(24);
        $mockUrl = "{$frontendUrl}/quote/{$quote->token}?paid=1&session_id={$mockSessionId}";

        return [
            'session_id' => $mockSessionId,
            'payment_url' => $mockUrl,
            'client_secret' => $mockIntentId . '_secret_' . Str::random(24),
            'payment_intent_id' => $mockIntentId,
            'amount' => $amount,
            'currency' => strtoupper($currency),
            'mode' => 'mock_checkout',
        ];
    }

    /**
     * Verify Stripe Checkout Session upon return.
     */
    public function verifyCheckoutSession(?string $sessionId, ?Booking $booking = null): ?array
    {
        if (empty($sessionId) && !$booking) {
            return null;
        }

        if ($this->isLiveStripeEnabled() && !empty($sessionId)) {
            try {
                $session = \Stripe\Checkout\Session::retrieve($sessionId);
                $intentId = is_string($session->payment_intent) ? $session->payment_intent : ($session->payment_intent->id ?? null);

                $targetBooking = $booking ?? Booking::where('reference', $session->client_reference_id)
                    ->orWhere('id', $session->metadata->booking_id ?? null)
                    ->first();

                if ($targetBooking && $intentId) {
                    $targetBooking->update([
                        'stripe_payment_intent_id' => $intentId,
                        'payment_status' => 'authorized',
                        'status' => 'confirmed',
                    ]);

                    Payment::updateOrCreate(
                        ['booking_id' => $targetBooking->id],
                        [
                            'stripe_payment_intent_id' => $intentId,
                            'amount' => (float) $targetBooking->total_amount,
                            'currency' => $session->currency ?? 'gbp',
                            'status' => 'authorized',
                        ]
                    );
                }

                return [
                    'session_id' => $session->id,
                    'payment_intent_id' => $intentId,
                    'status' => $session->status,
                    'payment_status' => $session->payment_status,
                    'booking' => $targetBooking,
                ];
            } catch (\Throwable $e) {
                Log::warning("Failed to verify Stripe Checkout Session {$sessionId}: " . $e->getMessage());
                return null;
            }
        }

        // Test / mock verification
        $targetBooking = $booking ?? Booking::where('status', 'pending')->first();
        if ($targetBooking) {
            $intentId = $targetBooking->stripe_payment_intent_id ?? ('pi_test_' . rand(10000, 99999));
            $targetBooking->update([
                'stripe_payment_intent_id' => $intentId,
                'payment_status' => 'authorized',
                'status' => 'confirmed',
            ]);

            Payment::updateOrCreate(
                ['booking_id' => $targetBooking->id],
                [
                    'stripe_payment_intent_id' => $intentId,
                    'amount' => (float) $targetBooking->total_amount,
                    'currency' => 'gbp',
                    'status' => 'authorized',
                ]
            );
        }

        return [
            'session_id' => $sessionId ?? ('cs_test_' . rand(10000, 99999)),
            'payment_intent_id' => $targetBooking?->stripe_payment_intent_id,
            'status' => 'complete',
            'payment_status' => 'paid',
            'booking' => $targetBooking,
        ];
    }

    /**
     * Retrieve an existing PaymentIntent from Stripe.
     */
    public function retrieveIntent(string $intentId): ?PaymentIntent
    {
        if (empty($intentId) || str_starts_with($intentId, 'pi_test_') || !$this->isLiveStripeEnabled()) {
            return null;
        }

        try {
            return PaymentIntent::retrieve($intentId);
        } catch (\Throwable $e) {
            Log::warning("Failed to retrieve Stripe PaymentIntent {$intentId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Verify that a PaymentIntent has been authorized (held).
     */
    public function verifyAuthorization(Booking $booking): bool
    {
        $intentId = $booking->stripe_payment_intent_id;
        if (empty($intentId)) {
            return false;
        }

        // In test mode / mock ID
        if (str_starts_with($intentId, 'pi_test_') || !$this->isLiveStripeEnabled()) {
            return true;
        }

        $intent = $this->retrieveIntent($intentId);
        if (!$intent) {
            return false;
        }

        // Pre-auth intents waiting for manual capture will have status 'requires_capture'
        // Or 'succeeded' if auto-captured
        return in_array($intent->status, ['requires_capture', 'succeeded']);
    }

    /**
     * Capture pre-authorized funds upon job completion.
     *
     * @throws PaymentException
     */
    public function capturePayment(Booking $booking, ?float $amountToCapture = null): bool
    {
        if (!$booking->stripe_payment_intent_id) {
            return false;
        }

        $intentId = $booking->stripe_payment_intent_id;
        $finalAmount = $amountToCapture ?? (float) $booking->total_amount;
        $amountInPence = (int) round($finalAmount * 100);

        if ($this->isLiveStripeEnabled() && !str_starts_with($intentId, 'pi_test_')) {
            try {
                $intent = PaymentIntent::retrieve($intentId);
                if ($intent->status === 'requires_capture') {
                    $captureParams = [];
                    if ($amountToCapture !== null && $amountInPence <= $intent->amount) {
                        $captureParams['amount_to_capture'] = $amountInPence;
                    }
                    $intent->capture($captureParams);
                } elseif ($intent->status !== 'succeeded') {
                    throw new PaymentException("PaymentIntent {$intentId} is in status '{$intent->status}' and cannot be captured.");
                }
            } catch (ApiErrorException $e) {
                Log::error("Stripe Capture error for booking {$booking->reference}: " . $e->getMessage(), [
                    'intent_id' => $intentId,
                ]);

                // Record failure in Payment ledger
                Payment::where('stripe_payment_intent_id', $intentId)->update([
                    'status' => 'failed',
                    'failure_message' => $e->getMessage(),
                ]);

                throw new PaymentException("Failed to capture payment: " . $e->getMessage(), 400, $e->getStripeCode(), $intentId);
            }
        }

        // Update booking and payment records
        $booking->update([
            'payment_status' => 'captured',
            'total_amount' => $finalAmount,
        ]);

        Payment::where('stripe_payment_intent_id', $intentId)->update([
            'status' => 'captured',
            'captured_amount' => $finalAmount,
        ]);

        return true;
    }

    /**
     * Cancel pre-authorization hold before capture (releases customer funds).
     */
    public function cancelHold(Booking $booking, ?string $reason = null): bool
    {
        if (!$booking->stripe_payment_intent_id) {
            return false;
        }

        $intentId = $booking->stripe_payment_intent_id;

        if ($this->isLiveStripeEnabled() && !str_starts_with($intentId, 'pi_test_')) {
            try {
                $intent = PaymentIntent::retrieve($intentId);
                if ($intent->status === 'requires_capture') {
                    $intent->cancel($reason ? ['cancellation_reason' => $reason] : []);
                }
            } catch (\Throwable $e) {
                Log::error("Stripe Cancel error for booking {$booking->reference}: " . $e->getMessage());
            }
        }

        $booking->update([
            'payment_status' => 'refunded',
            'status' => 'cancelled',
        ]);

        Payment::where('stripe_payment_intent_id', $intentId)->update([
            'status' => 'refunded',
            'failure_message' => $reason ? "Canceled: {$reason}" : 'Hold released',
        ]);

        return true;
    }

    /**
     * Refund captured payment.
     *
     * @throws PaymentException
     */
    public function refundPayment(Booking $booking, ?float $amountToRefund = null): bool
    {
        if (!$booking->stripe_payment_intent_id) {
            return false;
        }

        $intentId = $booking->stripe_payment_intent_id;
        $refundAmount = $amountToRefund ?? (float) $booking->total_amount;

        // If intent was never captured and is still held, cancel hold instead of refunding
        if ($booking->payment_status === 'authorized') {
            return $this->cancelHold($booking, 'requested_by_customer');
        }

        if ($this->isLiveStripeEnabled() && !str_starts_with($intentId, 'pi_test_')) {
            try {
                $params = ['payment_intent' => $intentId];
                if ($amountToRefund !== null) {
                    $params['amount'] = (int) round($refundAmount * 100);
                }
                Refund::create($params);
            } catch (\Throwable $e) {
                Log::error("Stripe Refund error for booking {$booking->reference}: " . $e->getMessage());
                throw new PaymentException("Failed to process refund: " . $e->getMessage());
            }
        }

        $bookingUpdates = [
            'payment_status' => 'refunded',
        ];
        if ($booking->status !== 'completed') {
            $bookingUpdates['status'] = 'cancelled';
        }
        $booking->update($bookingUpdates);

        Payment::where('stripe_payment_intent_id', $intentId)->update([
            'status' => 'refunded',
            'refunded_amount' => $refundAmount,
        ]);

        return true;
    }
}
