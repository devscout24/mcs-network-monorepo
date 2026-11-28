<?php

namespace App\Http\Controllers\Api\Engineer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Engineer\CreatePaymentMethodRequest;
use App\Http\Requests\Engineer\RequestPayoutRequest;
use App\Http\Resources\EarningResource;
use App\Http\Resources\PaymentMethodResource;
use App\Http\Resources\PayoutRequestResource;
use App\Models\Earning;
use App\Models\PaymentMethod;
use App\Models\PayoutRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class EngineerEarningsController extends Controller
{
    /**
     * Get engineer earnings breakdown and paginated history.
     */
    public function index(Request $request): JsonResponse
    {
        $engineer = $request->user()->engineer;

        $available = (float) Earning::where('engineer_id', $engineer->id)
            ->where('status', 'available')
            ->sum('net_amount');

        $pending = (float) Earning::where('engineer_id', $engineer->id)
            ->where('status', 'pending')
            ->sum('net_amount');

        $totalPaid = (float) Earning::where('engineer_id', $engineer->id)
            ->where('status', 'paid')
            ->sum('net_amount');

        $thisWeek = (float) Earning::where('engineer_id', $engineer->id)
            ->where('created_at', '>=', now()->startOfWeek())
            ->sum('net_amount');

        $thisMonth = (float) Earning::where('engineer_id', $engineer->id)
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('net_amount');

        $lifetime = (float) Earning::where('engineer_id', $engineer->id)
            ->sum('net_amount');

        $earnings = Earning::where('engineer_id', $engineer->id)
            ->with(['job.booking.items.service'])
            ->orderByDesc('created_at')
            ->paginate($request->query('per_page', 15));

        $earnings->getCollection()->transform(function ($item) {
            return new EarningResource($item);
        });

        return $this->successResponse([
            'summary' => [
                'available_balance' => $available,
                'pending_balance' => $pending,
                'total_paid_out' => $totalPaid,
                'this_week' => $thisWeek,
                'this_month' => $thisMonth,
                'lifetime' => $lifetime,
            ],
            'earnings' => $earnings,
        ], 'Earnings breakdown retrieved.');
    }

    /**
     * List engineer payment methods.
     */
    public function paymentMethods(Request $request): JsonResponse
    {
        $engineer = $request->user()->engineer;

        $methods = PaymentMethod::where('engineer_id', $engineer->id)
            ->orderByDesc('is_default')
            ->get();

        return $this->successResponse(
            PaymentMethodResource::collection($methods),
            'Payment methods retrieved.'
        );
    }

    /**
     * Add a new encrypted bank payment method.
     */
    public function storePaymentMethod(CreatePaymentMethodRequest $request): JsonResponse
    {
        $engineer = $request->user()->engineer;

        $validated = $request->validated();

        if (!empty($validated['is_default'])) {
            PaymentMethod::where('engineer_id', $engineer->id)->update(['is_default' => false]);
        } else {
            $hasDefault = PaymentMethod::where('engineer_id', $engineer->id)->where('is_default', true)->exists();
            if (!$hasDefault) {
                $validated['is_default'] = true;
            }
        }

        $method = PaymentMethod::create([
            'engineer_id' => $engineer->id,
            'account_holder_name' => $validated['account_holder_name'],
            'bank_name' => $validated['bank_name'],
            'account_number' => $validated['account_number'],
            'sort_code' => $validated['sort_code'],
            'is_default' => $validated['is_default'] ?? false,
        ]);

        return $this->successResponse(
            new PaymentMethodResource($method),
            'Payment method added securely.',
            201
        );
    }

    /**
     * Delete payment method.
     */
    public function deletePaymentMethod(int $id, Request $request): JsonResponse
    {
        $method = PaymentMethod::find($id);

        if (!$method) {
            return $this->errorResponse('Payment method not found.', 404);
        }

        Gate::authorize('delete', $method);

        $method->delete();

        return $this->successResponse(null, 'Payment method removed.');
    }

    /**
     * Submit a payout request.
     */
    public function requestPayout(RequestPayoutRequest $request): JsonResponse
    {
        $engineer = $request->user()->engineer;

        $availableBalance = (float) Earning::where('engineer_id', $engineer->id)
            ->where('status', 'available')
            ->sum('net_amount');

        $requestedAmount = (float) $request->amount;

        if ($requestedAmount > $availableBalance) {
            return $this->errorResponse(
                "Requested payout of £" . number_format($requestedAmount, 2) . " exceeds your available balance of £" . number_format($availableBalance, 2),
                422
            );
        }

        // Get payment method
        $paymentMethodId = $request->payment_method_id;
        if (!$paymentMethodId) {
            $defaultMethod = PaymentMethod::where('engineer_id', $engineer->id)
                ->where('is_default', true)
                ->first();

            if (!$defaultMethod) {
                return $this->errorResponse('No payment method selected or configured on file.', 422);
            }
            $paymentMethodId = $defaultMethod->id;
        } else {
            $method = PaymentMethod::find($paymentMethodId);
            if (!$method) {
                return $this->errorResponse('Payment method not found.', 404);
            }
            Gate::authorize('view', $method);
        }

        return DB::transaction(function () use ($engineer, $requestedAmount, $paymentMethodId) {
            $ref = 'PAY-' . date('Ymd') . '-' . strtoupper(Str::random(4));

            $payout = PayoutRequest::create([
                'engineer_id' => $engineer->id,
                'payment_method_id' => $paymentMethodId,
                'reference_number' => $ref,
                'amount' => $requestedAmount,
                'status' => 'pending',
            ]);

            $payout->load('paymentMethod');

            return $this->successResponse(
                new PayoutRequestResource($payout),
                'Payout request submitted! Admin will process transfer to your bank.',
                201
            );
        });
    }

    /**
     * List engineer payout history.
     */
    public function payoutHistory(Request $request): JsonResponse
    {
        $engineer = $request->user()->engineer;

        $payouts = PayoutRequest::where('engineer_id', $engineer->id)
            ->with('paymentMethod')
            ->orderByDesc('created_at')
            ->paginate($request->query('per_page', 10));

        $payouts->getCollection()->transform(function ($item) {
            return new PayoutRequestResource($item);
        });

        return $this->paginatedResponse($payouts, 'Payout requests history retrieved.');
    }
}
