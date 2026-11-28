<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleResource;
use App\Models\Article;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminArticleController extends Controller
{
    /**
     * List all articles with filters.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Article::with('category')->orderByDesc('created_at');

        if ($request->has('category_id')) {
            $query->where('category_id', $request->query('category_id'));
        }

        if ($request->has('is_published')) {
            $query->where('is_published', filter_var($request->query('is_published'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->has('is_featured')) {
            $query->where('is_featured', filter_var($request->query('is_featured'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->has('search')) {
            $s = $request->query('search');
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('excerpt', 'like', "%{$s}%");
            });
        }

        $articles = $query->paginate($request->query('per_page', 15));

        $articles->getCollection()->transform(function ($item) {
            return new ArticleResource($item);
        });

        return $this->paginatedResponse($articles, 'Articles retrieved.');
    }

    /**
     * Get single article details.
     */
    public function show(int $id): JsonResponse
    {
        $article = Article::with('category')->find($id);

        if (!$article) {
            return $this->errorResponse('Article not found.', 404);
        }

        return $this->successResponse(new ArticleResource($article), 'Article details retrieved.');
    }

    /**
     * Create a new article.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255', 'unique:articles,title'],
            'category_id' => ['nullable', 'exists:article_categories,id'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'featured_image' => ['nullable', 'string', 'max:500'],
            'author_name' => ['nullable', 'string', 'max:100'],
            'is_featured' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $validated['slug'] = Str::slug($validated['title']);
        if (!empty($validated['is_published'])) {
            $validated['published_at'] = now();
        }

        if (!empty($validated['is_featured'])) {
            Article::where('is_featured', true)->update(['is_featured' => false]);
        }

        $article = Article::create($validated);

        return $this->successResponse(
            new ArticleResource($article->load('category')),
            'Article created successfully.',
            201
        );
    }

    /**
     * Update an article.
     */
    public function update(int $id, Request $request): JsonResponse
    {
        $article = Article::find($id);

        if (!$article) {
            return $this->errorResponse('Article not found.', 404);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255', "unique:articles,title,{$article->id}"],
            'category_id' => ['nullable', 'exists:article_categories,id'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['sometimes', 'string'],
            'featured_image' => ['nullable', 'string', 'max:500'],
            'author_name' => ['nullable', 'string', 'max:100'],
            'is_featured' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        if (isset($validated['title'])) {
            $validated['slug'] = Str::slug($validated['title']);
        }

        if (isset($validated['is_published'])) {
            if ($validated['is_published'] && !$article->published_at) {
                $validated['published_at'] = now();
            } elseif (!$validated['is_published']) {
                $validated['published_at'] = null;
            }
        }

        if (isset($validated['is_featured'])) {
            if ($validated['is_featured']) {
                Article::where('id', '!=', $article->id)->where('is_featured', true)->update(['is_featured' => false]);
            }
        }

        $article->update($validated);

        return $this->successResponse(
            new ArticleResource($article->fresh('category')),
            'Article updated successfully.'
        );
    }

    /**
     * Delete an article.
     */
    public function destroy(int $id): JsonResponse
    {
        $article = Article::find($id);

        if (!$article) {
            return $this->errorResponse('Article not found.', 404);
        }

        $article->delete();

        return $this->successResponse(null, 'Article deleted successfully.');
    }

    /**
     * Toggle article publish status.
     */
    public function togglePublish(int $id): JsonResponse
    {
        $article = Article::find($id);

        if (!$article) {
            return $this->errorResponse('Article not found.', 404);
        }

        $newStatus = !$article->is_published;
        $article->update([
            'is_published' => $newStatus,
            'published_at' => $newStatus ? ($article->published_at ?? now()) : null,
        ]);

        return $this->successResponse(
            new ArticleResource($article->load('category')),
            $newStatus ? 'Article published.' : 'Article unpublished (draft).'
        );
    }

    /**
     * Toggle article featured status (ensuring only 1 post is featured).
     */
    public function toggleFeatured(int $id): JsonResponse
    {
        $article = Article::find($id);

        if (!$article) {
            return $this->errorResponse('Article not found.', 404);
        }

        $newStatus = !$article->is_featured;
        Article::setSingleFeatured($article->id, $newStatus);

        return $this->successResponse(
            new ArticleResource($article->fresh('category')),
            $newStatus ? 'Article marked as featured (previous featured post unset).' : 'Article removed from featured.'
        );
    }
}
