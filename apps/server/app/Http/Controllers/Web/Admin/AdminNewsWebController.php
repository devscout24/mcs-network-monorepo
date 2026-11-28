<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminNewsWebController extends Controller
{
    /**
     * List all articles with search, category, and status filters.
     */
    public function news(Request $request)
    {
        $search = $request->get('search');
        $categoryId = $request->get('category_id');
        $status = $request->get('status');

        $query = Article::with('category')->orderByDesc('is_featured')->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($status === 'published') {
            $query->where('is_published', true);
        } elseif ($status === 'draft') {
            $query->where('is_published', false);
        } elseif ($status === 'featured') {
            $query->where('is_featured', true);
        }

        $articles = $query->paginate(15)->withQueryString();
        $categories = ArticleCategory::orderBy('name')->get();

        return view('admin.news', compact('articles', 'categories', 'search', 'categoryId', 'status'));
    }

    /**
     * Show create article form.
     */
    public function createNews()
    {
        $categories = ArticleCategory::orderBy('name')->get();
        return view('admin.news-create', compact('categories'));
    }

    /**
     * Store new article.
     */
    public function storeNews(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255', 'unique:articles,title'],
            'category_id' => ['nullable', 'exists:article_categories,id'],
            'new_category_name' => ['nullable', 'string', 'max:100'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content' => ['required', 'string'],
            'author_name' => ['nullable', 'string', 'max:100'],
            'featured_image_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:5120'],
            'featured_image_url' => ['nullable', 'string', 'max:500'],
            'is_featured' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        // Handle category creation on the fly if provided
        $categoryId = $validated['category_id'] ?? null;
        if (empty($categoryId) && !empty($request->input('new_category_name'))) {
            $newCat = ArticleCategory::firstOrCreate(
                ['slug' => Str::slug($request->input('new_category_name'))],
                ['name' => trim($request->input('new_category_name'))]
            );
            $categoryId = $newCat->id;
        }

        // Handle image: uploaded file takes priority, then URL
        $featuredImage = null;
        if ($request->hasFile('featured_image_file')) {
            $path = $request->file('featured_image_file')->store('news', 'public');
            $featuredImage = $path;
        } elseif (!empty($request->input('featured_image_url'))) {
            $featuredImage = trim($request->input('featured_image_url'));
        }

        $isFeatured = $request->boolean('is_featured');
        $isPublished = $request->boolean('is_published');

        // Only ONE post can be featured at any time
        if ($isFeatured) {
            Article::where('is_featured', true)->update(['is_featured' => false]);
        }

        $article = Article::create([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']),
            'category_id' => $categoryId,
            'excerpt' => $validated['excerpt'] ?? null,
            'content' => $validated['content'],
            'featured_image' => $featuredImage,
            'author_name' => !empty($validated['author_name']) ? $validated['author_name'] : 'MCS Network Team',
            'is_featured' => $isFeatured,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now() : null,
            'views_count' => 0,
        ]);

        return redirect()->route('admin.news')->with('success', "Article '{$article->title}' published successfully!");
    }

    /**
     * Show edit article form.
     */
    public function editNews(int $id)
    {
        $article = Article::with('category')->findOrFail($id);
        $categories = ArticleCategory::orderBy('name')->get();
        return view('admin.news-edit', compact('article', 'categories'));
    }

    /**
     * Update existing article.
     */
    public function updateNews(Request $request, int $id)
    {
        $article = Article::findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255', "unique:articles,title,{$article->id}"],
            'category_id' => ['nullable', 'exists:article_categories,id'],
            'new_category_name' => ['nullable', 'string', 'max:100'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content' => ['required', 'string'],
            'author_name' => ['nullable', 'string', 'max:100'],
            'featured_image_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:5120'],
            'featured_image_url' => ['nullable', 'string', 'max:500'],
            'is_featured' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        // Category resolution
        $categoryId = $validated['category_id'] ?? null;
        if (empty($categoryId) && !empty($request->input('new_category_name'))) {
            $newCat = ArticleCategory::firstOrCreate(
                ['slug' => Str::slug($request->input('new_category_name'))],
                ['name' => trim($request->input('new_category_name'))]
            );
            $categoryId = $newCat->id;
        }

        // Image resolution
        $featuredImage = $article->featured_image;
        if ($request->hasFile('featured_image_file')) {
            $path = $request->file('featured_image_file')->store('news', 'public');
            $featuredImage = $path;
        } elseif ($request->filled('featured_image_url')) {
            $featuredImage = trim($request->input('featured_image_url'));
        }

        $isFeatured = $request->boolean('is_featured');
        $isPublished = $request->boolean('is_published');

        // Only ONE post can be featured at any time
        if ($isFeatured) {
            Article::where('id', '!=', $article->id)->where('is_featured', true)->update(['is_featured' => false]);
        }

        $publishedAt = $article->published_at;
        if ($isPublished && !$publishedAt) {
            $publishedAt = now();
        } elseif (!$isPublished) {
            $publishedAt = null;
        }

        $article->update([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']),
            'category_id' => $categoryId,
            'excerpt' => $validated['excerpt'] ?? null,
            'content' => $validated['content'],
            'featured_image' => $featuredImage,
            'author_name' => !empty($validated['author_name']) ? $validated['author_name'] : ($article->author_name ?: 'MCS Network Team'),
            'is_featured' => $isFeatured,
            'is_published' => $isPublished,
            'published_at' => $publishedAt,
        ]);

        return redirect()->route('admin.news')->with('success', "Article '{$article->title}' updated successfully!");
    }

    /**
     * Toggle featured status on article (ensures only 1 article is featured).
     */
    public function toggleFeaturedArticle(int $id)
    {
        $article = Article::findOrFail($id);
        $newStatus = !$article->is_featured;

        Article::setSingleFeatured($article->id, $newStatus);

        return back()->with(
            'success',
            $newStatus
                ? "Article '{$article->title}' set as the Featured Hero Post (any previous featured post was unfeatured)."
                : "Article '{$article->title}' unfeatured."
        );
    }

    /**
     * Toggle published / draft status.
     */
    public function togglePublishArticle(int $id)
    {
        $article = Article::findOrFail($id);
        $newStatus = !$article->is_published;
        $article->update([
            'is_published' => $newStatus,
            'published_at' => $newStatus ? ($article->published_at ?? now()) : null,
        ]);

        return back()->with('success', "Article '{$article->title}' publish status updated to " . ($newStatus ? 'Published' : 'Draft') . ".");
    }

    /**
     * Delete article.
     */
    public function deleteArticle(int $id)
    {
        $article = Article::findOrFail($id);
        $title = $article->title;
        $article->delete();
        return back()->with('success', "Article '{$title}' deleted.");
    }
}
