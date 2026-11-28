<?php

namespace Tests\Feature\Public;

use App\Models\Article;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_can_list_all_active_services(): void
    {
        $response = $this->getJson('/api/services');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonCount(Service::where('is_active', true)->count(), 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'slug',
                        'price_from',
                        'duration_minutes',
                        'features',
                    ],
                ],
            ]);
    }

    public function test_can_get_service_detail_with_checklist(): void
    {
        $service = Service::where('slug', 'motorhome-habitation-check')->first();

        $response = $this->getJson('/api/services/motorhome-habitation-check');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'slug' => 'motorhome-habitation-check',
                    'name' => $service->name,
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'slug',
                    'price_from',
                    'features',
                ],
            ]);
    }

    public function test_can_get_single_service_by_numeric_id(): void
    {
        $service = Service::where('slug', 'motorhome-habitation-check')->first();

        $response = $this->getJson('/api/services/' . $service->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $service->id,
                    'slug' => 'motorhome-habitation-check',
                    'name' => $service->name,
                ],
            ]);
    }

    public function test_nonexistent_service_returns_404(): void
    {
        $response = $this->getJson('/api/services/unknown-service-xyz');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Service not found.',
            ]);
    }

    public function test_can_list_news_articles(): void
    {
        $response = $this->getJson('/api/news');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'slug',
                        'excerpt',
                        'category',
                    ],
                ],
                'meta' => [
                    'current_page',
                    'total',
                ],
            ]);
    }

    public function test_viewing_article_increments_views(): void
    {
        $article = Article::where('is_published', true)->firstOrFail();
        $initialViews = $article->views_count;

        $response = $this->getJson('/api/news/' . $article->slug);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'slug' => $article->slug,
                ],
            ]);

        $this->assertEquals($initialViews + 1, $article->fresh()->views_count);
    }

    public function test_can_get_single_article_by_numeric_id(): void
    {
        $article = Article::where('is_published', true)->firstOrFail();

        $response = $this->getJson('/api/news/' . $article->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $article->id,
                    'slug' => $article->slug,
                    'title' => $article->title,
                ],
            ]);
    }

    public function test_can_filter_articles_by_category_numeric_id(): void
    {
        $article = Article::where('is_published', true)->whereNotNull('category_id')->firstOrFail();

        $response = $this->getJson('/api/news?category=' . $article->category_id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
    }

    public function test_can_submit_contact_form(): void
    {
        $response = $this->postJson('/api/contact', [
            'name' => 'Alice Green',
            'email' => 'alice@example.com',
            'phone' => '07788 112233',
            'subject' => 'Servicing Enquiry',
            'message' => 'Looking to book a habitation check for a Swift caravan.',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Alice Green',
                    'email' => 'alice@example.com',
                ],
            ]);

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'alice@example.com',
            'name' => 'Alice Green',
        ]);
    }

    public function test_contact_form_requires_mandatory_fields(): void
    {
        $response = $this->postJson('/api/contact', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'message']);
    }

    public function test_can_subscribe_to_newsletter(): void
    {
        $response = $this->postJson('/api/newsletter/subscribe', [
            'email' => 'subscriber@example.com',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'email' => 'subscriber@example.com',
                ],
            ]);

        $this->assertDatabaseHas('subscribers', [
            'email' => 'subscriber@example.com',
            'is_active' => true,
        ]);
    }

    public function test_duplicate_newsletter_subscription_is_handled_gracefully(): void
    {
        // First submission
        $this->postJson('/api/newsletter/subscribe', ['email' => 'repeat@example.com']);

        // Duplicate submission
        $response = $this->postJson('/api/newsletter/subscribe', ['email' => 'repeat@example.com']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseCount('subscribers', 1);
    }
}
