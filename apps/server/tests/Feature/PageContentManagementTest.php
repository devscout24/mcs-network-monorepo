<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\PageSection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PageContentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function assetUrl(string $path): string
    {
        $baseUrl = rtrim(config('app.url', 'http://localhost:8000'), '/');
        return $baseUrl . '/' . ltrim($path, '/');
    }

    /*
    |--------------------------------------------------------------------------
    | Public API Tests
    |--------------------------------------------------------------------------
    */

    public function test_can_list_active_pages_via_public_api(): void
    {
        $response = $this->getJson('/api/content/pages');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'slug',
                        'name',
                        'meta_title',
                        'meta_description',
                    ],
                ],
            ]);
    }

    public function test_can_get_home_page_with_mapped_sections(): void
    {
        $response = $this->getJson('/api/content/pages/home');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'page' => [
                        'slug' => 'home',
                    ],
                ],
            ])
            ->assertJsonStructure([
                'success',
                'data' => [
                    'page' => [
                        'id',
                        'slug',
                        'name',
                        'meta_title',
                        'meta_description',
                    ],
                    'sections' => [
                        'hero',
                        'features_strip',
                        'why_choose',
                    ],
                ],
            ]);

        $this->assertEquals(
            'MOBILE MOTORHOME & CARAVAN SERVICING',
            $response->json('data.sections.hero.title')
        );

        // Verify services list is present in home screen sections
        $services = $response->json('data.sections.services.items');
        $this->assertNotEmpty($services);
        $this->assertCount(6, $services);
        $this->assertEquals('Motorhome Habitation Check', $services[0]['title']);

        // Verify why_choose and training_cta match frontend constants
        $this->assertEquals('EXPERTS YOU CAN TRUST', $response->json('data.sections.why_choose.title'));
        $this->assertEquals('WHY CHOOSE MCS NETWORK?', $response->json('data.sections.why_choose.tag'));
        $this->assertEquals('ABOUT US', $response->json('data.sections.why_choose.button_text'));
        $this->assertIsArray($response->json('data.sections.why_choose.benefits'));
        $this->assertCount(5, $response->json('data.sections.why_choose.benefits'));
        $this->assertEquals('Network of fully trained and insured engineers', $response->json('data.sections.why_choose.benefits.0'));
        $this->assertEquals('TRAIN TO BECOME A MCS NETWORK ENGINEER', $response->json('data.sections.training_cta.title'));
    }

    public function test_services_page_returns_live_services_catalog_with_checklists(): void
    {
        $response = $this->getJson('/api/content/pages/services');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'page' => [
                        'slug' => 'services',
                    ],
                ],
            ]);

        $services = $response->json('data.sections.services_grid.services');
        $this->assertNotEmpty($services);
        $this->assertIsArray($services);

        // Check first service structure
        $first = $services[0];
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('title', $first);
        $this->assertArrayHasKey('price', $first);
        $this->assertArrayHasKey('iconSrc', $first);
        $this->assertArrayHasKey('features', $first);
        $this->assertArrayHasKey('buttonHref', $first);
    }

    public function test_can_get_specific_section_directly(): void
    {
        $response = $this->getJson('/api/content/pages/home/sections/hero');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'section_key' => 'hero',
                    'title' => 'MOBILE MOTORHOME & CARAVAN SERVICING',
                ],
            ]);
    }

    public function test_can_get_global_content_with_simplified_header_and_dynamic_footer(): void
    {
        $response = $this->getJson('/api/content/global');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'header' => [
                        'logo_url' => $this->assetUrl('logo.png'),
                    ],
                    'footer' => [
                        'footer_logo' => $this->assetUrl('logo.png'),
                        'short_description' => 'Certified mobile motorhome and caravan servicing with full video walk-throughs and digital reports — launching across Scotland, coming soon UK-wide.',
                        'copyright_text' => '© 2026 MCS Network. All rights reserved.',
                    ],
                ],
            ])
            ->assertJsonStructure([
                'success',
                'data' => [
                    'header' => [
                        'logo_url',
                        'alt_text',
                    ],
                    'footer' => [
                        'footer_logo',
                        'short_description',
                        'services' => [
                            '*' => ['label', 'url'],
                        ],
                        'copyright_text',
                        'dynamic_pages' => [
                            '*' => ['id', 'title', 'slug', 'url'],
                        ],
                    ],
                ],
            ]);

        $dynamicPages = $response->json('data.footer.dynamic_pages');
        $this->assertNotEmpty($dynamicPages);
        $slugs = collect($dynamicPages)->pluck('slug')->all();
        $this->assertContains('terms-and-services', $slugs);
        $this->assertContains('privacy-policy', $slugs);
    }

    public function test_returns_404_for_unknown_page(): void
    {
        $response = $this->getJson('/api/content/pages/unknown-page-slug');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_public_api_matches_frontend_typescript_interface_contracts(): void
    {
        // 1. Home page contract checks (HeroContent, FeatureStripItem, WhyChooseContent)
        $homeRes = $this->getJson('/api/content/pages/home')->assertStatus(200);
        $hero = $homeRes->json('data.sections.hero');
        $this->assertArrayHasKey('primaryCta', $hero);
        $this->assertEquals('Book a Service', $hero['primaryCta']['label']);
        $this->assertEquals('/booking', $hero['primaryCta']['href']);
        $this->assertArrayHasKey('secondaryCta', $hero);
        $this->assertEquals('View Services', $hero['secondaryCta']['label']);
        $this->assertEquals('/services', $hero['secondaryCta']['href']);
        $this->assertEquals('MOTORHOME & CARAVAN SERVICING', $hero['highlightText']);
        $this->assertEquals('Book a Service', $hero['buttonText']);
        $this->assertEquals('/booking', $hero['buttonHref']);
        $this->assertEquals($this->assetUrl('images/home-hero-bg.png'), $hero['backgroundImage']);
        $this->assertEquals($this->assetUrl('images/hero-motorhome-mobile.png'), $hero['mobileBackgroundImage']);

        $features = $homeRes->json('data.sections.features_strip.features');
        $this->assertNotEmpty($features);
        $this->assertEquals('QUALIFIED ENGINEERS', $features[0]['title']);

        // 2. About page contract checks (StoryContent, StatItem, BrandValueItem)
        $aboutRes = $this->getJson('/api/content/pages/about')->assertStatus(200);
        $story = $aboutRes->json('data.sections.story');
        $this->assertArrayHasKey('paragraphs', $story);
        $this->assertIsArray($story['paragraphs']);
        $this->assertNotEmpty($story['paragraphs']);
        $this->assertArrayHasKey('imageSrc', $story);
        $this->assertArrayHasKey('imageAlt', $story);
        $this->assertNotEmpty($aboutRes->json('data.sections.stats.stats'));
        $this->assertNotEmpty($aboutRes->json('data.sections.values.values'));

        // 3. Services page contract checks (ModernServiceCardData)
        $servicesRes = $this->getJson('/api/content/pages/services')->assertStatus(200);
        $servicesList = $servicesRes->json('data.sections.services_grid.services');
        $this->assertNotEmpty($servicesList);
        $this->assertArrayHasKey('features', $servicesList[0]);
        $this->assertArrayHasKey('price', $servicesList[0]);
        $this->assertArrayHasKey('buttonText', $servicesList[0]);

        // 4. Contact page contract checks (ContactPanelItem, form_config removed)
        $contactRes = $this->getJson('/api/content/pages/contact')->assertStatus(200);
        $this->assertNull($contactRes->json('data.sections.form_config'));
        $panelItems = $contactRes->json('data.sections.contact_details.panelItems');
        $this->assertNotEmpty($panelItems);
        $this->assertEquals('phone', $panelItems[0]['iconName']);

        // 5. Engineer Application contract checks (EngineerPanelConfig checklist as string[])
        $engAppRes = $this->getJson('/api/content/pages/engineer-application')->assertStatus(200);
        $checklist = $engAppRes->json('data.sections.checklist.checklist');
        $this->assertIsArray($checklist);
        $this->assertNotEmpty($checklist);
        $this->assertIsString($checklist[0]);
        $appForm = $engAppRes->json('data.sections.application_form');
        $this->assertEquals('ENGINEER APPLICATION', $appForm['tag']);
        $this->assertEquals('Submit Application', $appForm['submitButtonText']);

        // 6. Engineer Training contract checks (TrainingHeroContent, TrainingBenefitItem, TrainingStepItem)
        $trainingRes = $this->getJson('/api/content/pages/engineer-training')->assertStatus(200);
        $trainingHero = $trainingRes->json('data.sections.hero');
        $this->assertEquals('Apply Now', $trainingHero['buttonText']);
        $this->assertEquals('/engineer-application', $trainingHero['buttonHref']);
        $this->assertEquals($this->assetUrl('images/engineer-training-hero.png'), $trainingHero['imageSrc']);
        $this->assertNotEmpty($trainingRes->json('data.sections.benefits.benefits'));
        $steps = $trainingRes->json('data.sections.steps.steps');
        $this->assertNotEmpty($steps);
        $this->assertEquals(1, $steps[0]['stepNumber']);

        // 7. Dynamic / Legal page contract checks (LegalDocument)
        $legalRes = $this->getJson('/api/content/pages/terms-and-services')->assertStatus(200);
        $page = $legalRes->json('data.page');
        $this->assertArrayHasKey('bodyHtml', $page);
        $this->assertArrayHasKey('tag', $page);
        $this->assertArrayHasKey('lastUpdated', $page);

        // 8. Global Layout Footer contract checks (FooterProps, FooterLink, FooterContactInfo)
        $globalRes = $this->getJson('/api/content/global')->assertStatus(200);
        $footer = $globalRes->json('data.footer');
        $this->assertArrayHasKey('contactInfo', $footer);
        $this->assertEquals('0330 127 6009', $footer['contactInfo']['phone']);
        $this->assertArrayHasKey('address', $footer['contactInfo']);
        $this->assertArrayHasKey('quickLinks', $footer);
        $this->assertArrayHasKey('servicesLinks', $footer);
        $this->assertArrayHasKey('legalLinks', $footer);
        $this->assertEquals('/services#motorhome-habitation-check', $footer['services'][0]['href']);
    }


    /*
    |--------------------------------------------------------------------------
    | Admin API Tests
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_user_cannot_access_admin_content_api(): void
    {
        $response = $this->getJson('/api/admin/content/pages');
        $response->assertStatus(401);
    }

    public function test_non_admin_user_cannot_access_admin_content_api(): void
    {
        $engineerUser = User::where('role', 'engineer')->firstOrFail();

        $response = $this->actingAs($engineerUser, 'sanctum')
            ->getJson('/api/admin/content/pages');

        $response->assertStatus(403);
    }

    public function test_admin_can_list_all_pages_including_inactive(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/content/pages');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertNotEmpty($response->json('data'));
    }

    public function test_admin_can_update_a_section_content(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $updateData = [
            'title' => 'UPDATED NATIONWIDE MOTORHOME & CARAVAN SERVICES',
            'highlight_text' => 'MOTORHOME & CARAVAN SERVICES',
            'subtitle' => 'Guaranteed same-day service bookings across the UK',
            'button_text' => 'Book Engineer Now',
            'button_url' => '/book-now',
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/content/pages/home/sections/hero', $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => "Section 'hero' on page 'home' updated successfully.",
                'data' => [
                    'title' => 'UPDATED NATIONWIDE MOTORHOME & CARAVAN SERVICES',
                    'highlight_text' => 'MOTORHOME & CARAVAN SERVICES',
                ],
            ]);

        // Verify update is immediately reflected in public API
        $publicResponse = $this->getJson('/api/content/pages/home');
        $this->assertEquals(
            'UPDATED NATIONWIDE MOTORHOME & CARAVAN SERVICES',
            $publicResponse->json('data.sections.hero.title')
        );
    }

    public function test_admin_can_upload_media_for_content(): void
    {
        Storage::fake('public');

        $admin = User::where('role', 'super_admin')->firstOrFail();
        $file = UploadedFile::fake()->image('hero-banner.jpg', 1920, 1080);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/content/upload-media', [
                'file' => $file,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Image uploaded successfully.',
            ])
            ->assertJsonStructure([
                'success',
                'data' => [
                    'url',
                    'path',
                    'name',
                    'size',
                ],
            ]);

        $storedPath = $response->json('data.path');
        Storage::disk('public')->assertExists($storedPath);
    }

    /*
    |--------------------------------------------------------------------------
    | Admin Web Blade Dashboard Tests
    |--------------------------------------------------------------------------
    */

    public function test_admin_web_dashboard_renders_page_content_index(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $response = $this->actingAs($admin)
            ->get('/admin/content');

        $response->assertStatus(200);
        $response->assertSee('Page Content CMS');
        $response->assertSee('Landing Page');
        $response->assertSee('About Us');
        $response->assertSee('Global Layout');
    }

    public function test_admin_web_dashboard_renders_page_editor(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $response = $this->actingAs($admin)
            ->get('/admin/content/home');

        $response->assertStatus(200);
        $response->assertSee('Landing Page');
        $response->assertSee('Hero');
        $response->assertSee('Features Strip');
        $response->assertSee('Why Choose');
    }

    public function test_admin_can_update_page_sections_via_web_form(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $page = Page::where('slug', 'home')->firstOrFail();
        $hero = $page->sections()->where('section_key', 'hero')->firstOrFail();

        $postData = [
            'name' => 'Landing Page (Homepage)',
            'meta_title' => 'MCS Network | Premium Motorhome & Caravan Servicing',
            'meta_description' => 'Fast, verified engineers ready across the UK.',
            'is_active' => '1',
            'sections' => [
                'hero' => [
                    'title' => 'PREMIUM MOTORHOME & CARAVAN SERVICING',
                    'highlight_text' => 'MOTORHOME & CARAVAN',
                    'subtitle' => 'Professional, Reliable, Nationwide.',
                    'description' => 'Tested and certified habitation checks in 24 hours.',
                    'button_text' => 'Find Certified Engineer',
                    'button_url' => '/engineers',
                    'is_active' => '1',
                ],
            ],
        ];

        $response = $this->actingAs($admin)
            ->put('/admin/content/home', $postData);

        $response->assertRedirect('/admin/content/home');
        $response->assertSessionHas('success');

        $hero->refresh();
        $this->assertEquals('PREMIUM MOTORHOME & CARAVAN SERVICING', $hero->title);
        $this->assertEquals('MOTORHOME & CARAVAN', $hero->highlight_text);
    }

    public function test_admin_web_dashboard_renders_all_page_editors(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $slugs = ['home', 'about', 'services', 'contact', 'engineer-application', 'engineer-training', 'global', 'terms-and-services'];
        foreach ($slugs as $slug) {
            $response = $this->actingAs($admin)->get('/admin/content/' . $slug);
            $response->assertStatus(200);
        }
    }

    public function test_admin_can_update_structured_items_and_metadata_via_web_form(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        // 1. Update stats and story on About page
        $aboutPost = [
            'name' => 'About Us Page',
            'is_active' => '1',
            'sections' => [
                'stats' => [
                    'title' => 'Our Stats',
                    'items' => [
                        ['id' => 'jobs', 'value' => '750+', 'label' => 'Jobs Completed Today'],
                        ['id' => 'rating', 'value' => '5.0★', 'label' => 'Flawless Rating'],
                    ],
                ],
                'story' => [
                    'title' => 'Our Story',
                    'description' => "First paragraph of story.\n\nSecond paragraph of story.",
                    'image_alt' => 'Updated team photography alt text',
                ],
            ],
        ];

        $res = $this->actingAs($admin)->put('/admin/content/about', $aboutPost);
        $res->assertRedirect('/admin/content/about');

        $aboutApi = $this->getJson('/api/content/pages/about');
        $this->assertEquals('750+', $aboutApi->json('data.sections.stats.stats.0.value'));
        $this->assertEquals('Jobs Completed Today', $aboutApi->json('data.sections.stats.stats.0.label'));
        $this->assertCount(2, $aboutApi->json('data.sections.story.paragraphs'));
        $this->assertEquals('Updated team photography alt text', $aboutApi->json('data.sections.story.imageAlt'));

        // 2. Update Global footer contact and services
        $globalPost = [
            'sections' => [
                'footer' => [
                    'phone' => '0800 999 8888',
                    'email' => 'support@mcsnetwork.co.uk',
                    'coverage' => 'All 4 Nations UK Coverage',
                    'items' => [
                        ['label' => 'Emergency Gas Testing', 'url' => '/services#gas-emergency'],
                    ],
                ],
            ],
        ];

        $resGlobal = $this->actingAs($admin)->put('/admin/content/global', $globalPost);
        $resGlobal->assertRedirect('/admin/content/global');

        $globalApi = $this->getJson('/api/content/global');
        $this->assertEquals('0800 999 8888', $globalApi->json('data.footer.contactInfo.phone'));
        $this->assertEquals('support@mcsnetwork.co.uk', $globalApi->json('data.footer.contactInfo.email'));
        $this->assertEquals('/services#gas-emergency', $globalApi->json('data.footer.services.0.href'));
    }


    /*
    |--------------------------------------------------------------------------
    | Dynamic Pages Tests
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_create_dynamic_page_via_api(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $pageData = [
            'name' => 'Cookie & Tracking Policy',
            'slug' => 'cookie-policy',
            'content' => '## Cookie Policy\nWe use essential cookies to maintain session integrity.',
            'meta_title' => 'Cookie Policy | MCS Network',
            'meta_description' => 'MCS Network cookie practices and guidelines.',
            'show_in_footer' => true,
            'is_active' => true,
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/content/pages', $pageData);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'slug' => 'cookie-policy',
                    'name' => 'Cookie & Tracking Policy',
                    'is_dynamic' => true,
                    'show_in_footer' => true,
                ],
            ]);

        $this->assertDatabaseHas('pages', [
            'slug' => 'cookie-policy',
            'name' => 'Cookie & Tracking Policy',
            'is_dynamic' => true,
            'show_in_footer' => true,
        ]);
    }

    public function test_admin_can_create_dynamic_page_via_web_dashboard(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $postData = [
            'name' => 'Cancellation & Refund Policy',
            'slug' => 'cancellation-policy',
            'content' => 'Full refunds are issued up to 48 hours before inspection appointments.',
            'meta_title' => 'Cancellation Policy | MCS Network',
            'meta_description' => 'Learn how booking cancellations and refunds work at MCS Network.',
            'show_in_footer' => '1',
            'is_active' => '1',
        ];

        $response = $this->actingAs($admin)
            ->post('/admin/content/pages', $postData);

        $response->assertRedirect('/admin/content/cancellation-policy');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pages', [
            'slug' => 'cancellation-policy',
            'name' => 'Cancellation & Refund Policy',
            'is_dynamic' => true,
            'show_in_footer' => true,
        ]);
    }

    public function test_admin_can_update_dynamic_page_via_web_dashboard(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $page = Page::create([
            'slug' => 'sample-legal-page',
            'name' => 'Sample Legal Page',
            'content' => 'Old content here.',
            'is_dynamic' => true,
            'show_in_footer' => false,
            'is_active' => true,
        ]);

        $postData = [
            'name' => 'Updated Legal Notice',
            'content' => 'Updated terms and conditions content.',
            'meta_title' => 'Updated Legal Notice | MCS Network',
            'meta_description' => 'Updated legal requirements.',
            'show_in_footer' => '1',
            'is_active' => '1',
        ];

        $response = $this->actingAs($admin)
            ->put('/admin/content/sample-legal-page', $postData);

        $response->assertRedirect('/admin/content/sample-legal-page');
        $response->assertSessionHas('success');

        $page->refresh();
        $this->assertEquals('Updated Legal Notice', $page->name);
        $this->assertEquals('Updated terms and conditions content.', $page->content);
        $this->assertTrue($page->show_in_footer);
    }

    public function test_admin_can_delete_dynamic_page_via_web(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $page = Page::create([
            'slug' => 'temporary-promo-terms',
            'name' => 'Temporary Promo Terms',
            'content' => 'Promotional terms.',
            'is_dynamic' => true,
            'show_in_footer' => false,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->delete('/admin/content/pages/temporary-promo-terms');

        $response->assertRedirect('/admin/content');
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('pages', ['slug' => 'temporary-promo-terms']);
    }

    public function test_admin_cannot_delete_core_system_pages(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        // Attempt deleting 'home'
        $response = $this->actingAs($admin)
            ->delete('/admin/content/pages/home');

        $response->assertRedirect('/admin/content');
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('pages', ['slug' => 'home']);
    }

    public function test_dynamic_pages_with_show_in_footer_reflect_in_public_global_api(): void
    {
        // 'terms-and-services' and 'privacy-policy' seeded with show_in_footer = true
        $response = $this->getJson('/api/content/global');

        $response->assertStatus(200);
        $dynamicPages = $response->json('data.footer.dynamic_pages');

        $slugs = collect($dynamicPages)->pluck('slug')->all();
        $this->assertContains('terms-and-services', $slugs);
        $this->assertContains('privacy-policy', $slugs);

        // Fetch terms-and-services via public API
        $termsResponse = $this->getJson('/api/content/pages/terms-and-services');
        $termsResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'page' => [
                        'slug' => 'terms-and-services',
                        'name' => 'Terms & Services',
                        'is_dynamic' => true,
                        'show_in_footer' => true,
                    ],
                ],
            ]);
        $this->assertNotEmpty($termsResponse->json('data.page.content'));
    }

    public function test_admin_can_view_content_editor_for_all_standard_pages(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $pages = ['home', 'about', 'services', 'contact', 'engineer-application', 'engineer-training'];

        foreach ($pages as $slug) {
            $response = $this->actingAs($admin)->get("/admin/content/{$slug}");
            $response->assertStatus(200);
            $response->assertSee('Save & Publish Live', false);
        }
    }

    public function test_admin_updating_tailored_section_preserves_omitted_fields(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $page = Page::where('slug', 'about')->firstOrFail();
        $hero = PageSection::where('page_id', $page->id)->where('section_key', 'hero')->firstOrFail();

        // Update about hero only with title, subtitle, description (no button_text, no background_image)
        $postData = [
            'sections' => [
                'hero' => [
                    'title' => 'Tailored About Headline',
                    'subtitle' => 'ABOUT US BADGE',
                    'description' => 'Updated paragraph copy for about page.',
                ],
            ],
        ];

        $response = $this->actingAs($admin)->put('/admin/content/about', $postData);
        $response->assertRedirect('/admin/content/about');
        $response->assertSessionHas('success');

        $hero->refresh();
        $this->assertEquals('Tailored About Headline', $hero->title);
        $this->assertEquals('ABOUT US BADGE', $hero->subtitle);
        $this->assertEquals('Updated paragraph copy for about page.', $hero->description);
        $this->assertTrue($hero->is_active);
    }
}

