<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleCategoryResource;
use App\Http\Resources\ArticleResource;
use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    /**
     * Get paginated articles list, optional category filter.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Article::where('is_published', true)
            ->with('category')
            ->orderByDesc('published_at');

        if ($request->has('category')) {
            $cat = $request->query('category');
            $query->whereHas('category', function ($q) use ($cat) {
                if (is_numeric($cat)) {
                    $q->where('id', (int) $cat);
                } else {
                    $q->where('slug', $cat);
                }
            });
        }

        if ($request->has('is_featured')) {
            $query->where('is_featured', filter_var($request->query('is_featured'), FILTER_VALIDATE_BOOLEAN));
        }

        $articles = $query->paginate($request->query('per_page', 9));

        $articles->getCollection()->transform(function ($item) {
            return new ArticleResource($item);
        });

        return $this->paginatedResponse($articles, 'Articles retrieved successfully.');
    }

    /**
     * Get the single featured article (or fallback to latest published).
     */
    public function featured(): JsonResponse
    {
        $article = Article::where('is_published', true)
            ->with('category')
            ->where('is_featured', true)
            ->first();

        if (!$article) {
            $article = Article::where('is_published', true)
                ->with('category')
                ->orderByDesc('published_at')
                ->first();
        }

        if (!$article) {
            return $this->errorResponse('No published articles available.', 404);
        }

        return $this->successResponse(
            new ArticleResource($article),
            'Featured article retrieved successfully.'
        );
    }

    /**
     * Get single article detail (supports ID or slug).
     */
    public function show(string $identifier): JsonResponse
    {
        $article = Article::where(function ($q) use ($identifier) {
                if (is_numeric($identifier)) {
                    $q->where('id', (int) $identifier);
                } else {
                    $q->where('slug', $identifier);
                }
            })
            ->where('is_published', true)
            ->with('category')
            ->first();

        if (!$article) {
            return $this->errorResponse('Article not found.', 404);
        }

        // Increment views counter
        $article->increment('views_count');

        return $this->successResponse(
            new ArticleResource($article),
            'Article retrieved successfully.'
        );
    }

    /**
     * Get list of categories with article counts.
     */
    public function categories(): JsonResponse
    {
        $categories = ArticleCategory::withCount(['articles' => function ($q) {
            $q->where('is_published', true);
        }])->get();

        return $this->successResponse(
            ArticleCategoryResource::collection($categories),
            'Article categories retrieved successfully.'
        );
    }
}
