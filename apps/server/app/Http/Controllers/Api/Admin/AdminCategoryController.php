<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ArticleCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminCategoryController extends Controller
{
    /**
     * List all article categories with article counts.
     */
    public function index(): JsonResponse
    {
        $categories = ArticleCategory::withCount('articles')->orderBy('name')->get();

        return $this->successResponse($categories, 'Article categories retrieved.');
    }

    /**
     * Create a new category.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:article_categories,name'],
        ]);

        $category = ArticleCategory::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
        ]);

        return $this->successResponse($category, 'Category created successfully.', 201);
    }

    /**
     * Update a category.
     */
    public function update(int $id, Request $request): JsonResponse
    {
        $category = ArticleCategory::find($id);

        if (!$category) {
            return $this->errorResponse('Category not found.', 404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', "unique:article_categories,name,{$category->id}"],
        ]);

        $category->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
        ]);

        return $this->successResponse($category, 'Category updated successfully.');
    }

    /**
     * Delete a category.
     */
    public function destroy(int $id): JsonResponse
    {
        $category = ArticleCategory::find($id);

        if (!$category) {
            return $this->errorResponse('Category not found.', 404);
        }

        $category->delete();

        return $this->successResponse(null, 'Category deleted successfully.');
    }
}
