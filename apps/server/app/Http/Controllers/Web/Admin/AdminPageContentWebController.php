<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PageSection;
use App\Services\FrontendRevalidationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminPageContentWebController extends Controller
{
    /**
     * Display listing of all manageable frontend pages.
     */
    public function index(): View
    {
        $pages = Page::withCount('sections')
            ->orderBy('id', 'asc')
            ->get();

        return view('admin.content.index', compact('pages'));
    }

    public const SHARED_GLOBAL_SECTIONS = ['why_choose', 'training_cta'];

    /**
     * Show editor for a specific page and its sections.
     */
    public function edit(string $slug): View
    {
        if ($slug === 'contact') {
            PageSection::whereHas('page', fn($q) => $q->where('slug', 'contact'))
                ->where('section_key', 'form_config')
                ->delete();
        }

        $page = Page::where('slug', $slug)
            ->with(['sections' => function ($q) {
                $q->where('section_key', '!=', 'form_config')
                    ->orderBy('sort_order', 'asc');
            }])
            ->firstOrFail();

        $sharedSections = self::SHARED_GLOBAL_SECTIONS;

        return view('admin.content.edit', compact('page', 'sharedSections'));
    }

    /**
     * Store a newly created dynamic page.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:pages,slug',
            'content' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        $originalSlug = $validated['slug'];
        $count = 1;
        while (Page::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = "{$originalSlug}-" . (++$count);
        }

        $page = Page::create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'content' => $validated['content'] ?? null,
            'meta_title' => $validated['meta_title'] ?? $validated['name'] . ' — MCS Network',
            'meta_description' => $validated['meta_description'] ?? null,
            'is_dynamic' => true,
            'show_in_footer' => $request->has('show_in_footer'),
            'is_active' => true,
        ]);

        FrontendRevalidationService::revalidatePage($page->slug);
        FrontendRevalidationService::revalidateGlobal();

        return redirect()->route('admin.content.edit', $page->slug)
            ->with('success', "Dynamic page '{$page->name}' created successfully!");
    }

    /**
     * Update page metadata and all section form fields.
     */
    public function update(Request $request, string $slug): RedirectResponse
    {
        $page = Page::where('slug', $slug)->firstOrFail();

        // 1. Update Page-level details
        $page->update([
            'name' => $request->input('name', $page->name),
            'content' => $request->input('content', $page->content),
            'meta_title' => $request->input('meta_title'),
            'meta_description' => $request->input('meta_description'),
            'show_in_footer' => $request->has('show_in_footer'),
            'is_active' => true,
        ]);

        // 2. Update sections if provided
        $sectionsData = $request->input('sections', []);
        if ($slug === 'contact') {
            unset($sectionsData['form_config']);
            PageSection::whereHas('page', fn($q) => $q->where('slug', 'contact'))
                ->where('section_key', 'form_config')
                ->delete();
        }
        foreach ($sectionsData as $sectionKey => $data) {
            // Process items from visual editor, repeater or checklist form
            $items = null;
            if (!empty($data['items'])) {
                if (is_array($data['items'])) {
                    // Filter empty rows - support both simple string bullets and structured objects (stats, services, etc.)
                    $items = array_values(array_filter($data['items'], function ($it) {
                        if (is_string($it)) {
                            return trim($it) !== '';
                        }
                        if (is_array($it)) {
                            return count(array_filter($it, function ($v) {
                                if (is_array($v)) return !empty($v);
                                return !is_null($v) && trim((string)$v) !== '';
                            })) > 0;
                        }
                        return false;
                    }));

                    // Normalize features list and boolean flags if present
                    foreach ($items as &$item) {
                        if (is_array($item)) {
                            if (isset($item['features'])) {
                                if (is_string($item['features'])) {
                                    $item['features'] = array_values(array_filter(array_map('trim', preg_split('/\r\n|\n|,/', $item['features']))));
                                }
                            }
                            if (isset($item['isFeatured'])) {
                                $item['isFeatured'] = filter_var($item['isFeatured'], FILTER_VALIDATE_BOOLEAN);
                            }
                        }
                    }
                    unset($item);
                } else {
                    $items = json_decode($data['items'], true);
                }
            }

            $collectionId = !empty($data['content_collection_id']) ? (int)$data['content_collection_id'] : null;
            if ($sectionKey === 'why_choose') {
                $collectionId = null;
            }

            $existingSection = \App\Models\PageSection::where('page_id', $page->id)->where('section_key', $sectionKey)->first();
            $metadata = $existingSection->metadata ?? [];

            if (isset($data['metadata'])) {
                if (is_array($data['metadata'])) {
                    $metadata = array_merge($metadata, $data['metadata']);
                } elseif (is_string($data['metadata'])) {
                    $decoded = json_decode($data['metadata'], true);
                    if (is_array($decoded)) {
                        $metadata = array_merge($metadata, $decoded);
                    }
                }
            }

            // Section-specific metadata syncing
            if ($sectionKey === 'story') {
                if (!empty($data['image_alt'])) {
                    $metadata['imageAlt'] = $data['image_alt'];
                }
                if (!empty($data['description'])) {
                    $metadata['paragraphs'] = array_values(array_filter(preg_split('/\r\n\r\n|\n\n/', $data['description'])));
                }
            } elseif ($sectionKey === 'training_cta') {
                if (!empty($data['highlight_text'])) {
                    $metadata['highlight'] = $data['highlight_text'];
                }
                if (!empty($data['background_image'])) {
                    $metadata['imageSrc'] = $data['background_image'];
                }
            } elseif ($sectionKey === 'why_choose') {
                if (!empty($data['background_image'])) {
                    $metadata['vanImageSrc'] = $data['background_image'];
                }
            } elseif ($sectionKey === 'header' && $page->slug === 'global') {
                if (!empty($data['background_image'])) {
                    $metadata['logo_url'] = $data['background_image'];
                }
                if (!empty($data['alt_text'])) {
                    $metadata['alt_text'] = $data['alt_text'];
                }
            } elseif ($sectionKey === 'footer' && $page->slug === 'global') {
                if (!empty($data['background_image'])) {
                    $metadata['footer_logo'] = $data['background_image'];
                }
                if (!empty($data['description'])) {
                    $metadata['short_description'] = $data['description'];
                }
                if (!empty($data['subtitle'])) {
                    $metadata['copyright_text'] = $data['subtitle'];
                }
                if (isset($data['phone'])) {
                    $metadata['phone'] = $data['phone'];
                }
                if (isset($data['email'])) {
                    $metadata['email'] = $data['email'];
                }
                if (isset($data['coverage'])) {
                    $metadata['coverage'] = $data['coverage'];
                }
                if (isset($data['address'])) {
                    $metadata['address'] = is_array($data['address'])
                        ? array_values(array_filter(array_map('trim', $data['address'])))
                        : array_values(array_filter(array_map('trim', explode("\n", (string) $data['address']))));
                }
            }

            $sectionPayload = [
                'content_collection_id' => $collectionId,
                'title' => array_key_exists('title', $data) ? $data['title'] : $existingSection?->title,
                'highlight_text' => array_key_exists('highlight_text', $data) ? $data['highlight_text'] : $existingSection?->highlight_text,
                'subtitle' => array_key_exists('subtitle', $data) ? $data['subtitle'] : $existingSection?->subtitle,
                'description' => array_key_exists('description', $data) ? $data['description'] : $existingSection?->description,
                'button_text' => array_key_exists('button_text', $data) ? $data['button_text'] : $existingSection?->button_text,
                'button_url' => array_key_exists('button_url', $data) ? $data['button_url'] : $existingSection?->button_url,
                'secondary_button_text' => array_key_exists('secondary_button_text', $data) ? $data['secondary_button_text'] : $existingSection?->secondary_button_text,
                'secondary_button_url' => array_key_exists('secondary_button_url', $data) ? $data['secondary_button_url'] : $existingSection?->secondary_button_url,
                'background_image' => array_key_exists('background_image', $data) ? $data['background_image'] : $existingSection?->background_image,
                'mobile_background_image' => array_key_exists('mobile_background_image', $data) ? $data['mobile_background_image'] : $existingSection?->mobile_background_image,
                'items' => !is_null($items) ? $items : $existingSection?->items,
                'metadata' => !empty($metadata) ? $metadata : ($existingSection->metadata ?? null),
                'is_active' => true,
            ];

            \App\Models\PageSection::updateOrCreate(
                ['page_id' => $page->id, 'section_key' => $sectionKey],
                $sectionPayload
            );

            // Cross-Page Global Synchronization:
            // Sections like why_choose and training_cta are repeated items across multiple pages (Home, About, Services).
            // When updated on ANY page, automatically sync changes to all other pages containing this section key.
            if (in_array($sectionKey, self::SHARED_GLOBAL_SECTIONS, true)) {
                $siblingSections = \App\Models\PageSection::where('section_key', $sectionKey)
                    ->where('page_id', '!=', $page->id)
                    ->get();

                foreach ($siblingSections as $sibling) {
                    $siblingUpdate = [];
                    foreach (['title', 'highlight_text', 'subtitle', 'description', 'button_text', 'button_url', 'secondary_button_text', 'secondary_button_url', 'background_image', 'mobile_background_image'] as $field) {
                        if (array_key_exists($field, $data)) {
                            $siblingUpdate[$field] = $data[$field];
                        }
                    }
                    if (!is_null($items)) {
                        $siblingUpdate['items'] = $items;
                    }
                    if (!empty($metadata)) {
                        $siblingUpdate['metadata'] = $metadata;
                    }
                    $siblingUpdate['content_collection_id'] = $collectionId;
                    $siblingUpdate['is_active'] = true;

                    $sibling->update($siblingUpdate);
                }
            }
        }

        FrontendRevalidationService::revalidatePage($slug);
        if ($slug === 'global') {
            FrontendRevalidationService::revalidateGlobal();
        }

        $sharedUpdated = !empty(array_intersect(array_keys($sectionsData), self::SHARED_GLOBAL_SECTIONS));
        if ($sharedUpdated) {
            FrontendRevalidationService::revalidateAll();
        }

        $successMsg = "Page '{$page->name}' content saved and published live successfully!";
        if ($sharedUpdated) {
            $successMsg .= " Shared sections (Why Choose, Engineer Training CTA) were automatically synchronized across all pages.";
        }

        return redirect()->route('admin.content.edit', $slug)
            ->with('success', $successMsg);
    }

    /**
     * Delete a dynamic page.
     */
    public function destroy(string $slug): RedirectResponse
    {
        $protected = ['home', 'about', 'services', 'contact', 'engineer-application', 'global'];
        if (in_array($slug, $protected)) {
            return redirect()->route('admin.content.index')
                ->with('error', "Core system page '{$slug}' cannot be deleted.");
        }

        $page = Page::where('slug', $slug)->firstOrFail();
        $name = $page->name;
        $page->delete();

        FrontendRevalidationService::revalidatePage($slug);
        FrontendRevalidationService::revalidateGlobal();

        return redirect()->route('admin.content.index')
            ->with('success', "Dynamic page '{$name}' deleted successfully!");
    }

    /**
     * Upload an image asset for a page section.
     */
    public function uploadMedia(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp,svg|max:8192',
        ]);

        $file = $request->file('image');
        $fileName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '-' . time() . '.' . $file->getClientOriginalExtension();
        
        $path = $file->storeAs('content', $fileName, 'public');
        $url = Storage::disk('public')->url($path);

        return response()->json([
            'success' => true,
            'url' => $url,
            'path' => $path,
        ]);
    }
}
