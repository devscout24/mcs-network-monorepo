<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\FrontendRevalidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminServiceController extends Controller
{
    public function __construct(
        protected \App\Services\CacheService $cacheService
    ) {}
    /**
     * List all platform services (active and inactive) for admin management.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Service::orderBy('sort_order');

        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->has('search')) {
            $s = $request->query('search');
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%");
            });
        }

        $services = $query->paginate($request->query('per_page', 20));

        return $this->paginatedResponse($services, 'Services retrieved.');
    }

    /**
     * Get single service detail.
     */
    public function show(int $id): JsonResponse
    {
        $service = Service::find($id);

        if (!$service) {
            return $this->errorResponse('Service not found.', 404);
        }

        return $this->successResponse($service, 'Service details retrieved.');
    }

    /**
     * Update an existing service.
     */
    public function update(int $id, Request $request): JsonResponse
    {
        $service = Service::find($id);

        if (!$service) {
            return $this->errorResponse('Service not found.', 404);
        }

        // System services cannot change name or slug
        if ($service->is_system) {
            if ($request->has('name') && $request->input('name') !== $service->name) {
                return response()->json([
                    'message' => 'System service names and slugs cannot be modified.',
                    'errors' => [
                        'name' => ['System service names cannot be modified.'],
                    ],
                ], 422);
            }

            if ($request->has('slug') && $request->input('slug') !== $service->slug) {
                return response()->json([
                    'message' => 'System service names and slugs cannot be modified.',
                    'errors' => [
                        'slug' => ['System service slugs cannot be modified.'],
                    ],
                ], 422);
            }
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255', "unique:services,name,{$service->id}"],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'description' => ['sometimes', 'string'],
            'price_from' => ['sometimes', 'numeric', 'min:0'],
            'price_is_tbc' => ['nullable', 'boolean'],
            'duration_minutes' => ['nullable', 'integer', 'min:15'],
            'icon' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
            'features' => ['nullable', 'array'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
            'button_text' => ['nullable', 'string', 'max:50'],
        ]);

        if ($service->is_system) {
            unset($validated['name'], $validated['slug']);
        } elseif (isset($validated['name'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        if (isset($validated['price_from']) && !isset($validated['price_is_tbc'])) {
            $validated['price_is_tbc'] = ((float)$validated['price_from'] <= 0);
        }

        $service->update($validated);
        $this->cacheService->flushServices();
        FrontendRevalidationService::revalidateServices();

        return $this->successResponse(
            $service->fresh(),
            'Service updated successfully.'
        );
    }
}
