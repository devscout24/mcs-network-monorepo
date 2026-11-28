<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function __construct(
        protected \App\Services\CacheService $cacheService
    ) {}

    /**
     * List all active services.
     */
    public function index(Request $request): JsonResponse
    {
        $services = Service::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return $this->successResponse(
            ServiceResource::collection($services),
            'Services retrieved successfully.'
        );
    }

    /**
     * Get single service detail (supports ID or slug).
     */
    public function show(string $identifier): JsonResponse
    {
        $service = Service::where(function ($q) use ($identifier) {
                if (is_numeric($identifier)) {
                    $q->where('id', (int) $identifier);
                } else {
                    $q->where('slug', $identifier);
                }
            })
            ->where('is_active', true)
            ->first();

        if (!$service) {
            return $this->errorResponse('Service not found.', 404);
        }

        return $this->successResponse(
            new ServiceResource($service),
            'Service retrieved successfully.'
        );
    }
}
