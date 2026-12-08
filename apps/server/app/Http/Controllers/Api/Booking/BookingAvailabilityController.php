<?php

namespace App\Http\Controllers\Api\Booking;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckAvailabilityRequest;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;

class BookingAvailabilityController extends Controller
{
    public function __construct(
        protected AvailabilityService $availabilityService
    ) {}

    /**
     * Check if postcode is covered and return available dates/slots.
     */
    public function check(CheckAvailabilityRequest $request): JsonResponse
    {
        $result = $this->availabilityService->getAvailableSlots(
            $request->postcode,
            $request->input('engineer_slug')
        );

        if (!$result['covered']) {
            return $this->errorResponse($result['message'], 404);
        }

        return $this->successResponse(
            $result,
            $result['message'] ?? 'Coverage confirmed and available slots generated.'
        );
    }
}
