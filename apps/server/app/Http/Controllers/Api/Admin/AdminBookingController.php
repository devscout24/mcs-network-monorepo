<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Mail\CustomerEngineerAssignedMail;
use App\Mail\EngineerJobAssignedMail;
use App\Models\Booking;
use App\Models\Engineer;
use App\Models\Job;
use App\Services\StripePaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AdminBookingController extends Controller
{
    public function __construct(
        protected StripePaymentService $stripeService
    ) {}

    /**
     * List all platform bookings with status/date filters.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Booking::with(['items.service', 'vehicle', 'job.engineer.user'])
            ->orderByDesc('created_at');

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->has('payment_status')) {
            $query->where('payment_status', $request->query('payment_status'));
        }

        if ($request->has('search')) {
            $s = $request->query('search');
            $query->where(function ($q) use ($s) {
                $q->where('reference', 'like', "%{$s}%")
                  ->orWhere('customer_name', 'like', "%{$s}%")
                  ->orWhere('customer_email', 'like', "%{$s}%")
                  ->orWhere('customer_postcode', 'like', "%{$s}%");
            });
        }

        $bookings = $query->paginate($request->query('per_page', 15));

        $bookings->getCollection()->transform(function ($item) {
            return new BookingResource($item);
        });

        return $this->paginatedResponse($bookings, 'Bookings retrieved.');
    }

    /**
     * Get booking details.
     */
    public function show(int $id): JsonResponse
    {
        $booking = Booking::with(['items.service', 'vehicle', 'job.engineer.user', 'job.checklistResponses', 'job.photos', 'job.review'])
            ->find($id);

        if (!$booking) {
            return $this->errorResponse('Booking not found.', 404);
        }

        return $this->successResponse(new BookingResource($booking), 'Booking detail retrieved.');
    }

    /**
     * Manually assign or reassign engineer to a booking.
     */
    public function assignEngineer(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'engineer_id' => ['required', 'integer', 'exists:engineers,id'],
        ]);

        $booking = Booking::find($id);
        if (!$booking) {
            return $this->errorResponse('Booking not found.', 404);
        }

        $engineer = Engineer::with('user')->find($request->engineer_id);

        $job = Job::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'engineer_id' => $engineer->id,
                'status' => 'new',
            ]
        );

        $booking->update(['status' => 'assigned']);

        if (!empty($booking->customer_email)) {
            try {
                Mail::to($booking->customer_email)->send(new CustomerEngineerAssignedMail($booking, $engineer));
            } catch (\Throwable $e) {
                Log::warning("Failed to dispatch CustomerEngineerAssignedMail for booking #{$booking->id}: " . $e->getMessage());
            }
        }

        if ($engineer && $engineer->user && $engineer->user->email) {
            try {
                Mail::to($engineer->user->email)->send(new EngineerJobAssignedMail($engineer, $job));
            } catch (\Throwable $e) {
                Log::warning("Failed to dispatch EngineerJobAssignedMail for job #{$job->id}: " . $e->getMessage());
            }
        }

        return $this->successResponse(
            new BookingResource($booking->load(['items.service', 'vehicle', 'job.engineer.user'])),
            "Engineer {$engineer->user->name} assigned to booking."
        );
    }

    /**
     * Cancel booking and process refund.
     */
    public function cancel(int $id, Request $request): JsonResponse
    {
        $booking = Booking::find($id);
        if (!$booking) {
            return $this->errorResponse('Booking not found.', 404);
        }

        $this->stripeService->refundPayment($booking);

        if ($booking->job) {
            $booking->job->update(['status' => 'cancelled']);
        }

        // Send cancellation email to customer
        try {
            if (!empty($booking->customer_email)) {
                \Illuminate\Support\Facades\Mail::to($booking->customer_email)->send(
                    new \App\Mail\BookingCancelledMail($booking, $request->get('cancellation_reason', 'Cancelled by Super Administrator'))
                );
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Failed to send booking cancellation email to {$booking->customer_email}: " . $e->getMessage());
        }

        return $this->successResponse(
            new BookingResource($booking->fresh(['items.service', 'vehicle', 'job.engineer.user'])),
            'Booking cancelled and payment hold released/refunded.'
        );
    }

    /**
     * Process administrative refund for a booking.
     */
    public function refund(int $id, Request $request): JsonResponse
    {
        $booking = Booking::find($id);
        if (!$booking) {
            return $this->errorResponse('Booking not found.', 404);
        }

        $request->validate([
            'refund_amount' => 'nullable|numeric|min:0.50|max:' . $booking->total_amount,
            'reason' => 'nullable|string|max:255',
        ]);

        $amount = $request->filled('refund_amount') ? (float) $request->refund_amount : null;
        $reason = $request->get('reason', 'Refund requested by administrator');

        try {
            $this->stripeService->refundPayment($booking, $amount);

            try {
                if (!empty($booking->customer_email)) {
                    Mail::to($booking->customer_email)->send(
                        new \App\Mail\PaymentRefundedMail($booking, $amount ?? (float) $booking->total_amount, $reason)
                    );
                }
            } catch (\Throwable $e) {
                Log::warning("Failed to send refund email: " . $e->getMessage());
            }

            return $this->successResponse(
                new BookingResource($booking->fresh(['items.service', 'vehicle', 'job.engineer.user'])),
                'Refund processed successfully.'
            );
        } catch (\Throwable $e) {
            return $this->errorResponse("Refund failed: " . $e->getMessage(), 400);
        }
    }
}
