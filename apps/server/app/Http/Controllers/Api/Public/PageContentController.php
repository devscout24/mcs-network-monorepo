<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PageSection;
use App\Services\PageContentResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class PageContentController extends Controller
{
    public function __construct(
        protected PageContentResolver $resolver
    ) {}

    /**
     * List all published pages.
     */
    public function index(): JsonResponse
    {
        $pages = Page::where('is_active', true)
            ->select('id', 'slug', 'name', 'is_dynamic', 'show_in_footer', 'meta_title', 'meta_description', 'updated_at')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Pages retrieved successfully.',
            'data' => $pages,
        ]);
    }

    /**
     * Get full page bundle with all its active sections and content.
     * Perfect for Next.js SSR / SSG / ISR page rendering.
     */
    public function show(string $slug): JsonResponse
    {
        $normalizedSlug = match ($slug) {
            'about-us' => 'about',
            'contact-us' => 'contact',
            default => $slug,
        };

        $page = Page::where('slug', $normalizedSlug)
            ->where('is_active', true)
            ->with(['sections' => function ($q) {
                $q->where('is_active', true)
                    ->with('contentCollection.activeItems')
                    ->orderBy('sort_order', 'asc');
            }])
            ->first();

        if (!$page) {
            return response()->json([
                'success' => false,
                'message' => "Page '{$slug}' not found or inactive.",
            ], 404);
        }

        // Map sections by key for instant client consumption
        $sectionsMapped = [];
        foreach ($page->sections as $sec) {
            if ($sec->section_key === 'form_config') {
                continue;
            }
            $sectionsMapped[$sec->section_key] = $this->resolver->transformSection($sec, $page);
        }

        // Dynamically provide services_grid from central Service catalog if not statically defined in page_sections
        if ($normalizedSlug === 'services' && !isset($sectionsMapped['services_grid'])) {
            $sectionsMapped['services_grid'] = [
                'id' => 'services_grid',
                'key' => 'services_grid',
                'section_key' => 'services_grid',
                'title' => 'Service Catalogue',
                'services' => $this->resolver->resolveServicesGridItems(),
            ];
        }

        return response()->json([
            'success' => true,
            'message' => "Content for page '{$slug}' retrieved successfully.",
            'data' => [
                'page' => [
                    'id' => $page->id,
                    'slug' => $page->slug,
                    'name' => $page->name,
                    'title' => $page->name,
                    'tag' => 'LEGAL',
                    'subtitle' => $page->meta_description ?? '',
                    'content' => $page->content,
                    'bodyHtml' => !empty($page->content) ? (str_contains($page->content, '<h2') || str_contains($page->content, '<p') ? $page->content : Str::markdown($page->content)) : '',
                    'lastUpdated' => $page->updated_at ? 'Last updated: ' . $page->updated_at->format('d F Y') : 'Last updated: 27 August 2026',
                    'is_dynamic' => (bool) $page->is_dynamic,
                    'show_in_footer' => (bool) $page->show_in_footer,
                    'meta_title' => $page->meta_title,
                    'meta_description' => $page->meta_description,
                    'updated_at' => $page->updated_at,
                ],
                'sections' => $sectionsMapped,
            ],
        ]);
    }

    /**
     * Get a single section from a page.
     */
    public function section(string $slug, string $sectionKey): JsonResponse
    {
        $normalizedSlug = match ($slug) {
            'about-us' => 'about',
            'contact-us' => 'contact',
            default => $slug,
        };

        $page = Page::where('slug', $normalizedSlug)->first();
        if (!$page || $sectionKey === 'form_config') {
            return response()->json([
                'success' => false,
                'message' => "Page '{$slug}' not found.",
            ], 404);
        }

        // Dynamic fallback for services_grid on services page
        if ($normalizedSlug === 'services' && $sectionKey === 'services_grid') {
            return response()->json([
                'success' => true,
                'message' => "Section '{$sectionKey}' retrieved successfully.",
                'data' => [
                    'id' => 'services_grid',
                    'key' => 'services_grid',
                    'section_key' => 'services_grid',
                    'title' => 'Service Catalogue',
                    'services' => $this->resolver->resolveServicesGridItems(),
                ],
            ]);
        }

        $section = PageSection::where('page_id', $page->id)
            ->where('section_key', $sectionKey)
            ->where('is_active', true)
            ->with('contentCollection.activeItems')
            ->first();

        if (!$section) {
            return response()->json([
                'success' => false,
                'message' => "Section '{$sectionKey}' not found on page '{$slug}'.",
            ], 404);
        }

        $payload = $this->resolver->transformSection($section, $page);

        return response()->json([
            'success' => true,
            'message' => "Section '{$sectionKey}' retrieved successfully.",
            'data' => $payload,
        ]);
    }

    /**
     * Get streamlined global layout configuration:
     * Header: Only logo.
     * Footer: Footer logo, short description, services list, copyright text, contact info, quick links, and dynamic pages.
     */
    public function global(): JsonResponse
    {
        $layout = $this->resolver->resolveGlobalLayout();

        return response()->json([
            'success' => true,
            'message' => 'Global layout configuration retrieved successfully.',
            'data' => $layout,
        ]);
    }
}
