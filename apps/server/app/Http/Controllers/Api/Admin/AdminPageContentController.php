<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PageSection;
use App\Services\FrontendRevalidationService;
use Database\Seeders\PageContentSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminPageContentController extends Controller
{
    /**
     * List all pages with section counts and status.
     */
    public function index(): JsonResponse
    {
        $pages = Page::withCount('sections')
            ->orderBy('id', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Pages retrieved successfully.',
            'data' => $pages,
        ]);
    }

    /**
     * Get page detail with all its sections (including inactive).
     */
    public function show(string $slug): JsonResponse
    {
        $page = Page::where('slug', $slug)
            ->with(['sections' => function ($q) {
                $q->orderBy('sort_order', 'asc');
            }])
            ->first();

        if (!$page) {
            return response()->json([
                'success' => false,
                'message' => "Page '{$slug}' not found.",
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => "Page '{$slug}' structure retrieved.",
            'data' => $page,
        ]);
    }

    /**
     * Create a new dynamic page (e.g. Terms & Services, Privacy Policy, Custom Policy).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:pages,slug',
            'content' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'show_in_footer' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $originalSlug = $validated['slug'];
        $count = 1;
        while (Page::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = "{$originalSlug}-" . (++$count);
        }

        $validated['is_dynamic'] = true;
        $validated['show_in_footer'] = isset($validated['show_in_footer']) ? (bool)$validated['show_in_footer'] : true;
        $validated['is_active'] = isset($validated['is_active']) ? (bool)$validated['is_active'] : true;

        $page = Page::create($validated);

        FrontendRevalidationService::revalidatePage($page->slug);
        FrontendRevalidationService::revalidateGlobal();

        return response()->json([
            'success' => true,
            'message' => "Dynamic page '{$page->name}' created successfully.",
            'data' => $page,
        ], 201);
    }

    /**
     * Update page SEO metadata, content, and name.
     */
    public function updatePage(Request $request, string $slug): JsonResponse
    {
        $page = Page::where('slug', $slug)->first();
        if (!$page) {
            return response()->json([
                'success' => false,
                'message' => "Page '{$slug}' not found.",
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'content' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'show_in_footer' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ]);

        $page->update($validated);

        FrontendRevalidationService::revalidatePage($slug);
        if ($slug === 'global') {
            FrontendRevalidationService::revalidateGlobal();
        }

        return response()->json([
            'success' => true,
            'message' => "Page '{$slug}' updated successfully.",
            'data' => $page,
        ]);
    }

    /**
     * Update or create a section under a specific page.
     */
    public function updateSection(Request $request, string $slug, string $sectionKey): JsonResponse
    {
        $page = Page::where('slug', $slug)->first();
        if (!$page) {
            return response()->json([
                'success' => false,
                'message' => "Page '{$slug}' not found.",
            ], 404);
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'highlight_text' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'button_text' => 'nullable|string|max:255',
            'button_url' => 'nullable|string|max:255',
            'secondary_button_text' => 'nullable|string|max:255',
            'secondary_button_url' => 'nullable|string|max:255',
            'background_image' => 'nullable|string|max:500',
            'mobile_background_image' => 'nullable|string|max:500',
            'items' => 'nullable|array',
            'metadata' => 'nullable|array',
            'sort_order' => 'nullable|integer',
            'is_active' => 'sometimes|boolean',
        ]);

        $section = PageSection::updateOrCreate(
            ['page_id' => $page->id, 'section_key' => $sectionKey],
            $validated
        );

        FrontendRevalidationService::revalidatePage($slug);
        if ($slug === 'global') {
            FrontendRevalidationService::revalidateGlobal();
        }

        return response()->json([
            'success' => true,
            'message' => "Section '{$sectionKey}' on page '{$slug}' updated successfully.",
            'data' => $section,
        ]);
    }

    /**
     * Delete a section from a page.
     */
    public function deleteSection(string $slug, string $sectionKey): JsonResponse
    {
        $page = Page::where('slug', $slug)->first();
        if (!$page) {
            return response()->json(['success' => false, 'message' => 'Page not found.'], 404);
        }

        $section = PageSection::where('page_id', $page->id)
            ->where('section_key', $sectionKey)
            ->first();

        if (!$section) {
            return response()->json(['success' => false, 'message' => 'Section not found.'], 404);
        }

        $section->delete();

        FrontendRevalidationService::revalidatePage($slug);

        return response()->json([
            'success' => true,
            'message' => "Section '{$sectionKey}' deleted successfully.",
        ]);
    }

    /**
     * Upload an image asset for hero banners, icons, or section photography.
     */
    public function uploadMedia(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|image|mimes:jpeg,png,jpg,webp,svg|max:8192',
        ]);

        $file = $request->file('file');
        $fileName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '-' . time() . '.' . $file->getClientOriginalExtension();
        
        $path = $file->storeAs('content', $fileName, 'public');
        $url = Storage::disk('public')->url($path);

        return response()->json([
            'success' => true,
            'message' => 'Image uploaded successfully.',
            'data' => [
                'path' => $path,
                'url' => $url,
                'name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
            ],
        ], 201);
    }

    /**
     * Reset a page's copy and sections to system seed defaults.
     */
    public function resetDefaults(string $slug): JsonResponse
    {
        $page = Page::where('slug', $slug)->first();
        if (!$page) {
            return response()->json(['success' => false, 'message' => 'Page not found.'], 404);
        }

        // Re-run the seeder to restore defaults
        (new PageContentSeeder())->run();

        $page->refresh()->load('sections');

        FrontendRevalidationService::revalidatePage($slug);

        return response()->json([
            'success' => true,
            'message' => "Page '{$slug}' reset to default content.",
            'data' => $page,
        ]);
    }

    /**
     * Delete a dynamic page (protected system pages cannot be deleted).
     */
    public function destroy(string $slug): JsonResponse
    {
        $protected = ['home', 'about', 'services', 'contact', 'engineer-application', 'global'];
        if (in_array($slug, $protected)) {
            return response()->json([
                'success' => false,
                'message' => "Core system page '{$slug}' cannot be deleted.",
            ], 403);
        }

        $page = Page::where('slug', $slug)->first();
        if (!$page) {
            return response()->json([
                'success' => false,
                'message' => "Page '{$slug}' not found.",
            ], 404);
        }

        $page->delete();

        FrontendRevalidationService::revalidatePage($slug);
        FrontendRevalidationService::revalidateGlobal();

        return response()->json([
            'success' => true,
            'message' => "Page '{$slug}' deleted successfully.",
        ]);
    }
}
