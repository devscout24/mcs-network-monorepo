<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\RepairQuote;
use App\Services\RepairQuoteService;
use App\Services\StripePaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PublicRepairQuoteController extends Controller
{
    public function __construct(
        protected RepairQuoteService $quoteService,
        protected StripePaymentService $stripeService
    ) {}

    /**
     * View public repair quote by guest token (Figma Frame C3).
     */
    public function show(string $token): JsonResponse
    {
        $quote = RepairQuote::with(['items', 'job.booking.vehicle', 'job.engineer.user'])
            ->where('token', $token)
            ->first();

        if (!$quote) {
            return $this->errorResponse('Quote not found or link has expired.', 404);
        }

        $booking = $quote->job?->booking;
        $engineer = $quote->job?->engineer;

        $isExpired = $quote->valid_until && Carbon::now()->isAfter($quote->valid_until);

        return $this->successResponse([
            'quote_reference' => $quote->quote_reference,
            'version' => $quote->version,
            'status' => $quote->status,
            'is_expired' => $isExpired,
            'valid_until' => $quote->valid_until ? $quote->valid_until->format('d M Y') : null,
            'customer' => [
                'name' => $booking?->customer_name,
                'email' => $booking?->customer_email,
                'postcode' => $booking?->customer_postcode,
            ],
            'engineer' => [
                'name' => $engineer?->user?->name ?? 'Certified Mobile Engineer',
                'id' => $engineer?->id,
            ],
            'vehicle' => [
                'make' => $booking?->vehicle?->make,
                'model' => $booking?->vehicle?->model,
                'year' => $booking?->vehicle?->year,
                'registration_number' => $booking?->vehicle?->registration_number,
                'type' => $booking?->vehicle?->vehicle_type,
            ],
            'financials' => [
                'parts_subtotal' => (float) $quote->parts_customer_subtotal,
                'delivery_subtotal' => (float) $quote->delivery_subtotal,
                'labour_subtotal' => (float) $quote->labour_subtotal,
                'subtotal' => (float) $quote->subtotal,
                'vat_amount' => (float) $quote->vat_amount,
                'total_amount' => (float) $quote->total_amount,
            ],
            'items' => $quote->items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'type' => $item->type,
                    'description' => $item->description,
                    'sell_price' => (float) $item->sell_price,
                    'hours' => $item->hours ? (float) $item->hours : null,
                    'hourly_rate' => $item->hourly_rate ? (float) $item->hourly_rate : null,
                    'total_price' => (float) $item->total_price,
                ];
            }),
            'customer_declined_reason' => $quote->customer_declined_reason,
            'signed_name' => $quote->signed_name,
            'accepted_at' => $quote->accepted_at ? $quote->accepted_at->toIso8601String() : null,
        ], 'Repair quote details retrieved.');
    }

    /**
     * Customer initiates acceptance and Stripe checkout (100% upfront).
     */
    public function accept(string $token, Request $request): JsonResponse
    {
        $quote = RepairQuote::with(['job.booking', 'job.engineer.user'])
            ->where('token', $token)
            ->first();

        if (!$quote) {
            return $this->errorResponse('Quote not found.', 404);
        }

        if ($quote->status === 'paid') {
            return $this->errorResponse('This quote has already been accepted and paid.', 400);
        }

        if ($quote->status === 'expired' || ($quote->valid_until && Carbon::now()->isAfter($quote->valid_until))) {
            return $this->errorResponse('This quote has expired. Please contact your engineer for a revised quote.', 400);
        }

        $validated = $request->validate([
            'signed_name' => 'required|string|min:2|max:100',
        ]);

        $checkoutData = $this->stripeService->createRepairQuoteCheckoutSession($quote);

        // Store digital signature temporarily until payment completes
        $quote->update([
            'signed_name' => $validated['signed_name'],
        ]);

        return $this->successResponse($checkoutData, 'Checkout session created.');
    }

    /**
     * Verify payment upon return from Stripe hosted checkout.
     */
    public function verifyPayment(string $token, Request $request): JsonResponse
    {
        $quote = RepairQuote::with(['job.booking', 'job.engineer.user'])
            ->where('token', $token)
            ->first();

        if (!$quote) {
            return $this->errorResponse('Quote not found.', 404);
        }

        if ($quote->status === 'paid') {
            return $this->successResponse([
                'quote_reference' => $quote->quote_reference,
                'invoice_reference' => $quote->invoice_reference,
                'status' => 'paid',
                'total_amount' => (float) $quote->total_amount,
            ], 'Payment already verified.');
        }

        $sessionId = $request->input('session_id');
        $signedName = $quote->signed_name ?? $quote->job?->booking?->customer_name ?? 'Customer';

        $this->quoteService->acceptAndPayQuote($quote, $signedName, $sessionId);

        return $this->successResponse([
            'quote_reference' => $quote->quote_reference,
            'invoice_reference' => $quote->invoice_reference,
            'status' => 'paid',
            'total_amount' => (float) $quote->total_amount,
        ], 'Payment successfully received and verified.');
    }

    /**
     * Customer declines quote with an optional reason (Figma Frame C3 decline).
     */
    public function decline(string $token, Request $request): JsonResponse
    {
        $quote = RepairQuote::with(['job.booking', 'job.engineer.user'])
            ->where('token', $token)
            ->first();

        if (!$quote) {
            return $this->errorResponse('Quote not found.', 404);
        }

        if ($quote->status === 'paid') {
            return $this->errorResponse('Cannot decline a quote that has already been paid.', 400);
        }

        $validated = $request->validate([
            'reason' => 'nullable|string|max:1000',
        ]);

        $this->quoteService->declineQuote($quote, $validated['reason'] ?? null);

        return $this->successResponse([
            'quote_reference' => $quote->quote_reference,
            'status' => 'declined',
        ], 'Quote declined. Your engineer has been notified.');
    }

    /**
     * Customer online invoice view (Figma Frame C4).
     */
    public function invoice(string $token): JsonResponse
    {
        $quote = RepairQuote::with(['items', 'job.booking.vehicle', 'job.engineer.user'])
            ->where('token', $token)
            ->first();

        if (!$quote) {
            return $this->errorResponse('Invoice not found.', 404);
        }

        $booking = $quote->job?->booking;
        $engineer = $quote->job?->engineer;

        return $this->successResponse([
            'invoice_reference' => $quote->invoice_reference ?? 'INV-' . str_replace('Q-', '', $quote->quote_reference),
            'quote_reference' => $quote->quote_reference,
            'status' => $quote->status === 'paid' ? 'PAID' : strtoupper($quote->status),
            'paid_at' => $quote->accepted_at ? $quote->accepted_at->format('d M Y') : null,
            'customer' => [
                'name' => $booking?->customer_name,
                'email' => $booking?->customer_email,
                'address' => $booking?->customer_address,
                'postcode' => $booking?->customer_postcode,
            ],
            'engineer' => [
                'name' => $engineer?->user?->name ?? 'Certified Mobile Engineer',
            ],
            'vehicle' => [
                'make' => $booking?->vehicle?->make,
                'model' => $booking?->vehicle?->model,
                'registration_number' => $booking?->vehicle?->registration_number,
            ],
            'financials' => [
                'subtotal' => (float) $quote->subtotal,
                'vat_amount' => (float) $quote->vat_amount,
                'total_amount' => (float) $quote->total_amount,
            ],
            'items' => $quote->items->map(function ($item) {
                return [
                    'description' => $item->description,
                    'type' => $item->type,
                    'total_price' => (float) $item->total_price,
                    'hours' => $item->hours ? (float) $item->hours : null,
                ];
            }),
        ], 'Invoice details retrieved.');
    }
}

