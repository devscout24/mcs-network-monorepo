<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\FrontendRevalidationService;
use Illuminate\Http\Request;

class AdminReviewWebController extends Controller
{
    /**
     * List customer reviews with moderation controls and rating stats.
     */
    public function reviews(Request $request)
    {
        $status = $request->get('status', 'all');
        $query = Review::with(['engineer.user', 'job.booking'])->latest();

        if ($status === 'published') {
            $query->where('is_published', true);
        } elseif ($status === 'hidden') {
            $query->where('is_published', false);
        }

        $reviews = $query->paginate(15)->withQueryString();

        $stats = [
            'average_rating' => round((float) Review::whereNotNull('overall_rating')->avg('overall_rating'), 2) ?: 5.0,
            'total_reviews' => Review::whereNotNull('overall_rating')->count(),
            'published_count' => Review::where('is_published', true)->count(),
            'hidden_count' => Review::where('is_published', false)->count(),
        ];

        return view('admin.reviews', compact('reviews', 'stats', 'status'));
    }

    /**
     * Toggle review published status.
     */
    public function toggleReviewPublish(int $id)
    {
        $review = Review::findOrFail($id);
        $newStatus = !$review->is_published;
        $review->update([
            'is_published' => $newStatus,
            'published_at' => $newStatus ? ($review->published_at ?? now()) : null,
        ]);

        FrontendRevalidationService::revalidateReviews();

        return back()->with('success', $newStatus ? 'Review published successfully.' : 'Review hidden from public view.');
    }

    /**
     * Delete customer review.
     */
    public function deleteReview(int $id)
    {
        Review::findOrFail($id)->delete();

        FrontendRevalidationService::revalidateReviews();

        return back()->with('success', 'Review deleted successfully.');
    }
}
