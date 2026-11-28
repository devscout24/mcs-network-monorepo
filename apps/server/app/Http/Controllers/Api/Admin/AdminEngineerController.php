<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\EngineerProfileResource;
use App\Models\Engineer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminEngineerController extends Controller
{
    /**
     * List all platform engineers with stats.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Engineer::with('user')->orderByDesc('jobs_completed');

        if ($request->has('status')) {
            $isActive = $request->query('status') === 'active';
            $query->whereHas('user', fn($q) => $q->where('is_active', $isActive));
        }

        $engineers = $query->paginate($request->query('per_page', 15));

        $engineers->getCollection()->transform(function ($item) {
            return new EngineerProfileResource($item);
        });

        return $this->paginatedResponse($engineers, 'Engineers roster retrieved.');
    }

    /**
     * View engineer detail.
     */
    public function show(int $id): JsonResponse
    {
        $engineer = Engineer::with(['user', 'schedules', 'paymentMethods', 'earnings', 'jobs.booking'])->find($id);

        if (!$engineer) {
            return $this->errorResponse('Engineer not found.', 404);
        }

        return $this->successResponse(new EngineerProfileResource($engineer), 'Engineer detail retrieved.');
    }

    /**
     * Update engineer status (activate, suspend).
     */
    public function updateStatus(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $engineer = Engineer::with('user')->find($id);
        if (!$engineer) {
            return $this->errorResponse('Engineer not found.', 404);
        }

        $engineer->user->update(['is_active' => $request->is_active]);

        return $this->successResponse(
            new EngineerProfileResource($engineer->fresh('user')),
            $request->is_active ? 'Engineer activated.' : 'Engineer suspended.'
        );
    }
}
