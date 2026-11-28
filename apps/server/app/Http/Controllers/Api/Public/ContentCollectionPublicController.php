<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\ContentCollection;
use Illuminate\Http\JsonResponse;

class ContentCollectionPublicController extends Controller
{
    /**
     * List all active content collections.
     */
    public function index(): JsonResponse
    {
        $collections = ContentCollection::where('is_active', true)
            ->withCount(['items' => function ($q) {
                $q->where('is_active', true);
            }])
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Content collections retrieved successfully.',
            'data' => $collections,
        ]);
    }

    /**
     * Get a specific collection with its active items.
     */
    public function show(string $key): JsonResponse
    {
        $collection = ContentCollection::where('key', $key)
            ->where('is_active', true)
            ->with(['activeItems' => function ($q) {
                $q->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
            }])
            ->first();

        if (!$collection) {
            return response()->json([
                'success' => false,
                'message' => "Content collection '{$key}' not found or inactive.",
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => "Collection '{$key}' retrieved successfully.",
            'data' => [
                'id' => $collection->id,
                'key' => $collection->key,
                'name' => $collection->name,
                'description' => $collection->description,
                'icon' => $collection->icon,
                'items' => $collection->activeItems,
            ],
        ]);
    }
}
