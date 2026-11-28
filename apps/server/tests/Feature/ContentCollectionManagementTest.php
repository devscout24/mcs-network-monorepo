<?php

namespace Tests\Feature;

use App\Models\ContentCollection;
use App\Models\ContentCollectionItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentCollectionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $col = ContentCollection::firstOrCreate(
            ['key' => 'trust_badges'],
            [
                'name' => 'Trust Badges & Feature Strip',
                'description' => 'Trust highlights',
                'icon' => 'shield-check',
                'is_active' => true,
            ]
        );

        ContentCollectionItem::firstOrCreate(
            ['content_collection_id' => $col->id, 'title' => 'QUALIFIED ENGINEERS'],
            [
                'subtitle' => 'Certified Technicians',
                'description' => 'Fully trained professionals',
                'badge_text' => 'Verified',
                'sort_order' => 1,
            ]
        );

        ContentCollectionItem::firstOrCreate(
            ['content_collection_id' => $col->id, 'title' => 'NATIONWIDE COVERAGE'],
            [
                'subtitle' => 'All Across the UK',
                'description' => 'Local mobile engineers operating across England, Scotland & Wales.',
                'badge_text' => 'UK Wide',
                'sort_order' => 2,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Public API Tests
    |--------------------------------------------------------------------------
    */

    public function test_can_list_active_collections_via_public_api(): void
    {
        $response = $this->getJson('/api/content/collections');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'key',
                        'name',
                        'description',
                        'items_count',
                    ],
                ],
            ]);
    }

    public function test_can_get_single_collection_with_items_via_public_api(): void
    {
        $response = $this->getJson('/api/content/collections/trust_badges');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'key' => 'trust_badges',
                ],
            ])
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'key',
                    'name',
                    'items' => [
                        '*' => [
                            'id',
                            'title',
                            'description',
                            'sort_order',
                        ],
                    ],
                ],
            ]);
    }

    public function test_page_section_resolves_items_from_linked_reusable_collection(): void
    {
        $home = Page::where('slug', 'home')->firstOrFail();
        $col = ContentCollection::where('key', 'trust_badges')->firstOrFail();
        PageSection::where('page_id', $home->id)->where('section_key', 'features_strip')->update(['content_collection_id' => $col->id]);

        $response = $this->getJson('/api/content/pages/home');

        $response->assertStatus(200);

        $featuresStrip = $response->json('data.sections.features_strip');
        $this->assertNotNull($featuresStrip);
        $this->assertEquals('trust_badges', $featuresStrip['content_collection_key']);
        $this->assertNotEmpty($featuresStrip['items']);
        $this->assertEquals('QUALIFIED ENGINEERS', $featuresStrip['items'][0]['title']);
    }

    /*
    |--------------------------------------------------------------------------
    | Admin API Tests
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_add_item_to_collection_via_api(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $itemData = [
            'title' => '24/7 ROADSIDE ASSIST',
            'subtitle' => 'Emergency Rescue',
            'description' => 'Fast turnaround for urgent breakdown requests.',
            'badge_text' => '24/7',
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/content/collections/trust_badges/items', $itemData);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Item added successfully.',
                'data' => [
                    'title' => '24/7 ROADSIDE ASSIST',
                    'badge_text' => '24/7',
                ],
            ]);

        $this->assertDatabaseHas('content_collection_items', [
            'title' => '24/7 ROADSIDE ASSIST',
        ]);
    }

    public function test_admin_can_update_collection_item_via_api(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $collection = ContentCollection::where('key', 'trust_badges')->firstOrFail();
        $item = $collection->items()->firstOrFail();

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/content/collections/trust_badges/items/{$item->id}", [
                'title' => 'TOP CERTIFIED MASTER ENGINEERS',
                'description' => 'Rigorously vetted and guaranteed workmanship.',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'title' => 'TOP CERTIFIED MASTER ENGINEERS',
                ],
            ]);

        $item->refresh();
        $this->assertEquals('TOP CERTIFIED MASTER ENGINEERS', $item->title);
    }

    public function test_admin_can_delete_collection_item_via_api(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $collection = ContentCollection::where('key', 'trust_badges')->firstOrFail();
        $item = $collection->items()->firstOrFail();

        $itemId = $item->id;

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/content/collections/trust_badges/items/{$itemId}");

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('content_collection_items', [
            'id' => $itemId,
        ]);
    }
}

