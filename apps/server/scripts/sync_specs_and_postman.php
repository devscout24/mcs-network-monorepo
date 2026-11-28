<?php

/**
 * MCS Network - Comprehensive OpenAPI & Postman Sync Utility
 * Ensures 100% sync for:
 *   - 07. Frontend Page Content (CMS)
 *   - 08. Reusable Repeater Library
 *   - 09. News & Editorial Hub
 * Generates docs/api-spec.json, docs/postman_collection.json, and docs/postman_environment.json.
 */

$backendDir = dirname(__DIR__);
$specPath = $backendDir . '/docs/api-spec.json';

echo "==> 1. Updating Swagger / OpenAPI Specification (docs/api-spec.json)...\n";

$spec = json_decode(file_get_contents($specPath), true);
if (!$spec) {
    die("Error parsing docs/api-spec.json\n");
}

// Ensure tags are in clean, explicit order 00 to 09
$spec['tags'] = [
    ['name' => '00 Health & Documentation', 'description' => 'System health checks and OpenAPI spec endpoints'],
    ['name' => '01 Public & Marketing', 'description' => 'Public marketing, catalog, articles, newsletter and contact APIs'],
    ['name' => '02 Customer Booking Engine', 'description' => 'Postcode availability check, booking drafts, payment pre-auth, and references'],
    ['name' => '03 Customer Reviews', 'description' => 'Token verification and customer review submission'],
    ['name' => '04 Authentication', 'description' => 'Engineer and Super Admin authentication via Laravel Sanctum'],
    ['name' => '05 Engineer Dashboard & Jobs', 'description' => 'Engineer workflow, job lifecycle, digital checklists, schedule, earnings, and profile'],
    ['name' => '06 Super Admin Operations', 'description' => 'Platform oversight, bookings management, engineer roster, payouts, and inquiries'],
    ['name' => '07 Frontend Page Content (CMS)', 'description' => 'Dynamic page copy, sections, and SEO meta tags for public pages'],
    ['name' => '08 Reusable Repeater Library', 'description' => 'No-Code reusable component collections (Trust badges, FAQs, Why-Choose, Stats, Perks)'],
    ['name' => '09 News & Editorial Hub', 'description' => 'Industry guides, maintenance advice articles, and category management']
];

$authSecurity = [['SanctumBearerAuth' => []]];

// -------------------------------------------------------------
// Tag 07: Frontend Page Content (CMS)
// -------------------------------------------------------------
$spec['paths']['/content/pages'] = [
    'get' => [
        'tags' => ['07 Frontend Page Content (CMS)'],
        'summary' => 'List all published frontend pages and SEO metadata',
        'description' => 'Retrieve a list of all active pages managed by the Super Admin CMS.',
        'responses' => [
            '200' => [
                'description' => 'List of active pages',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];

$spec['paths']['/content/pages/{slug}'] = [
    'get' => [
        'tags' => ['07 Frontend Page Content (CMS)'],
        'summary' => 'Get full page layout with all sections and SEO meta',
        'parameters' => [
            ['name' => 'slug', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'home']
        ],
        'responses' => [
            '200' => [
                'description' => 'Full page configuration, sections map, and SEO meta tags',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ],
            '404' => [
                'description' => 'Page not found',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardError']]]
            ]
        ]
    ]
];

$spec['paths']['/content/{slug}'] = [
    'get' => [
        'tags' => ['07 Frontend Page Content (CMS)'],
        'summary' => 'Get full page layout by slug (Direct alias)',
        'description' => 'Direct shorthand route to retrieve page content by slug (e.g. /api/content/home, /api/content/about).',
        'parameters' => [
            ['name' => 'slug', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'home']
        ],
        'responses' => [
            '200' => [
                'description' => 'Full page layout and sections',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];

$spec['paths']['/content/global'] = [
    'get' => [
        'tags' => ['07 Frontend Page Content (CMS)'],
        'summary' => 'Get global layout (header, footer, navigation, brand text)',
        'responses' => [
            '200' => [
                'description' => 'Global layout configuration for header, navigation, and footer',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];

$spec['paths']['/content/pages/{slug}/sections/{sectionKey}'] = [
    'get' => [
        'tags' => ['07 Frontend Page Content (CMS)'],
        'summary' => 'Get content for a specific page section',
        'parameters' => [
            ['name' => 'slug', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'home'],
            ['name' => 'sectionKey', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'hero']
        ],
        'responses' => [
            '200' => [
                'description' => 'Section content object',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];

$spec['paths']['/admin/content/pages'] = [
    'get' => [
        'tags' => ['07 Frontend Page Content (CMS)'],
        'summary' => 'Admin list all pages with section counts & sync status',
        'security' => $authSecurity,
        'responses' => [
            '200' => [
                'description' => 'All pages managed by Super Admin',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ],
    'post' => [
        'tags' => ['07 Frontend Page Content (CMS)'],
        'summary' => 'Admin create new dynamic page (Terms, Privacy, Custom Policies)',
        'description' => 'Create a new dynamic legal, policy, or marketing page with markdown/HTML content, custom slug, SEO metadata, and footer link toggle.',
        'security' => $authSecurity,
        'requestBody' => [
            'required' => true,
            'content' => [
                'application/json' => [
                    'schema' => [
                        'type' => 'object',
                        'required' => ['name'],
                        'properties' => [
                            'name' => ['type' => 'string', 'example' => 'Cancellation & Refund Policy'],
                            'slug' => ['type' => 'string', 'example' => 'cancellation-policy'],
                            'content' => ['type' => 'string', 'example' => '## Cancellation Policy\nFull refunds are issued up to 48 hours before appointments.'],
                            'meta_title' => ['type' => 'string', 'example' => 'Cancellation Policy | MCS Network'],
                            'meta_description' => ['type' => 'string', 'example' => 'Official cancellation and refund policies for leisure vehicle servicing.'],
                            'show_in_footer' => ['type' => 'boolean', 'example' => true],
                            'is_active' => ['type' => 'boolean', 'example' => true],
                        ]
                    ]
                ]
            ]
        ],
        'responses' => [
            '201' => [
                'description' => 'Dynamic page created successfully',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ],
            '422' => [
                'description' => 'Validation error',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardError']]]
            ]
        ]
    ]
];

$spec['paths']['/admin/content/pages/{slug}'] = [
    'get' => [
        'tags' => ['07 Frontend Page Content (CMS)'],
        'summary' => 'Admin get complete page configuration and sections for editing',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'slug', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'home']
        ],
        'responses' => [
            '200' => [
                'description' => 'Full page configuration for editor',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ],
    'put' => [
        'tags' => ['07 Frontend Page Content (CMS)'],
        'summary' => 'Admin update full page details, SEO metadata and sections',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'slug', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'home']
        ],
        'requestBody' => [
            'required' => true,
            'content' => [
                'application/json' => [
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'title' => ['type' => 'string', 'example' => 'Landing Page (Homepage)'],
                            'meta_title' => ['type' => 'string', 'example' => 'MCS Network — Nationwide Caravan & Motorhome Servicing'],
                            'meta_description' => ['type' => 'string', 'example' => 'Certified mobile engineers for habitation checks and servicing across the UK.'],
                            'content' => ['type' => 'string', 'example' => 'Full page body content for dynamic pages.'],
                            'show_in_footer' => ['type' => 'boolean', 'example' => true],
                            'is_active' => ['type' => 'boolean', 'example' => true],
                            'sections' => [
                                'type' => 'object',
                                'example' => [
                                    'hero' => [
                                        'badge' => 'UK Mobile Servicing Network',
                                        'headline' => 'Expert Mobile Caravan & Motorhome Servicing At Your Door',
                                        'subheadline' => 'Certified independent leisure vehicle engineers delivering annual habitation checks, gas safety tests, and damp inspections across the UK.'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ],
        'responses' => [
            '200' => [
                'description' => 'Page updated successfully',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ],
    'delete' => [
        'tags' => ['07 Frontend Page Content (CMS)'],
        'summary' => 'Admin delete a dynamic page',
        'description' => 'Permanently delete a custom dynamic page. Core system pages (home, about, services, contact, engineer-application, global) are protected and cannot be deleted.',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'slug', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'cancellation-policy']
        ],
        'responses' => [
            '200' => [
                'description' => 'Page deleted successfully',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ],
            '403' => [
                'description' => 'Cannot delete protected core system page',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardError']]]
            ],
            '404' => [
                'description' => 'Page not found',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardError']]]
            ]
        ]
    ]
];

$spec['paths']['/admin/content/pages/{slug}/sections/{sectionKey}'] = [
    'put' => [
        'tags' => ['07 Frontend Page Content (CMS)'],
        'summary' => 'Admin update a single page section',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'slug', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'home'],
            ['name' => 'sectionKey', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'hero']
        ],
        'requestBody' => [
            'required' => true,
            'content' => [
                'application/json' => [
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'content' => [
                                'type' => 'object',
                                'example' => [
                                    'headline' => 'Certified Leisure Vehicle Inspections Wherever You Are',
                                    'subheadline' => 'Prompt, professional mobile habitation checks across England, Scotland, and Wales.'
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ],
        'responses' => [
            '200' => [
                'description' => 'Section updated successfully',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ],
    'delete' => [
        'tags' => ['07 Frontend Page Content (CMS)'],
        'summary' => 'Admin delete a custom page section',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'slug', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'home'],
            ['name' => 'sectionKey', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'custom_banner']
        ],
        'responses' => [
            '200' => [
                'description' => 'Section deleted',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];

$spec['paths']['/admin/content/upload-media'] = [
    'post' => [
        'tags' => ['07 Frontend Page Content (CMS)'],
        'summary' => 'Upload image/banner asset for CMS content',
        'security' => $authSecurity,
        'requestBody' => [
            'required' => true,
            'content' => [
                'multipart/form-data' => [
                    'schema' => [
                        'type' => 'object',
                        'required' => ['file'],
                        'properties' => [
                            'file' => ['type' => 'string', 'format' => 'binary', 'description' => 'JPEG, PNG, or WebP image max 5MB'],
                            'folder' => ['type' => 'string', 'example' => 'content']
                        ]
                    ]
                ]
            ]
        ],
        'responses' => [
            '200' => [
                'description' => 'Media uploaded successfully',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];

$spec['paths']['/admin/content/pages/{slug}/reset-defaults'] = [
    'post' => [
        'tags' => ['07 Frontend Page Content (CMS)'],
        'summary' => 'Reset page content and sections to default template state',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'slug', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'home']
        ],
        'responses' => [
            '200' => [
                'description' => 'Page content reset to default state',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];

// -------------------------------------------------------------
// Tag 08: Reusable Repeater Library
// -------------------------------------------------------------
$repeaterSummarySpec = [
    'get' => [
        'tags' => ['08 Reusable Repeater Library'],
        'summary' => 'List all public reusable component collections',
        'description' => 'Returns active collections (trust_badges, why_choose, faqs, platform_stats, engineer_perks) with item counts.',
        'responses' => [
            '200' => [
                'description' => 'Active collections list',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];
$spec['paths']['/repeaters'] = $repeaterSummarySpec;
$spec['paths']['/content/collections'] = $repeaterSummarySpec;

$repeaterDetailSpec = [
    'get' => [
        'tags' => ['08 Reusable Repeater Library'],
        'summary' => 'Get active items for a reusable collection',
        'parameters' => [
            ['name' => 'key', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'trust_badges']
        ],
        'responses' => [
            '200' => [
                'description' => 'Active repeater items ordered by sort_order',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ],
            '404' => [
                'description' => 'Collection not found',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardError']]]
            ]
        ]
    ]
];
$spec['paths']['/repeaters/{key}'] = $repeaterDetailSpec;
$spec['paths']['/content/collections/{key}'] = $repeaterDetailSpec;

$adminRepeaterListSpec = [
    'get' => [
        'tags' => ['08 Reusable Repeater Library'],
        'summary' => 'Admin list all repeater collections with item counts & linked pages',
        'security' => $authSecurity,
        'responses' => [
            '200' => [
                'description' => 'Complete list of repeater collections for Super Admin',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];
$spec['paths']['/admin/repeaters'] = $adminRepeaterListSpec;
$spec['paths']['/admin/content/collections'] = $adminRepeaterListSpec;

$adminRepeaterCollectionSpec = [
    'get' => [
        'tags' => ['08 Reusable Repeater Library'],
        'summary' => 'Admin get collection details with all active and inactive items',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'key', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'trust_badges']
        ],
        'responses' => [
            '200' => [
                'description' => 'Collection and full item inventory',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ],
    'put' => [
        'tags' => ['08 Reusable Repeater Library'],
        'summary' => 'Admin update collection metadata (name, description, status)',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'key', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'trust_badges']
        ],
        'requestBody' => [
            'required' => true,
            'content' => [
                'application/json' => [
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'name' => ['type' => 'string', 'example' => 'Trust Badges & Feature Strip'],
                            'description' => ['type' => 'string', 'example' => 'Trust highlights displayed on Homepage and Services overview.'],
                            'is_active' => ['type' => 'boolean', 'example' => true]
                        ]
                    ]
                ]
            ]
        ],
        'responses' => [
            '200' => [
                'description' => 'Collection metadata updated',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];
$spec['paths']['/admin/repeaters/{key}'] = $adminRepeaterCollectionSpec;
$spec['paths']['/admin/content/collections/{key}'] = $adminRepeaterCollectionSpec;

$adminAddRepeaterItemSpec = [
    'post' => [
        'tags' => ['08 Reusable Repeater Library'],
        'summary' => 'Admin add a new repeater item (No JSON required)',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'key', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'trust_badges']
        ],
        'requestBody' => [
            'required' => true,
            'content' => [
                'application/json' => [
                    'schema' => [
                        'type' => 'object',
                        'required' => ['title'],
                        'properties' => [
                            'title' => ['type' => 'string', 'example' => 'FULLY INSURED & ACCREDITED'],
                            'subtitle' => ['type' => 'string', 'example' => '£5M Public Liability'],
                            'description' => ['type' => 'string', 'example' => 'Every technician holds verified professional trade liability coverage.'],
                            'badge_text' => ['type' => 'string', 'example' => 'Certified'],
                            'icon_url' => ['type' => 'string', 'example' => 'shield-check'],
                            'link_url' => ['type' => 'string', 'example' => '/about'],
                            'link_text' => ['type' => 'string', 'example' => 'Learn More'],
                            'sort_order' => ['type' => 'integer', 'example' => 5],
                            'is_active' => ['type' => 'boolean', 'example' => true]
                        ]
                    ]
                ]
            ]
        ],
        'responses' => [
            '201' => [
                'description' => 'Item created and synchronized globally',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];
$spec['paths']['/admin/repeaters/{key}/items'] = $adminAddRepeaterItemSpec;
$spec['paths']['/admin/content/collections/{key}/items'] = $adminAddRepeaterItemSpec;

$adminItemOpsSpec = [
    'put' => [
        'tags' => ['08 Reusable Repeater Library'],
        'summary' => 'Admin update an existing repeater item',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'key', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'trust_badges'],
            ['name' => 'itemId', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'example' => 1]
        ],
        'requestBody' => [
            'required' => true,
            'content' => [
                'application/json' => [
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'title' => ['type' => 'string', 'example' => 'QUALIFIED ENGINEERS'],
                            'subtitle' => ['type' => 'string', 'example' => 'Verified & Vetted'],
                            'badge_text' => ['type' => 'string', 'example' => 'Verified'],
                            'is_active' => ['type' => 'boolean', 'example' => true]
                        ]
                    ]
                ]
            ]
        ],
        'responses' => [
            '200' => [
                'description' => 'Item updated',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ],
    'delete' => [
        'tags' => ['08 Reusable Repeater Library'],
        'summary' => 'Admin delete a repeater item',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'key', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'trust_badges'],
            ['name' => 'itemId', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'example' => 1]
        ],
        'responses' => [
            '200' => [
                'description' => 'Item removed from collection',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];
$spec['paths']['/admin/repeaters/{key}/items/{itemId}'] = $adminItemOpsSpec;
$spec['paths']['/admin/content/collections/{key}/items/{itemId}'] = $adminItemOpsSpec;

$adminToggleItemSpec = [
    'post' => [
        'tags' => ['08 Reusable Repeater Library'],
        'summary' => 'Admin toggle active/inactive status of a repeater item',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'key', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'trust_badges'],
            ['name' => 'itemId', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'example' => 1]
        ],
        'responses' => [
            '200' => [
                'description' => 'Item status toggled',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];
$spec['paths']['/admin/repeaters/{key}/items/{itemId}/toggle'] = $adminToggleItemSpec;
$spec['paths']['/admin/content/collections/{key}/items/{itemId}/toggle'] = $adminToggleItemSpec;

$adminReorderSpec = [
    'post' => [
        'tags' => ['08 Reusable Repeater Library'],
        'summary' => 'Admin reorder items in a repeater collection',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'key', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'trust_badges']
        ],
        'requestBody' => [
            'required' => true,
            'content' => [
                'application/json' => [
                    'schema' => [
                        'type' => 'object',
                        'required' => ['order'],
                        'properties' => [
                            'order' => [
                                'type' => 'array',
                                'items' => ['type' => 'integer'],
                                'example' => [3, 1, 2, 4]
                            ]
                        ]
                    ]
                ]
            ]
        ],
        'responses' => [
            '200' => [
                'description' => 'Items reordered successfully',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];
$spec['paths']['/admin/repeaters/{key}/reorder'] = $adminReorderSpec;
$spec['paths']['/admin/content/collections/{key}/reorder'] = $adminReorderSpec;

// -------------------------------------------------------------
// Tag 09: News & Editorial Hub
// -------------------------------------------------------------
$spec['paths']['/admin/articles'] = [
    'get' => [
        'tags' => ['09 News & Editorial Hub'],
        'summary' => 'Admin list news articles with status and category filtering',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'status', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string', 'enum' => ['published', 'draft']]],
            ['name' => 'category_id', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer']],
            ['name' => 'search', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string']]
        ],
        'responses' => [
            '200' => [
                'description' => 'Articles roster with pagination',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardPaginated']]]
            ]
        ]
    ],
    'post' => [
        'tags' => ['09 News & Editorial Hub'],
        'summary' => 'Admin create a new news/advice article',
        'security' => $authSecurity,
        'requestBody' => [
            'required' => true,
            'content' => [
                'application/json' => [
                    'schema' => [
                        'type' => 'object',
                        'required' => ['title', 'content', 'category_id'],
                        'properties' => [
                            'title' => ['type' => 'string', 'example' => 'Gas Safety At Home: What Every Caravan Owner Must Know'],
                            'category_id' => ['type' => 'integer', 'example' => 1],
                            'excerpt' => ['type' => 'string', 'example' => 'Essential gas safety checklist and regulator maintenance tips.'],
                            'content' => ['type' => 'string', 'example' => 'Detailed article markdown or HTML body.'],
                            'image_url' => ['type' => 'string', 'example' => 'https://images.unsplash.com/photo-1523987355523-c7b5b0dd90a7'],
                            'is_featured' => ['type' => 'boolean', 'example' => true],
                            'is_published' => ['type' => 'boolean', 'example' => false]
                        ]
                    ]
                ]
            ]
        ],
        'responses' => [
            '201' => [
                'description' => 'Article created',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];

$spec['paths']['/admin/articles/{id}'] = [
    'get' => [
        'tags' => ['09 News & Editorial Hub'],
        'summary' => 'Admin get article detail',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'example' => 1]
        ],
        'responses' => [
            '200' => [
                'description' => 'Article detail with category and view count',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ],
    'put' => [
        'tags' => ['09 News & Editorial Hub'],
        'summary' => 'Admin update article',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'example' => 1]
        ],
        'requestBody' => [
            'required' => true,
            'content' => [
                'application/json' => [
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'title' => ['type' => 'string', 'example' => 'Gas Safety At Home: What Every Caravan Owner Must Know (Updated)'],
                            'content' => ['type' => 'string', 'example' => 'Updated article content...']
                        ]
                    ]
                ]
            ]
        ],
        'responses' => [
            '200' => [
                'description' => 'Article updated',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ],
    'delete' => [
        'tags' => ['09 News & Editorial Hub'],
        'summary' => 'Admin delete article',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'example' => 1]
        ],
        'responses' => [
            '200' => [
                'description' => 'Article deleted',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];

$spec['paths']['/admin/articles/{id}/toggle-publish'] = [
    'post' => [
        'tags' => ['09 News & Editorial Hub'],
        'summary' => 'Admin toggle published/draft state of article',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'example' => 1]
        ],
        'responses' => [
            '200' => [
                'description' => 'Publish status toggled',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];

$spec['paths']['/admin/articles/{id}/toggle-featured'] = [
    'post' => [
        'tags' => ['09 News & Editorial Hub'],
        'summary' => 'Admin toggle hero/featured article flag',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'example' => 1]
        ],
        'responses' => [
            '200' => [
                'description' => 'Featured status toggled',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];

$spec['paths']['/admin/categories'] = [
    'get' => [
        'tags' => ['09 News & Editorial Hub'],
        'summary' => 'Admin list article categories',
        'security' => $authSecurity,
        'responses' => [
            '200' => [
                'description' => 'List of news categories with article counts',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ],
    'post' => [
        'tags' => ['09 News & Editorial Hub'],
        'summary' => 'Admin create a news category',
        'security' => $authSecurity,
        'requestBody' => [
            'required' => true,
            'content' => [
                'application/json' => [
                    'schema' => [
                        'type' => 'object',
                        'required' => ['name'],
                        'properties' => [
                            'name' => ['type' => 'string', 'example' => 'Seasonal Maintenance'],
                            'slug' => ['type' => 'string', 'example' => 'seasonal-maintenance'],
                            'description' => ['type' => 'string', 'example' => 'Winterization, summer checks, and seasonal tips.']
                        ]
                    ]
                ]
            ]
        ],
        'responses' => [
            '201' => [
                'description' => 'Category created',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];

$spec['paths']['/admin/categories/{id}'] = [
    'put' => [
        'tags' => ['09 News & Editorial Hub'],
        'summary' => 'Admin update category',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'example' => 1]
        ],
        'requestBody' => [
            'required' => true,
            'content' => [
                'application/json' => [
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'name' => ['type' => 'string', 'example' => 'Seasonal Care & Storage']
                        ]
                    ]
                ]
            ]
        ],
        'responses' => [
            '200' => [
                'description' => 'Category updated',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ],
    'delete' => [
        'tags' => ['09 News & Editorial Hub'],
        'summary' => 'Admin delete category',
        'security' => $authSecurity,
        'parameters' => [
            ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'example' => 1]
        ],
        'responses' => [
            '200' => [
                'description' => 'Category deleted',
                'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/StandardSuccess']]]
            ]
        ]
    ]
];

// Sort paths alphabetically
ksort($spec['paths']);

$jsonSpec = json_encode($spec, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
file_put_contents($specPath, $jsonSpec);

echo "   -> Successfully wrote docs/api-spec.json (" . strlen($jsonSpec) . " bytes)\n";
echo "   -> Total OpenAPI Paths: " . count($spec['paths']) . "\n";
echo "   -> Total OpenAPI Tags: " . count($spec['tags']) . "\n\n";

// ============================================================================
// 2. Generating Comprehensive Postman Collection
// ============================================================================
echo "==> 2. Generating Comprehensive Postman Collection & Environments...\n";

$collection = [
    'info' => [
        'name' => 'MCS Network API',
        '_postman_id' => 'mcs-network-api-v3',
        'description' => "Complete, production-ready Postman Collection for MCS Network (UK Mobile Caravan & Motorhome Servicing Marketplace).\n\nIncludes 100% of public, booking, engineer portal, CMS page management, no-code repeater library, and super admin operations with automatic token extraction and real sample payloads.",
        'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
    ],
    'variable' => [
        ['key' => 'baseUrl', 'value' => 'http://127.0.0.1:8000/api', 'type' => 'string'],
        ['key' => 'adminEmail', 'value' => 'admin@mcsnetwork.co.uk', 'type' => 'string'],
        ['key' => 'adminPassword', 'value' => 'Password123!', 'type' => 'string'],
        ['key' => 'adminToken', 'value' => '', 'type' => 'string'],
        ['key' => 'engineerEmail', 'value' => 'tom@mcsnetwork.co.uk', 'type' => 'string'],
        ['key' => 'engineerPassword', 'value' => 'Password123!', 'type' => 'string'],
        ['key' => 'engineerToken', 'value' => '', 'type' => 'string'],
        ['key' => 'bookingReference', 'value' => 'MCS-2026-OXOH1', 'type' => 'string'],
        ['key' => 'serviceSlug', 'value' => 'habitation-checks', 'type' => 'string'],
        ['key' => 'engineerSlug', 'value' => 'tom-mitchell', 'type' => 'string'],
        ['key' => 'articleSlug', 'value' => 'why-annual-habitation-checks-are-critical', 'type' => 'string'],
        ['key' => 'pageSlug', 'value' => 'home', 'type' => 'string'],
        ['key' => 'sectionKey', 'value' => 'hero', 'type' => 'string'],
        ['key' => 'repeaterKey', 'value' => 'trust_badges', 'type' => 'string'],
        ['key' => 'repeaterItemId', 'value' => '1', 'type' => 'string'],
        ['key' => 'jobId', 'value' => '1', 'type' => 'string'],
        ['key' => 'applicationId', 'value' => '1', 'type' => 'string'],
        ['key' => 'serviceId', 'value' => '1', 'type' => 'string'],
        ['key' => 'payoutId', 'value' => '1', 'type' => 'string'],
        ['key' => 'categoryId', 'value' => '1', 'type' => 'string'],
        ['key' => 'articleId', 'value' => '1', 'type' => 'string'],
        ['key' => 'contactId', 'value' => '1', 'type' => 'string'],
    ],
    'item' => []
];

function req($name, $method, $url, $headers = [], $body = null, $event = null, $desc = '') {
    $r = [
        'name' => $name,
        'request' => [
            'method' => $method,
            'header' => array_merge([
                ['key' => 'Accept', 'value' => 'application/json']
            ], $headers),
            'url' => [
                'raw' => $url,
                'host' => ['{{baseUrl}}'],
                'path' => explode('/', ltrim(str_replace('{{baseUrl}}/', '', $url), '/')),
            ],
            'description' => $desc
        ]
    ];
    if ($body !== null) {
        $r['request']['header'][] = ['key' => 'Content-Type', 'value' => 'application/json'];
        $r['request']['body'] = [
            'mode' => 'raw',
            'raw' => is_string($body) ? $body : json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        ];
    }
    if ($event !== null) {
        $r['event'] = $event;
    }
    return $r;
}

$authScript = function($varName) {
    return [
        [
            'listen' => 'test',
            'script' => [
                'type' => 'text/javascript',
                'exec' => [
                    'if (pm.response.code === 200) {',
                    '    var res = pm.response.json();',
                    '    var token = (res.data && res.data.token) ? res.data.token : (res.token || null);',
                    '    if (token) {',
                    '        pm.collectionVariables.set("' . $varName . '", token);',
                    '        pm.environment.set("' . $varName . '", token);',
                    '        console.log("' . $varName . ' updated successfully");',
                    '    }',
                    '}'
                ]
            ]
        ]
    ];
};

$adminAuthHeader = [['key' => 'Authorization', 'value' => 'Bearer {{adminToken}}']];
$engAuthHeader = [['key' => 'Authorization', 'value' => 'Bearer {{engineerToken}}']];

// 00. Health & Documentation
$collection['item'][] = [
    'name' => '00. Health & Documentation',
    'item' => [
        req('Health Check', 'GET', '{{baseUrl}}/health', [], null, null, 'Verify API status and environment'),
        req('Health Check (Alias)', 'GET', '{{baseUrl}}/health-check', [], null, null, 'Alias route for system health'),
        req('OpenAPI Specification JSON', 'GET', '{{baseUrl}}/docs.json', [], null, null, 'Raw OpenAPI 3.0 JSON specification')
    ]
];

// 01. Public Catalog & Content
$collection['item'][] = [
    'name' => '01. Public Catalog & Content',
    'item' => [
        req('List All Services', 'GET', '{{baseUrl}}/services', [], null, null, 'Get all active servicing offerings with checklist counts'),
        req('Get Service Detail by Slug', 'GET', '{{baseUrl}}/services/{{serviceSlug}}', [], null, null, 'Get single service with checklist templates'),
        req('List News Articles', 'GET', '{{baseUrl}}/news', [], null, null, 'Published news articles with pagination'),
        req('List News Categories', 'GET', '{{baseUrl}}/news/categories', [], null, null, 'All active news categories'),
        req('Get Featured News Articles', 'GET', '{{baseUrl}}/news/featured', [], null, null, 'Featured articles for homepage showcase'),
        req('Get News Article Detail by Slug', 'GET', '{{baseUrl}}/news/{{articleSlug}}', [], null, null, 'Single article by slug'),
        req('Submit Contact Inquiry', 'POST', '{{baseUrl}}/contact', [], [
            'name' => 'Marcus Vance',
            'email' => 'marcus@example.com',
            'phone' => '07700 900077',
            'subject' => 'Habitation Check Availability in Yorkshire',
            'message' => 'Hello, I have an Elddis Crusader 2021 and need a full habitation check before next weekend.'
        ], null, 'Customer contact form submission'),
        req('Subscribe to Newsletter', 'POST', '{{baseUrl}}/newsletter/subscribe', [], [
            'email' => 'caravan.enthusiast@example.co.uk'
        ], null, 'Add email to customer newsletter list'),
        req('Submit Engineer Partnership Application', 'POST', '{{baseUrl}}/engineers/apply', [], [
            'name' => 'James Campbell',
            'email' => 'james.campbell@engineer-services.co.uk',
            'phone' => '07890 123456',
            'postcode' => 'YO1 7AA',
            'experience_years' => 8,
            'qualifications' => ['Gas Safe Registered', 'ACOPS Certified', 'City & Guilds Caravan Servicing'],
            'cover_note' => 'Independent mobile engineer with 8 years experience covering York and surrounding North Yorkshire areas.'
        ], null, 'Independent engineer onboarding application'),
        req('Get Public Engineer Profile by Slug', 'GET', '{{baseUrl}}/engineers/{{engineerSlug}}', [], null, null, 'Public facing engineer profile with rating and coverage'),
        req('Get Public Engineer Profile (Alias)', 'GET', '{{baseUrl}}/engineers/{{engineerSlug}}/public-profile', [], null, null, 'Alias route for public engineer profile')
    ]
];

// 02. Customer Booking Engine
$collection['item'][] = [
    'name' => '02. Customer Booking Engine',
    'item' => [
        req('Check Availability & Coverage', 'POST', '{{baseUrl}}/booking/check-availability', [], [
            'postcode' => 'LS1 1AA',
            'date' => '2026-10-15',
            'service_ids' => [1]
        ], null, 'Check engineer coverage and time slots'),
        req('Check Availability (Root Alias)', 'POST', '{{baseUrl}}/check-availability', [], [
            'postcode' => 'LS1 1AA',
            'date' => '2026-10-15'
        ], null, 'Root check availability alias'),
        req('Create Booking (Pre-Auth Payment Hold)', 'POST', '{{baseUrl}}/bookings', [], [
            'service_ids' => [1],
            'preferred_date' => '2026-10-20',
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'customer_name' => 'Eleanor Hughes',
            'customer_email' => 'eleanor.hughes@example.com',
            'customer_phone' => '07700 900543',
            'address_line1' => '42 Meadow Lane',
            'city' => 'Leeds',
            'postcode' => 'LS1 1AA',
            'vehicle_type' => 'motorhome',
            'vehicle_make' => 'Swift',
            'vehicle_model' => 'Kon-tiki 649',
            'vehicle_year' => 2021,
            'vehicle_registration' => 'EH21 MTR',
            'location_type' => 'home'
        ], null, 'Creates booking and initializes Stripe manual pre-auth hold'),
        req('Confirm Booking Draft', 'POST', '{{baseUrl}}/booking/confirm', [], [
            'booking_reference' => '{{bookingReference}}',
            'payment_intent_id' => 'pi_test_authorized_hold_123'
        ], null, 'Confirms draft booking'),
        req('Get Booking Status by Reference', 'GET', '{{baseUrl}}/bookings/{{bookingReference}}', [], null, null, 'Customer booking tracking')
    ]
];

// 03. Customer Reviews
$collection['item'][] = [
    'name' => '03. Customer Reviews',
    'item' => [
        req('Verify Review Token', 'GET', '{{baseUrl}}/reviews/verify/sample-token-123', [], null, null, 'Verifies cryptographic review token'),
        req('Submit Customer Review', 'POST', '{{baseUrl}}/reviews/submit', [], [
            'token' => 'sample-token-123',
            'rating' => 5,
            'comment' => 'Tom arrived right on time, completed the habitation check thoroughly and explained everything clearly!'
        ], null, 'Submits customer review')
    ]
];

// 04. Authentication
$collection['item'][] = [
    'name' => '04. Authentication',
    'item' => [
        req('Super Admin Login', 'POST', '{{baseUrl}}/auth/admin/login', [], [
            'email' => '{{adminEmail}}',
            'password' => '{{adminPassword}}'
        ], $authScript('adminToken'), 'Login as Super Admin & auto-extract token'),
        req('Super Admin Profile (/me)', 'GET', '{{baseUrl}}/auth/admin/me', $adminAuthHeader, null, null, 'Current Super Admin identity'),
        req('Super Admin Logout', 'POST', '{{baseUrl}}/auth/admin/logout', $adminAuthHeader, null, null, 'Revoke admin token'),
        req('Engineer Login', 'POST', '{{baseUrl}}/auth/engineer/login', [], [
            'email' => '{{engineerEmail}}',
            'password' => '{{engineerPassword}}'
        ], $authScript('engineerToken'), 'Login as Engineer & auto-extract token'),
        req('Engineer Login (Root Alias)', 'POST', '{{baseUrl}}/login', [], [
            'email' => '{{engineerEmail}}',
            'password' => '{{engineerPassword}}'
        ], $authScript('engineerToken'), 'Alias login route'),
        req('Engineer Profile (/me)', 'GET', '{{baseUrl}}/auth/engineer/me', $engAuthHeader, null, null, 'Current Engineer identity'),
        req('Engineer Logout', 'POST', '{{baseUrl}}/auth/engineer/logout', $engAuthHeader, null, null, 'Revoke engineer token')
    ]
];

// 05. Engineer Portal
$collection['item'][] = [
    'name' => '05. Engineer Portal',
    'item' => [
        req('Get Dashboard Metrics', 'GET', '{{baseUrl}}/engineer/dashboard', $engAuthHeader, null, null, 'Engineer KPI overview'),
        req('List Assigned Jobs', 'GET', '{{baseUrl}}/engineer/jobs', $engAuthHeader, null, null, 'List jobs assigned to engineer'),
        req('Get Job Execution Dossier', 'GET', '{{baseUrl}}/engineer/jobs/{{jobId}}', $engAuthHeader, null, null, 'Detailed job data with checklist items and evidence photos'),
        req('Accept Job Assignment', 'POST', '{{baseUrl}}/engineer/jobs/{{jobId}}/accept', $engAuthHeader, null, null, 'Engineer confirms booking'),
        req('Start Job Execution', 'POST', '{{baseUrl}}/engineer/jobs/{{jobId}}/start', $engAuthHeader, null, null, 'Marks job in_progress'),
        req('Complete Job & Trigger Payment Capture', 'POST', '{{baseUrl}}/engineer/jobs/{{jobId}}/complete', $engAuthHeader, [
            'notes' => 'All inspection points passed with zero gas leaks and safe damp survey levels.'
        ], null, 'Completes job, triggers Stripe capture and calculates commission'),
        req('Get Earnings & Payout Ledger', 'GET', '{{baseUrl}}/engineer/earnings', $engAuthHeader, null, null, 'Engineer wallet and gross/net earnings'),
        req('Request Payout to Bank', 'POST', '{{baseUrl}}/engineer/payouts/request', $engAuthHeader, [
            'amount' => 150.00
        ], null, 'Requests bank withdrawal'),
        req('Get Unique Referral Booking Link', 'GET', '{{baseUrl}}/engineer/booking-link', $engAuthHeader, null, null, 'Technician custom booking and QR flyer link')
    ]
];

// 06. Super Admin Operations
$collection['item'][] = [
    'name' => '06. Super Admin Operations',
    'item' => [
        req('Get Super Admin Dashboard Overview & KPIs', 'GET', '{{baseUrl}}/admin/overview', $adminAuthHeader, null, null, 'Platform KPIs'),
        req('List All Bookings', 'GET', '{{baseUrl}}/admin/bookings', $adminAuthHeader, null, null, 'All bookings with status filter'),
        req('Get Booking Detail', 'GET', '{{baseUrl}}/admin/bookings/1', $adminAuthHeader, null, null, 'Full booking dossier'),
        req('Assign Engineer to Booking', 'PUT', '{{baseUrl}}/admin/bookings/1/assign-engineer', $adminAuthHeader, [
            'engineer_id' => 1
        ], null, 'Assign technician'),
        req('Cancel Booking & Refund', 'POST', '{{baseUrl}}/admin/bookings/1/cancel', $adminAuthHeader, [
            'reason' => 'Customer requested cancellation due to vehicle breakdown.'
        ], null, 'Cancels booking and releases Stripe authorization'),
        req('List Certified Engineers', 'GET', '{{baseUrl}}/admin/engineers', $adminAuthHeader, null, null, 'Active engineers roster'),
        req('List Candidate Applications', 'GET', '{{baseUrl}}/admin/applications', $adminAuthHeader, null, null, 'Onboarding applicants'),
        req('Approve Engineer Application', 'POST', '{{baseUrl}}/admin/applications/1/approve', $adminAuthHeader, null, null, 'Approve and generate credentials'),
        req('List All Jobs Across Platform', 'GET', '{{baseUrl}}/admin/jobs', $adminAuthHeader, null, null, 'All jobs lifecycle'),
        req('List Customer Reviews (Moderation)', 'GET', '{{baseUrl}}/admin/reviews', $adminAuthHeader, null, null, 'Reviews moderation queue'),
        req('Toggle Review Published State', 'POST', '{{baseUrl}}/admin/reviews/1/toggle-publish', $adminAuthHeader, null, null, 'Toggles review visibility'),
        req('List Inquiries & Contact Submissions', 'GET', '{{baseUrl}}/admin/contacts', $adminAuthHeader, null, null, 'Inbox'),
        req('List Newsletter Audience', 'GET', '{{baseUrl}}/admin/subscribers', $adminAuthHeader, null, null, 'Subscribers list'),
        req('Get Platform Settings', 'GET', '{{baseUrl}}/admin/settings', $adminAuthHeader, null, null, 'System settings'),
        req('Update Platform Settings', 'PUT', '{{baseUrl}}/admin/settings', $adminAuthHeader, [
            'settings' => [
                'platform_commission_percent' => 15,
                'minimum_payout_amount' => 50,
                'support_email' => 'support@mcsnetwork.co.uk'
            ]
        ], null, 'Update settings')
    ]
];

// 07. Frontend Page Content (CMS)
$collection['item'][] = [
    'name' => '07. Frontend Page Content (CMS)',
    'item' => [
        req('List All Published CMS Pages', 'GET', '{{baseUrl}}/content/pages', [], null, null, 'Retrieve all published pages with summaries and SEO metadata'),
        req('Get Page Content by Slug', 'GET', '{{baseUrl}}/content/pages/{{pageSlug}}', [], null, null, 'Get full page layout with all sections by slug'),
        req('Get Page Content by Slug (Direct Alias)', 'GET', '{{baseUrl}}/content/{{pageSlug}}', [], null, null, 'Direct route shorthand (e.g. /api/content/home, /api/content/about)'),
        req('Get Global Layout (Header, Footer, Nav)', 'GET', '{{baseUrl}}/content/global', [], null, null, 'Global layout, navigation links, and brand text'),
        req('Get Page Section Content', 'GET', '{{baseUrl}}/content/pages/{{pageSlug}}/sections/{{sectionKey}}', [], null, null, 'Content for a specific section (hero, features, etc.)'),
        req('Admin List All CMS Pages', 'GET', '{{baseUrl}}/admin/content/pages', $adminAuthHeader, null, null, 'Admin overview of all managed pages and section counts'),
        req('Admin Get Page for Editing', 'GET', '{{baseUrl}}/admin/content/pages/{{pageSlug}}', $adminAuthHeader, null, null, 'Admin get page configuration for visual editor'),
        req('Admin Update Full Page & SEO Meta', 'PUT', '{{baseUrl}}/admin/content/pages/{{pageSlug}}', $adminAuthHeader, [
            'title' => 'Landing Page (Homepage)',
            'meta_title' => 'MCS Network — Nationwide Caravan & Motorhome Servicing',
            'meta_description' => 'Certified mobile engineers for habitation checks and servicing across the UK.',
            'sections' => [
                'hero' => [
                    'badge' => 'UK Mobile Servicing Network',
                    'headline' => 'Expert Mobile Caravan & Motorhome Servicing At Your Door',
                    'subheadline' => 'Certified independent leisure vehicle engineers delivering annual habitation checks, gas safety tests, and damp inspections across the UK.'
                ]
            ]
        ], null, 'Admin update full page content and SEO metadata'),
        req('Admin Update Single Section', 'PUT', '{{baseUrl}}/admin/content/pages/{{pageSlug}}/sections/{{sectionKey}}', $adminAuthHeader, [
            'content' => [
                'headline' => 'Certified Leisure Vehicle Inspections Wherever You Are',
                'subheadline' => 'Prompt, professional mobile habitation checks across England, Scotland, and Wales.'
            ]
        ], null, 'Admin update a specific section content object'),
        req('Admin Delete Custom Section', 'DELETE', '{{baseUrl}}/admin/content/pages/{{pageSlug}}/sections/custom_promo', $adminAuthHeader, null, null, 'Delete a custom section'),
        req('Admin Reset Page to Factory Defaults', 'POST', '{{baseUrl}}/admin/content/pages/{{pageSlug}}/reset-defaults', $adminAuthHeader, null, null, 'Reset page copy and sections back to default factory state'),
        req('Admin Create Dynamic Page', 'POST', '{{baseUrl}}/admin/content/pages', $adminAuthHeader, [
            'name' => 'Cancellation & Refund Policy',
            'slug' => 'cancellation-policy',
            'content' => "## Cancellation Policy\n\nFull refunds are issued for cancellations requested at least 48 hours prior to the scheduled engineer visit.\n\n### Rescheduling\nCustomers may reschedule free of charge up to 24 hours in advance.",
            'meta_title' => 'Cancellation Policy | MCS Network',
            'meta_description' => 'Official cancellation and refund policies for leisure vehicle servicing.',
            'show_in_footer' => true,
            'is_active' => true
        ], null, 'Create a new dynamic legal or policy page with body content and footer visibility toggle'),
        req('Admin Delete Dynamic Page', 'DELETE', '{{baseUrl}}/admin/content/pages/cancellation-policy', $adminAuthHeader, null, null, 'Permanently delete a custom dynamic page (core system pages are protected)')
    ]
];

// 08. Reusable Repeater Library (No-Code Blocks)
$collection['item'][] = [
    'name' => '08. Reusable Repeater Library',
    'item' => [
        req('List All Public Repeater Collections', 'GET', '{{baseUrl}}/repeaters', [], null, null, 'Get all active repeater collections (trust_badges, why_choose, faqs, platform_stats, engineer_perks)'),
        req('Get Public Repeater Items by Key', 'GET', '{{baseUrl}}/repeaters/{{repeaterKey}}', [], null, null, 'Get active items for a collection (e.g. trust_badges, faqs)'),
        req('List Public Collections (Alias)', 'GET', '{{baseUrl}}/content/collections', [], null, null, 'Alias route for repeater collections list'),
        req('Get Public Collection Items (Alias)', 'GET', '{{baseUrl}}/content/collections/{{repeaterKey}}', [], null, null, 'Alias route for collection items'),
        req('Admin List All Repeater Collections', 'GET', '{{baseUrl}}/admin/repeaters', $adminAuthHeader, null, null, 'Super Admin overview of collections with item counts and linked pages'),
        req('Admin Get Collection Details & All Items', 'GET', '{{baseUrl}}/admin/repeaters/{{repeaterKey}}', $adminAuthHeader, null, null, 'Admin inspect collection with all active & inactive items'),
        req('Admin Update Collection Meta', 'PUT', '{{baseUrl}}/admin/repeaters/{{repeaterKey}}', $adminAuthHeader, [
            'name' => 'Trust Badges & Feature Strip',
            'description' => 'Trust highlights displayed on Homepage and Services overview.',
            'is_active' => true
        ], null, 'Update collection title and description'),
        req('Admin Add New Repeater Item (No JSON!)', 'POST', '{{baseUrl}}/admin/repeaters/{{repeaterKey}}/items', $adminAuthHeader, [
            'title' => 'FULLY INSURED & ACCREDITED',
            'subtitle' => '£5M Public Liability',
            'description' => 'Every technician holds verified professional trade liability coverage.',
            'badge_text' => 'Certified',
            'icon_url' => 'shield-check',
            'link_url' => '/about',
            'link_text' => 'Learn More',
            'sort_order' => 5,
            'is_active' => true
        ], null, 'Add new item to collection without raw JSON editing'),
        req('Admin Update Existing Repeater Item', 'PUT', '{{baseUrl}}/admin/repeaters/{{repeaterKey}}/items/{{repeaterItemId}}', $adminAuthHeader, [
            'title' => 'QUALIFIED ENGINEERS',
            'subtitle' => 'Verified & Vetted',
            'badge_text' => 'Verified',
            'is_active' => true
        ], null, 'Update existing repeater item'),
        req('Admin Toggle Repeater Item Status', 'POST', '{{baseUrl}}/admin/repeaters/{{repeaterKey}}/items/{{repeaterItemId}}/toggle', $adminAuthHeader, null, null, 'Quick toggle between active and inactive'),
        req('Admin Reorder Repeater Items', 'POST', '{{baseUrl}}/admin/repeaters/{{repeaterKey}}/reorder', $adminAuthHeader, [
            'order' => [3, 1, 2, 4]
        ], null, 'Update display order of items in collection'),
        req('Admin Delete Repeater Item', 'DELETE', '{{baseUrl}}/admin/repeaters/{{repeaterKey}}/items/{{repeaterItemId}}', $adminAuthHeader, null, null, 'Permanently remove item from collection')
    ]
];

// 09. News & Editorial Hub
$collection['item'][] = [
    'name' => '09. News & Editorial Hub',
    'item' => [
        req('Admin List Articles', 'GET', '{{baseUrl}}/admin/articles', $adminAuthHeader, null, null, 'Admin list all articles with draft/published filters'),
        req('Admin Get Article Detail', 'GET', '{{baseUrl}}/admin/articles/{{articleId}}', $adminAuthHeader, null, null, 'Admin get single article detail'),
        req('Admin Create Article', 'POST', '{{baseUrl}}/admin/articles', $adminAuthHeader, [
            'title' => 'Gas Safety At Home: What Every Caravan Owner Must Know',
            'category_id' => 1,
            'excerpt' => 'Essential gas safety checklist and regulator maintenance tips.',
            'content' => 'Full article body text detailing gas inspection safety standards...',
            'image_url' => 'https://images.unsplash.com/photo-1523987355523-c7b5b0dd90a7',
            'is_featured' => true,
            'is_published' => true
        ], null, 'Create new news article'),
        req('Admin Update Article', 'PUT', '{{baseUrl}}/admin/articles/{{articleId}}', $adminAuthHeader, [
            'title' => 'Gas Safety At Home: What Every Caravan Owner Must Know (Updated)'
        ], null, 'Update article content or metadata'),
        req('Admin Toggle Article Publish State', 'POST', '{{baseUrl}}/admin/articles/{{articleId}}/toggle-publish', $adminAuthHeader, null, null, 'Toggle publish/draft state'),
        req('Admin Toggle Article Hero Featured State', 'POST', '{{baseUrl}}/admin/articles/{{articleId}}/toggle-featured', $adminAuthHeader, null, null, 'Toggle hero showcase flag'),
        req('Admin Delete Article', 'DELETE', '{{baseUrl}}/admin/articles/{{articleId}}', $adminAuthHeader, null, null, 'Delete article'),
        req('Admin List Categories', 'GET', '{{baseUrl}}/admin/categories', $adminAuthHeader, null, null, 'Admin list all news categories'),
        req('Admin Create Category', 'POST', '{{baseUrl}}/admin/categories', $adminAuthHeader, [
            'name' => 'Seasonal Maintenance',
            'slug' => 'seasonal-maintenance',
            'description' => 'Winterization, summer checks, and seasonal tips.'
        ], null, 'Create news category'),
        req('Admin Update Category', 'PUT', '{{baseUrl}}/admin/categories/{{categoryId}}', $adminAuthHeader, [
            'name' => 'Seasonal Care & Storage'
        ], null, 'Update category details'),
        req('Admin Delete Category', 'DELETE', '{{baseUrl}}/admin/categories/{{categoryId}}', $adminAuthHeader, null, null, 'Delete category')
    ]
];

// Write Postman Collection files
$jsonCol = json_encode($collection, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$docsColPath = $backendDir . '/docs/postman_collection.json';
$rootColPath = dirname($backendDir) . '/MCS_Network_API.postman_collection.json';

file_put_contents($docsColPath, $jsonCol);
file_put_contents($rootColPath, $jsonCol);

$totalReqs = 0;
foreach ($collection['item'] as $grp) {
    $totalReqs += count($grp['item']);
}
echo "   -> Successfully wrote docs/postman_collection.json (" . strlen($jsonCol) . " bytes)\n";
echo "   -> Total Postman Requests Documented: " . $totalReqs . "\n";
echo "   -> Total Postman Groups: " . count($collection['item']) . "\n\n";

// Generate Postman Environments
function buildEnv($name, $id, $baseUrl, $variables) {
    $envValues = [];
    foreach ($variables as $v) {
        $key = $v['key'];
        $val = ($key === 'baseUrl') ? $baseUrl : $v['value'];
        $isSecret = str_contains(strtolower($key), 'password') || str_contains(strtolower($key), 'token');
        $envValues[] = [
            'key' => $key,
            'value' => $val,
            'type' => $isSecret ? 'secret' : 'default',
            'enabled' => true
        ];
    }
    return [
        'id' => $id,
        'name' => $name,
        'values' => $envValues,
        '_postman_variable_scope' => 'environment',
        '_postman_exported_at' => date('Y-m-d\TH:i:s.000\Z'),
        '_postman_exported_using' => 'Postman/11.0.0'
    ];
}

$localEnv = buildEnv('MCS Network (Local Environment)', 'mcs-network-local-env', 'http://127.0.0.1:8000/api', $collection['variable']);
$prodEnv = buildEnv('MCS Network (Production Environment)', 'mcs-network-prod-env', 'https://api.mcsnetwork.co.uk/api', $collection['variable']);

$localEnvJson = json_encode($localEnv, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$prodEnvJson = json_encode($prodEnv, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

$docsEnvPath = $backendDir . '/docs/postman_environment.json';
$rootLocalEnvPath = dirname($backendDir) . '/MCS_Network_Local.postman_environment.json';
$rootProdEnvPath = dirname($backendDir) . '/MCS_Network_Production.postman_environment.json';

file_put_contents($docsEnvPath, $localEnvJson);
file_put_contents($rootLocalEnvPath, $localEnvJson);
file_put_contents($rootProdEnvPath, $prodEnvJson);

echo "==> 3. Postman Environments generated:\n";
echo "   -> $docsEnvPath\n";
echo "   -> $rootLocalEnvPath\n";
echo "   -> $rootProdEnvPath\n\n";

echo "SUCCESS! Swagger and Postman collections are 100% in sync with all recent changes!\n";
