<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Mail\BookingCancelledMail;
use App\Mail\CustomerEngineerAssignedMail;
use App\Mail\EngineerJobAssignedMail;
use App\Mail\PaymentRefundedMail;
use App\Models\Booking;
use App\Models\Engineer;
use App\Models\Job;
use App\Services\StripePaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AdminBookingWebController extends Controller
{
    /**
     * List all bookings with status filter and search.
     */
    public function bookings(Request $request)
    {
        $status = $request->get('status', 'all');
        $search = $request->get('search');

        $query = Booking::with(['vehicle', 'job.engineer.user', 'job.referredEngineer.user', 'items.service'])->latest();

        if ($status === 'unassigned') {
            $query->whereIn('status', ['pending', 'confirmed'])
                ->where(function ($q) {
                    $q->doesntHave('job')->orWhereHas('job', fn ($jq) => $jq->whereNull('engineer_id'));
                });
        } elseif ($status === 'engineer_unavailable') {
            $query->whereHas('job', fn ($jq) => $jq->requestedEngineerUnavailable());
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%")
                    ->orWhere('customer_postcode', 'like', "%{$search}%");
            });
        }

        $bookings = $query->paginate(15)->withQueryString();
        $engineers = Engineer::with('user')->whereHas('user', fn ($q) => $q->where('is_active', true))->get();

        return view('admin.bookings', compact('bookings', 'engineers', 'status', 'search'));
    }

    /**
     * Show booking dossier.
     */
    public function showBooking(int $id)
    {
        $booking = Booking::with([
            'items.service',
            'vehicle',
            'job.engineer.user',
            'job.referredEngineer.user',
            'job.checklistResponses',
            'job.photos',
            'job.review',
            'job.earning',
        ])->findOrFail($id);

        $engineers = Engineer::with('user')->whereHas('user', fn ($q) => $q->where('is_active', true))->get();

        return view('admin.booking-detail', compact('booking', 'engineers'));
    }

    /**
     * Manually assign or reassign an engineer to a booking.
     */
    public function assignEngineer(Request $request, int $id)
    {
        $validated = $request->validate([
            'engineer_id' => ['required', 'exists:engineers,id'],
        ]);

        $booking = Booking::findOrFail($id);

        $job = Job::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'engineer_id' => $validated['engineer_id'],
                'status' => 'new',
            ]
        );

        $booking->update(['status' => 'assigned']);

        $engineer = Engineer::with('user')->find($validated['engineer_id']);

        if (! empty($booking->customer_email) && $engineer) {
            try {
                Mail::to($booking->customer_email)->send(new CustomerEngineerAssignedMail($booking, $engineer));
            } catch (\Throwable $e) {
                Log::warning("Failed to dispatch CustomerEngineerAssignedMail for booking #{$booking->id}: ".$e->getMessage());
            }
        }

        if ($engineer && $engineer->user && $engineer->user->email) {
            try {
                Mail::to($engineer->user->email)->send(new EngineerJobAssignedMail($engineer, $job));
            } catch (\Throwable $e) {
                Log::warning("Failed to dispatch EngineerJobAssignedMail for job #{$job->id}: ".$e->getMessage());
            }
        }

        return back()->with('success', "Engineer assigned to booking {$booking->reference} successfully.");
    }

    /**
     * Cancel a booking and release card authorization hold.
     */
    public function cancelBooking(Request $request, int $id)
    {
        $booking = Booking::findOrFail($id);
        $reason = $request->get('cancellation_reason', 'Cancelled by Super Administrator');

        // Call StripePaymentService to cancel hold or refund captured payment
        app(StripePaymentService::class)->refundPayment($booking);

        $booking->update([
            'status' => 'cancelled',
            'notes' => ($booking->notes ? $booking->notes."\n" : '').'Cancellation: '.$reason,
        ]);

        if ($booking->job) {
            $booking->job->update(['status' => 'cancelled']);
        }

        // Send cancellation email to customer
        try {
            if (! empty($booking->customer_email)) {
                Mail::to($booking->customer_email)->send(
                    new BookingCancelledMail($booking, $reason)
                );
            }
        } catch (\Throwable $e) {
            Log::warning("Failed to send booking cancellation email to {$booking->customer_email}: ".$e->getMessage());
        }

        Log::info('Booking cancelled by admin', [
            'booking_id' => $booking->id,
            'ref' => $booking->reference,
            'reason' => $reason,
            'customer_email' => $booking->customer_email,
        ]);

        return back()->with('success', "Booking {$booking->reference} has been cancelled and payment hold released/refunded.");
    }

    /**
     * Process full or partial refund for booking payment.
     */
    public function refundBooking(Request $request, int $id)
    {
        $booking = Booking::findOrFail($id);

        $request->validate([
            'refund_amount' => 'nullable|numeric|min:0.50|max:'.$booking->total_amount,
            'reason' => 'nullable|string|max:255',
        ]);

        $amount = $request->filled('refund_amount') ? (float) $request->refund_amount : null;
        $reason = $request->get('reason', 'Refund requested by administrator');

        try {
            app(StripePaymentService::class)->refundPayment($booking, $amount);

            Log::info('Booking refunded by admin', [
                'booking_id' => $booking->id,
                'ref' => $booking->reference,
                'amount' => $amount ?? (float) $booking->total_amount,
                'reason' => $reason,
            ]);

            try {
                if (! empty($booking->customer_email)) {
                    Mail::to($booking->customer_email)->send(
                        new PaymentRefundedMail($booking, $amount ?? (float) $booking->total_amount, $reason)
                    );
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to send refund email: '.$e->getMessage());
            }

            $formatted = number_format($amount ?? (float) $booking->total_amount, 2);

            return back()->with('success', "Refund of £{$formatted} processed successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to process refund: '.$e->getMessage());
        }
    }
}
