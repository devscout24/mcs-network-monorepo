<?php

namespace App\Services;

use App\Models\Page;
use App\Models\PageSection;
use App\Models\Service;
use Illuminate\Support\Str;

class PageContentResolver
{
    /**
     * Transform a section into a rich payload matching both Laravel conventions
     * and Next.js / TypeScript interface contracts.
     *
     * @return array<string, mixed>
     */
    public function transformSection(PageSection $sec, ?Page $page = null): array
    {
        $resolvedItems = $sec->getResolvedItems();

        $sectionPayload = [
            'id' => $sec->id,
            'key' => $sec->section_key,
            'section_key' => $sec->section_key,
            'content_collection_id' => $sec->content_collection_id,
            'content_collection_key' => $sec->contentCollection?->key,
            'title' => $sec->title,
            'highlight_text' => $sec->highlight_text,
            'highlightText' => $sec->highlight_text,
            'subtitle' => $sec->subtitle,
            'tag' => $sec->subtitle,
            'tagline' => $sec->subtitle,
            'description' => $sec->description,
            'button_text' => $sec->button_text,
            'buttonText' => $sec->button_text,
            'button_url' => $sec->button_url,
            'buttonHref' => $sec->button_url,
            'secondary_button_text' => $sec->secondary_button_text,
            'secondaryButtonText' => $sec->secondary_button_text,
            'secondary_button_url' => $sec->secondary_button_url,
            'secondaryButtonHref' => $sec->secondary_button_url,
            'background_image' => $sec->background_image,
            'backgroundImage' => $sec->background_image,
            'mobile_background_image' => $sec->mobile_background_image,
            'mobileBackgroundImage' => $sec->mobile_background_image,
            'imageSrc' => $sec->background_image,
            'items' => $resolvedItems,
            'metadata' => $sec->metadata ?? [],
            'sort_order' => $sec->sort_order,
            'updated_at' => $sec->updated_at,
        ];

        // 1. Hero Sections
        if ($sec->section_key === 'hero') {
            $sectionPayload['primaryCta'] = [
                'label' => $sec->button_text ?? '',
                'href' => $sec->button_url ?? '',
            ];
            $sectionPayload['secondaryCta'] = [
                'label' => $sec->secondary_button_text ?? '',
                'href' => $sec->secondary_button_url ?? '',
            ];
        }

        // 2. Features Strip
        if ($sec->section_key === 'features_strip') {
            $sectionPayload['features'] = $resolvedItems;
        }

        // 3. Homepage Services Showcase (Live synced with database Service catalog)
        if ($sec->section_key === 'services') {
            $sectionPayload['tag'] = $sec->subtitle ?? 'OUR SERVICES';
            $sectionPayload['services'] = $this->resolveHomepageServices($resolvedItems);
        }

        // 4. Services Grid (Services Page - Live synced with database Service catalog)
        if ($sec->section_key === 'services_grid') {
            $sectionPayload['services'] = $this->resolveServicesGridItems($resolvedItems);
        }

        // 5. Why Choose Band
        if ($sec->section_key === 'why_choose') {
            $benefitsList = [];
            foreach ($resolvedItems as $b) {
                if (is_string($b) && trim($b) !== '') {
                    $benefitsList[] = $b;
                } elseif (is_array($b) && !empty($b['title'])) {
                    $benefitsList[] = (string) $b['title'];
                }
            }
            $sectionPayload['tag'] = $sec->subtitle ?? 'WHY CHOOSE MCS NETWORK?';
            $sectionPayload['benefits'] = $benefitsList;
            $sectionPayload['buttonText'] = $sec->button_text ?? 'ABOUT US';
            $sectionPayload['buttonHref'] = $sec->button_url ?? '/about-us';
            $sectionPayload['imageSrc'] = $sec->background_image ?? '/images/mcs-van.png';
        }

        // 6. Engineer Training CTA Banner
        if ($sec->section_key === 'training_cta') {
            $sectionPayload['highlight'] = $sec->highlight_text ?? 'MCS NETWORK ENGINEER';
            $sectionPayload['buttonText'] = $sec->button_text ?? 'FIND OUT MORE';
            $sectionPayload['buttonHref'] = $sec->button_url ?? '/engineer-training';
            $sectionPayload['imageSrc'] = $sec->background_image ?? '/images/engineer-training-panel.png';
        }

        // 7. About Story Section
        if ($sec->section_key === 'story') {
            $paragraphs = $sec->metadata['paragraphs'] ?? null;
            if (empty($paragraphs) && !empty($sec->description)) {
                $paragraphs = array_values(array_filter(preg_split('/\r\n\r\n|\n\n/', (string) $sec->description) ?: []));
            }
            $sectionPayload['paragraphs'] = $paragraphs ?? [];
            $sectionPayload['imageSrc'] = $sec->background_image ?? ($sec->metadata['imageSrc'] ?? '/images/about-team.png');
            $sectionPayload['imageAlt'] = $sec->metadata['imageAlt'] ?? ($sec->title ?? 'MCS Network team');
        }

        // 8. Stats Strip
        if ($sec->section_key === 'stats') {
            $sectionPayload['stats'] = $resolvedItems;
        }

        // 9. Values Strip
        if ($sec->section_key === 'values') {
            $sectionPayload['values'] = $resolvedItems;
        }

        // 10. Contact Details Panel
        if ($sec->section_key === 'contact_details') {
            $panelItems = [];
            foreach ($resolvedItems as $it) {
                if (is_array($it)) {
                    $itemId = $it['id'] ?? '';
                    $iconName = match ($itemId) {
                        'phone' => 'phone',
                        'email' => 'mail',
                        'coverage' => 'map-pin',
                        'hours' => 'clock',
                        default => $it['iconName'] ?? 'phone',
                    };
                    $panelItems[] = array_merge($it, ['iconName' => $iconName]);
                }
            }
            $finalPanelItems = !empty($panelItems) ? $panelItems : $resolvedItems;
            $sectionPayload['items'] = $finalPanelItems;
            $sectionPayload['panelItems'] = $finalPanelItems;
        }

        // 11. Checklist Items (Engineer Application)
        if ($sec->section_key === 'checklist') {
            $checklistBullets = [];
            foreach ($resolvedItems as $it) {
                if (is_string($it) && trim($it) !== '') {
                    $checklistBullets[] = $it;
                } elseif (is_array($it) && !empty($it['title'])) {
                    $checklistBullets[] = (string) $it['title'];
                }
            }
            $sectionPayload['tag'] = $sec->subtitle ?? 'JOIN OUR NETWORK';
            $sectionPayload['checklist'] = $checklistBullets;
        }

        // 13. Application Form (Engineer Application)
        if ($sec->section_key === 'application_form') {
            $sectionPayload['tag'] = $sec->subtitle ?? 'ENGINEER APPLICATION';
            $sectionPayload['submitButtonText'] = $sec->button_text ?? 'Submit Application';
        }

        // 14. Benefits (Engineer Training)
        if ($sec->section_key === 'benefits') {
            $sectionPayload['benefits'] = $resolvedItems;
        }

        // 15. Steps (Engineer Training)
        if ($sec->section_key === 'steps') {
            $sectionPayload['steps'] = $resolvedItems;
        }

        // 16. Bottom CTA (Engineer Training)
        if ($sec->section_key === 'bottom_cta') {
            $sectionPayload['buttonText'] = $sec->button_text ?? 'Apply Now';
            $sectionPayload['buttonHref'] = $sec->button_url ?? '/engineer-application';
        }

        return $sectionPayload;
    }

    /**
     * Resolve layout configuration for global header and footer.
     *
     * @return array<string, mixed>
     */
    public function resolveGlobalLayout(): array
    {
        $globalPage = Page::where('slug', 'global')->with('sections')->first();
        $headerSection = $globalPage?->sections->firstWhere('section_key', 'header');
        $footerSection = $globalPage?->sections->firstWhere('section_key', 'footer');

        // Dynamic footer legal pages managed by admin
        $dynamicPages = Page::where('is_dynamic', true)
            ->where('is_active', true)
            ->where('show_in_footer', true)
            ->select('id', 'name', 'slug')
            ->get()
            ->map(function (Page $p) {
                return [
                    'id' => $p->id,
                    'title' => $p->name,
                    'label' => $p->name,
                    'slug' => $p->slug,
                    'href' => '/' . $p->slug,
                    'url' => '/' . $p->slug,
                ];
            });

        $headerData = [
            'logo_url' => $headerSection?->metadata['logo_url'] ?? ($headerSection->background_image ?? '/logo.png'),
            'alt_text' => $headerSection?->metadata['alt_text'] ?? 'MCS Network',
        ];

        // Format services items so each item has both 'href' and 'url'
        $rawServices = $footerSection->items ?? [
            ['label' => 'Motorhome Habitation Check', 'url' => '/services#motorhome-habitation-check'],
            ['label' => 'Caravan Servicing', 'url' => '/services#caravan-servicing'],
            ['label' => 'Twin Axle Caravan Servicing', 'url' => '/services#twin-axle-caravan-servicing'],
            ['label' => 'Gas Safety Checks', 'url' => '/services#gas-safety-checks'],
            ['label' => 'Electrical Checks', 'url' => '/services#electrical-checks'],
            ['label' => 'Water & Damp Checks', 'url' => '/services#water-damp-checks'],
            ['label' => 'Repairs', 'url' => '/services#repairs'],
        ];

        try {
            $inactiveSlugs = \App\Models\Service::where('is_active', false)
                ->pluck('slug')
                ->map(fn ($s) => strtolower((string) $s))
                ->all();

            if (!empty($inactiveSlugs)) {
                $legacyAliases = [
                    'habitation' => 'motorhome-habitation-check',
                    'gas' => 'gas-safety-checks',
                    'electrical' => 'electrical-checks',
                    'damp' => 'water-damp-checks',
                    'water-damp' => 'water-damp-checks',
                ];

                $rawServices = array_values(array_filter($rawServices, function ($item) use ($inactiveSlugs, $legacyAliases) {
                    $href = (string) ($item['href'] ?? ($item['url'] ?? ''));
                    if (preg_match('/\/services#([a-z0-9\-_]+)/i', $href, $matches)) {
                        $fragment = strtolower($matches[1]);
                        $resolvedSlug = $legacyAliases[$fragment] ?? $fragment;
                        return !in_array($resolvedSlug, $inactiveSlugs, true);
                    }
                    return true;
                }));
            }
        } catch (\Throwable $e) {
            // Fail gracefully if services table is unavailable
        }

        $servicesList = array_map(function ($item) {
            $href = $item['href'] ?? ($item['url'] ?? '/services');
            return [
                'label' => $item['label'] ?? ($item['title'] ?? ''),
                'href' => $href,
                'url' => $href,
            ];
        }, $rawServices);

        $rawAddress = $footerSection?->metadata['address'] ?? [
            'Rogart Street Campus',
            '4 Rogart Street',
            'Glasgow',
            'G40 2AA',
        ];
        $addressLines = is_array($rawAddress)
            ? $rawAddress
            : array_values(array_filter(array_map('trim', explode("\n", (string) $rawAddress))));

        $contactInfo = [
            'title' => $footerSection?->metadata['contact_title'] ?? 'Contact Us',
            'phone' => $footerSection?->metadata['phone'] ?? (\App\Models\SiteSetting::get('contact_phone', '0330 127 6009')),
            'email' => $footerSection?->metadata['email'] ?? (\App\Models\SiteSetting::get('contact_email', 'info@mcsnetwork.co.uk')),
            'coverage' => $footerSection?->metadata['coverage'] ?? 'Launching across Scotland, coming soon UK-wide',
            'address' => $addressLines,
        ];

        $socialLinks = [
            'facebook' => (string) \App\Models\SiteSetting::get('social_facebook_url', 'https://www.facebook.com/mcsnetworkuk'),
            'instagram' => (string) \App\Models\SiteSetting::get('social_instagram_url', 'https://www.instagram.com/mcsnetworkuk?cnvx=Y3h5OGl3M3dkYXo3&utm_source=qr'),
        ];

        $quickLinks = [
            'title' => 'Quick Links',
            'links' => [
                ['label' => 'Home', 'href' => '/', 'url' => '/'],
                ['label' => 'About Us', 'href' => '/about-us', 'url' => '/about-us'],
                ['label' => 'Services', 'href' => '/services', 'url' => '/services'],
                ['label' => 'Engineer Training', 'href' => '/engineer-training', 'url' => '/engineer-training'],
                ['label' => 'News', 'href' => '/news', 'url' => '/news'],
                ['label' => 'Contact', 'href' => '/contact', 'url' => '/contact'],
            ],
        ];

        $footerData = [
            'footer_logo' => $footerSection?->metadata['footer_logo'] ?? ($footerSection->background_image ?? '/logo.png'),
            'short_description' => $footerSection?->metadata['short_description'] ?? ($footerSection->description ?? 'Certified mobile motorhome and caravan servicing with full video walk-throughs and digital reports — launching across Scotland, coming soon UK-wide.'),
            'description' => $footerSection?->metadata['short_description'] ?? ($footerSection->description ?? 'Certified mobile motorhome and caravan servicing with full video walk-throughs and digital reports — launching across Scotland, coming soon UK-wide.'),
            'services' => $servicesList,
            'servicesLinks' => [
                'title' => 'Services',
                'links' => $servicesList,
            ],
            'quickLinks' => $quickLinks,
            'contact' => $contactInfo,
            'contactInfo' => $contactInfo,
            'socialLinks' => $socialLinks,
            'copyright_text' => $footerSection?->metadata['copyright_text'] ?? ($footerSection->subtitle ?? '© ' . date('Y') . ' MCS Network. All rights reserved.'),
            'copyright' => $footerSection?->metadata['copyright_text'] ?? ($footerSection->subtitle ?? '© ' . date('Y') . ' MCS Network. All rights reserved.'),
            'dynamic_pages' => $dynamicPages,
            'legalLinks' => $dynamicPages,
        ];

        return [
            'header' => $headerData,
            'footer' => $footerData,
        ];
    }

    /**
     * Resolve Homepage services showcase cards dynamically from the database Service catalog.
     *
     * @param mixed $fallbackItems
     * @return array<int, array<string, mixed>>
     */
    public function resolveHomepageServices(mixed $fallbackItems): array
    {
        try {
            $dbServices = Service::where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            if ($dbServices->isNotEmpty()) {
                return $dbServices->map(function (Service $svc) {
                    $slug = $svc->slug ?: Str::slug($svc->name);
                    return [
                        'id' => $slug,
                        'title' => $svc->name,
                        'description' => $svc->short_description ?: ($svc->subtitle ?: Str::limit((string) $svc->description, 120)),
                        'imageSrc' => $this->getServiceImageForSlug($slug, $svc->image ?: $svc->icon),
                        'href' => '/booking?service=' . $slug,
                        'ctaText' => $svc->button_text ?: 'Book this service',
                    ];
                })->values()->toArray();
            }
        } catch (\Throwable $e) {
            // Fail gracefully to seeded section fallback
        }

        return is_array($fallbackItems) ? $fallbackItems : [];
    }

    /**
     * Resolve Services page grid cards dynamically from the database Service catalog.
     *
     * @param mixed $fallbackItems
     * @return array<int, array<string, mixed>>
     */
    public function resolveServicesGridItems(mixed $fallbackItems = []): array
    {
        try {
            $dbServices = Service::where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            if ($dbServices->isNotEmpty()) {
                return $dbServices->map(function (Service $svc) {
                    $slug = $svc->slug ?: Str::slug($svc->name);

                    // Features list: prefer explicit features array, otherwise fallback defaults
                    $features = !empty($svc->features) && is_array($svc->features) ? $svc->features : [];
                    if (empty($features)) {
                        $features = ['Certified inspection', 'Comprehensive report', 'Fully insured guarantee'];
                    }

                    // Price formatting
                    $price = 'Price TBC';
                    $priceFrom = (float) $svc->price_from;
                    if (!$svc->price_is_tbc && !empty($svc->price_from) && $priceFrom > 0) {
                        $price = 'From £' . (fmod($priceFrom, 1) === 0.0 ? number_format($priceFrom, 0) : number_format($priceFrom, 2));
                    }

                    return [
                        'id' => $slug,
                        'title' => $svc->name,
                        'subtitle' => $svc->subtitle ?: 'Complete peace-of-mind inspection',
                        'iconSrc' => $this->getServiceIconForSlug($slug, $svc->icon),
                        'imageSrc' => $this->getServiceImageForSlug($slug, $svc->image),
                        'iconAlt' => $svc->name . ' Icon',
                        'price' => $price,
                        'isFeatured' => (bool) $svc->is_featured,
                        'features' => array_values($features),
                        'buttonText' => $svc->button_text ?: 'Book This Service',
                        'buttonHref' => '/booking?service=' . $slug,
                    ];
                })->values()->toArray();
            }
        } catch (\Throwable $e) {
            // Fail gracefully to seeded section fallback
        }

        return is_array($fallbackItems) ? $fallbackItems : [];
    }

    public function getServiceIconForSlug(string $slug, ?string $customIcon = null): string
    {
        if (!empty($customIcon) && (str_starts_with($customIcon, 'http') || str_starts_with($customIcon, '/assets/') || str_starts_with($customIcon, '/storage/'))) {
            return $customIcon;
        }

        return match (true) {
            str_contains($slug, 'gas') => '/assets/services/gas-safety.svg',
            str_contains($slug, 'electric') => '/assets/services/electrical.svg',
            str_contains($slug, 'damp') || str_contains($slug, 'water') => '/assets/services/water-damp.svg',
            str_contains($slug, 'repair') => '/assets/services/repairs.svg',
            default => '/assets/services/habitation.svg',
        };
    }

    public function getServiceImageForSlug(string $slug, ?string $customImage = null): string
    {
        if (!empty($customImage) && (str_starts_with($customImage, 'http') || str_starts_with($customImage, '/images/') || str_starts_with($customImage, '/storage/'))) {
            return $customImage;
        }

        return match (true) {
            str_contains($slug, 'gas') => '/images/service-gas.png',
            str_contains($slug, 'electric') => '/images/service-electrical.png',
            str_contains($slug, 'damp') || str_contains($slug, 'water') => '/images/service-damp.png',
            str_contains($slug, 'repair') => '/images/service-repairs.png',
            default => '/images/service-habitation.png',
        };
    }
}
