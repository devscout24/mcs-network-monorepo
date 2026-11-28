<?php

namespace Tests\Feature\Review;

use App\Models\Engineer;
use App\Models\Job;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReviewFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_can_verify_valid_review_token(): void
    {
        $engineer = Engineer::first();
        $job = Job::first();

        $token = Str::random(60);
        $review = Review::create([
            'job_id' => $job->id,
            'engineer_id' => $engineer->id,
            'token' => $token,
            'is_published' => false,
        ]);

        $response = $this->getJson("/api/reviews/verify/{$token}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'token' => $token,
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'engineer' => [
                        'name',
                        'service_area',
                    ],
                    'booking' => [
                        'reference',
                    ],
                ],
            ]);
    }

    public function test_invalid_review_token_returns_404(): void
    {
        $response = $this->getJson('/api/reviews/verify/invalid-nonexistent-token');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_customer_can_submit_review_and_recalculate_rating(): void
    {
        $engineer = Engineer::first();
        $job = Job::first();

        $token = Str::random(60);
        $review = Review::create([
            'job_id' => $job->id,
            'engineer_id' => $engineer->id,
            'token' => $token,
            'is_published' => false,
        ]);

        $response = $this->postJson('/api/reviews/submit', [
            'token' => $token,
            'overall_rating' => 5,
            'punctuality_rating' => 5,
            'quality_rating' => 5,
            'communication_rating' => 4,
            'comment' => 'Fantastic inspection, identified an electrical earth fault that was promptly resolved!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Thank you! Your review has been submitted successfully.',
            ]);

        $this->assertDatabaseHas('reviews', [
            'token' => $token,
            'overall_rating' => 5,
            'is_published' => true,
        ]);

        $this->assertNotNull($engineer->fresh()->average_rating);
    }

    public function test_cannot_submit_review_twice(): void
    {
        $engineer = Engineer::first();
        $job = Job::first();

        $token = Str::random(60);
        Review::create([
            'job_id' => $job->id,
            'engineer_id' => $engineer->id,
            'token' => $token,
            'overall_rating' => 5,
            'is_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->postJson('/api/reviews/submit', [
            'token' => $token,
            'overall_rating' => 4,
        ]);

        $response->assertStatus(410)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_can_fetch_public_reviews_listing_with_stats(): void
    {
        $response = $this->getJson('/api/reviews');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'customer_name',
                        'customer_location',
                        'service_name',
                        'overall_rating',
                        'comment',
                        'engineer' => [
                            'id',
                            'name',
                        ],
                        'date_formatted',
                    ],
                ],
                'stats' => [
                    'average_rating',
                    'total_reviews',
                    'breakdown' => [
                        '5',
                        '4',
                        '3',
                        '2',
                        '1',
                    ],
                ],
                'meta' => [
                    'current_page',
                    'per_page',
                    'total',
                ],
            ]);
    }

    public function test_can_filter_public_reviews_by_rating(): void
    {
        $response = $this->getJson('/api/reviews?rating=5');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $data = $response->json('data');
        foreach ($data as $item) {
            $this->assertGreaterThanOrEqual(5, $item['overall_rating']);
        }
    }
}
