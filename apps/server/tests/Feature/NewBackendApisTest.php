<?php

namespace Tests\Feature;

use App\Models\Engineer;
use App\Models\Job;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewBackendApisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_can_get_engineer_public_profile_by_slug(): void
    {
        $engineer = Engineer::whereNotNull('slug')->firstOrFail();

        $response = $this->getJson("/api/engineers/{$engineer->slug}/public-profile");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'slug' => $engineer->slug,
                    'name' => $engineer->user->name,
                ],
            ]);
    }

    public function test_authenticated_engineer_can_get_booking_link_and_qr_data(): void
    {
        $engineer = Engineer::firstOrFail();
        $user = $engineer->user;

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/engineer/booking-link');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'slug' => $engineer->slug,
                    'customer_preview' => [
                        'name' => $user->name,
                    ],
                ],
            ]);
    }

    public function test_admin_can_list_and_view_jobs(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $job = Job::firstOrFail();

        $listResponse = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/jobs');

        $listResponse->assertStatus(200)
            ->assertJson(['success' => true]);

        $detailResponse = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/admin/jobs/{$job->id}");

        $detailResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $job->id,
                ],
            ]);
    }

    public function test_admin_can_manage_reviews(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $review = Review::firstOrFail();

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/reviews');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $toggleResponse = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/reviews/{$review->id}/toggle-publish");

        $toggleResponse->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_admin_can_get_and_update_settings(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $getResponse = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/settings');

        $getResponse->assertStatus(200)
            ->assertJson(['success' => true]);

        $updateResponse = $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/settings', [
                'settings' => [
                    'platform_fee_percent' => '18',
                    'contact_phone' => '0800 999 888',
                ],
            ]);

        $updateResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'platform_fee_percent' => '18',
                    'contact_phone' => '0800 999 888',
                ],
            ]);

        $this->assertEquals('18', SiteSetting::get('platform_fee_percent'));
    }
}
