<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PayoutRequestResource;
use App\Mail\PayoutProcessedMail;
use App\Models\Earning;
use App\Models\PayoutRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class AdminPayoutController extends Controller
{
    /**
     * List all platform payout requests with status filter.
     */
    public function index(Request $request): JsonResponse
    {
        $query = PayoutRequest::with(['engineer.user', 'paymentMethod'])
            ->orderByDesc('created_at');

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->has('engineer_id')) {
            $query->where('engineer_id', $request->query('engineer_id'));
        }

        $payouts = $query->paginate($request->query('per_page', 15));

        $payouts->getCollection()->transform(function ($item) {
            return new PayoutRequestResource($item);
        });

        return $this->paginatedResponse($payouts, 'Payout requests retrieved.');
    }

    /**
     * View single payout request details.
     */
    public function show(int $id): JsonResponse
    {
        $payout = PayoutRequest::with(['engineer.user', 'paymentMethod'])->find($id);

        if (!$payout) {
            return $this->errorResponse('Payout request not found.', 404);
        }

        return $this->successResponse(new PayoutRequestResource($payout), 'Payout request detail retrieved.');
    }

    /**
     * Approve and process payout request (bank transfer sent).
     */
    public function approve(int $id, Request $request): JsonResponse
    {
        $payout = PayoutRequest::with(['engineer', 'paymentMethod'])->find($id);

        if (!$payout) {
            return $this->errorResponse('Payout request not found.', 404);
        }

        if ($payout->status !== 'pending') {
            return $this->errorResponse("This payout request cannot be approved because it is already {$payout->status}.", 422);
        }

        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        return DB::transaction(function () use ($payout, $request) {
            // Update payout request status
            $payout->update([
                'status' => 'processed',
                'admin_notes' => $request->input('admin_notes', 'Bank transfer processed by Admin.'),
                'processed_at' => now(),
            ]);

            // Deduct available earnings by marking them as paid up to payout amount
            $remaining = (float) $payout->amount;
            $availableEarnings = Earning::where('engineer_id', $payout->engineer_id)
                ->where('status', 'available')
                ->orderBy('created_at')
                ->get();

            foreach ($availableEarnings as $earning) {
                if ($remaining <= 0) {
                    break;
                }

                $earning->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                ]);

                $remaining -= (float) $earning->net_amount;
            }

            try {
                if ($payout->engineer?->user?->email) {
                    Mail::to($payout->engineer->user->email)->send(new PayoutProcessedMail($payout));
                }
            } catch (\Exception $e) {
                // Log and proceed
            }

            return $this->successResponse(
                new PayoutRequestResource($payout->fresh(['engineer.user', 'paymentMethod'])),
                "Payout #{$payout->reference_number} approved and marked as processed."
            );
        });
    }

    /**
     * Reject payout request and release balance back to engineer.
     */
    public function reject(int $id, Request $request): JsonResponse
    {
        $payout = PayoutRequest::with(['engineer', 'paymentMethod'])->find($id);

        if (!$payout) {
            return $this->errorResponse('Payout request not found.', 404);
        }

        if ($payout->status !== 'pending') {
            return $this->errorResponse("This payout request cannot be rejected because it is already {$payout->status}.", 422);
        }

        $request->validate([
            'admin_notes' => ['required', 'string', 'max:1000'],
        ]);

        $payout->update([
            'status' => 'rejected',
            'admin_notes' => $request->input('admin_notes'),
            'processed_at' => now(),
        ]);

        return $this->successResponse(
            new PayoutRequestResource($payout->fresh(['engineer.user', 'paymentMethod'])),
            "Payout #{$payout->reference_number} has been rejected. Earnings remain in engineer's available balance."
        );
    }
}
