<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\FrontendRevalidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminReviewController extends Controller
{
    /**
     * List all customer reviews with filters.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Review::with([
            'engineer.user',
            'job.booking',
        ])->latest();

        if ($request->filled('is_published')) {
            $query->where('is_published', filter_var($request->is_published, FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('rating')) {
            $query->where('overall_rating', '>=', (int) $request->rating);
        }

        if ($request->filled('engineer_id')) {
            $query->where('engineer_id', $request->engineer_id);
        }

        $reviews = $query->paginate($request->query('per_page', 15));

        return $this->paginatedResponse($reviews, 'Reviews retrieved.');
    }

    /**
     * Toggle publish state of review.
     */
    public function togglePublish(int $id): JsonResponse
    {
        $review = Review::find($id);
        if (!$review) {
            return $this->errorResponse('Review not found.', 404);
        }

        $newStatus = !$review->is_published;
        $review->update([
            'is_published' => $newStatus,
            'published_at' => $newStatus ? ($review->published_at ?? now()) : null,
        ]);

        FrontendRevalidationService::revalidateReviews();

        return $this->successResponse($review, 'Review publish state updated.');
    }

    /**
     * Delete review.
     */
    public function destroy(int $id): JsonResponse
    {
        $review = Review::find($id);
        if (!$review) {
            return $this->errorResponse('Review not found.', 404);
        }

        $review->delete();

        FrontendRevalidationService::revalidateReviews();

        return $this->successResponse(null, 'Review deleted successfully.');
    }
}
