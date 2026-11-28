<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentCollection;
use App\Models\ContentCollectionItem;
use App\Services\FrontendRevalidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminContentCollectionController extends Controller
{
    /**
     * List all collections with item counts for admin.
     */
    public function index(): JsonResponse
    {
        $collections = ContentCollection::withCount('items')
            ->orderBy('id', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Content collections retrieved successfully.',
            'data' => $collections,
        ]);
    }

    /**
     * Get single collection with all its items.
     */
    public function show(string $key): JsonResponse
    {
        $collection = ContentCollection::where('key', $key)
            ->with(['items' => function ($q) {
                $q->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
            }])
            ->first();

        if (!$collection) {
            return response()->json([
                'success' => false,
                'message' => "Collection '{$key}' not found.",
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => "Collection '{$key}' retrieved.",
            'data' => $collection,
        ]);
    }

    /**
     * Update collection details (name, description, status).
     */
    public function update(Request $request, string $key): JsonResponse
    {
        $collection = ContentCollection::where('key', $key)->first();
        if (!$collection) {
            return response()->json(['success' => false, 'message' => 'Collection not found.'], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:100',
            'is_active' => 'sometimes|boolean',
        ]);

        $collection->update($validated);

        FrontendRevalidationService::revalidateAll();

        return response()->json([
            'success' => true,
            'message' => "Collection '{$key}' updated successfully.",
            'data' => $collection,
        ]);
    }

    /**
     * Add a new item to this collection (No JSON needed!).
     */
    public function storeItem(Request $request, string $key): JsonResponse
    {
        $collection = ContentCollection::where('key', $key)->first();
        if (!$collection) {
            return response()->json(['success' => false, 'message' => 'Collection not found.'], 404);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'icon_url' => 'nullable|string|max:500',
            'image_url' => 'nullable|string|max:500',
            'link_url' => 'nullable|string|max:500',
            'link_text' => 'nullable|string|max:100',
            'badge_text' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer',
            'is_active' => 'sometimes|boolean',
        ]);

        if (!isset($validated['sort_order'])) {
            $maxSort = $collection->items()->max('sort_order') ?? 0;
            $validated['sort_order'] = $maxSort + 1;
        }

        $item = $collection->items()->create($validated);

        FrontendRevalidationService::revalidateAll();

        return response()->json([
            'success' => true,
            'message' => 'Item added successfully.',
            'data' => $item,
        ], 201);
    }

    /**
     * Update an existing collection item.
     */
    public function updateItem(Request $request, string $key, int $itemId): JsonResponse
    {
        $collection = ContentCollection::where('key', $key)->first();
        if (!$collection) {
            return response()->json(['success' => false, 'message' => 'Collection not found.'], 404);
        }

        $item = $collection->items()->where('id', $itemId)->first();
        if (!$item) {
            return response()->json(['success' => false, 'message' => 'Item not found.'], 404);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'icon_url' => 'nullable|string|max:500',
            'image_url' => 'nullable|string|max:500',
            'link_url' => 'nullable|string|max:500',
            'link_text' => 'nullable|string|max:100',
            'badge_text' => 'nullable|string|max:50',
            'sort_order' => 'nullable|integer',
            'is_active' => 'sometimes|boolean',
        ]);

        $item->update($validated);

        FrontendRevalidationService::revalidateAll();

        return response()->json([
            'success' => true,
            'message' => 'Item updated successfully.',
            'data' => $item,
        ]);
    }

    /**
     * Delete an item from this collection.
     */
    public function deleteItem(string $key, int $itemId): JsonResponse
    {
        $collection = ContentCollection::where('key', $key)->first();
        if (!$collection) {
            return response()->json(['success' => false, 'message' => 'Collection not found.'], 404);
        }

        $item = $collection->items()->where('id', $itemId)->first();
        if (!$item) {
            return response()->json(['success' => false, 'message' => 'Item not found.'], 404);
        }

        $item->delete();

        FrontendRevalidationService::revalidateAll();

        return response()->json([
            'success' => true,
            'message' => 'Item removed from collection.',
        ]);
    }

    /**
     * Reorder items within this collection.
     */
    public function reorderItems(Request $request, string $key): JsonResponse
    {
        $collection = ContentCollection::where('key', $key)->first();
        if (!$collection) {
            return response()->json(['success' => false, 'message' => 'Collection not found.'], 404);
        }

        $validated = $request->validate([
            'order' => 'required|array',
            'order.*' => 'integer',
        ]);

        foreach ($validated['order'] as $position => $itemId) {
            $collection->items()->where('id', $itemId)->update(['sort_order' => $position + 1]);
        }

        FrontendRevalidationService::revalidateAll();

        return response()->json([
            'success' => true,
            'message' => 'Items reordered successfully.',
        ]);
    }

    /**
     * Toggle active/inactive status of an item.
     */
    public function toggleItemStatus(string $key, int $itemId): JsonResponse
    {
        $collection = ContentCollection::where('key', $key)->first();
        if (!$collection) {
            return response()->json(['success' => false, 'message' => 'Collection not found.'], 404);
        }

        $item = $collection->items()->where('id', $itemId)->first();
        if (!$item) {
            return response()->json(['success' => false, 'message' => 'Item not found.'], 404);
        }

        $item->is_active = !$item->is_active;
        $item->save();

        FrontendRevalidationService::revalidateAll();

        return response()->json([
            'success' => true,
            'message' => 'Item status updated to ' . ($item->is_active ? 'active' : 'inactive') . '.',
            'data' => $item,
        ]);
    }
}
