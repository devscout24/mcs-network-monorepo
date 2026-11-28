<?php

namespace Tests\Feature\ClientRequirements;

use App\Models\Job;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HeadEngineerVerificationAndTwinAxleTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->adminUser = User::where('role', 'super_admin')->firstOrFail();
    }

    public function test_admin_jobs_list_supports_awaiting_verification_tab_filter(): void
    {
        $job = Job::firstOrFail();
        $job->update(['status' => 'awaiting_mcs_signoff']);

        $response = $this->actingAs($this->adminUser, 'web')
            ->get(route('admin.jobs', ['status' => 'awaiting_mcs_signoff']));

        $response->assertStatus(200);
        $response->assertSee('Awaiting Verification');
        $response->assertSee($job->booking->reference);
    }

    public function test_head_engineer_can_approve_job_and_verified_at_renders_as_datetime(): void
    {
        $job = Job::firstOrFail();
        $job->update([
            'status' => 'awaiting_mcs_signoff',
            'rejection_reason' => 'Previous photo blurry',
        ]);

        $response = $this->actingAs($this->adminUser, 'web')
            ->from(route('admin.jobs.show', $job->id))
            ->post(route('admin.jobs.verify', $job->id));

        $response->assertRedirect(route('admin.jobs.show', $job->id));
        $response->assertSessionHas('success');

        $job->refresh();
        $this->assertSame('completed', $job->status);
        $this->assertSame($this->adminUser->id, (int) $job->verified_by);
        $this->assertInstanceOf(Carbon::class, $job->verified_at);
        $this->assertNull($job->rejection_reason);

        // Verify job-detail Blade renders verified_at->format() cleanly without fatal error
        $detailResponse = $this->actingAs($this->adminUser, 'web')
            ->get(route('admin.jobs.show', $job->id));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Approved ' . $job->verified_at->format('d M Y H:i'));
    }

    public function test_head_engineer_rejection_requires_reason_and_returns_job_to_in_progress(): void
    {
        $job = Job::firstOrFail();
        $job->update([
            'status' => 'awaiting_mcs_signoff',
            'verified_by' => $this->adminUser->id,
            'verified_at' => now(),
        ]);

        // Blank reason fails validation
        $this->actingAs($this->adminUser, 'web')
            ->from(route('admin.jobs.show', $job->id))
            ->post(route('admin.jobs.reject', $job->id), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        // Valid reason sends job back to in_progress
        $response = $this->actingAs($this->adminUser, 'web')
            ->from(route('admin.jobs.show', $job->id))
            ->post(route('admin.jobs.reject', $job->id), [
                'rejection_reason' => 'Missing damp reading on nearside rear wall.',
            ]);

        $response->assertRedirect(route('admin.jobs.show', $job->id));
        $response->assertSessionHas('success');

        $job->refresh();
        $this->assertSame('in_progress', $job->status);
        $this->assertNull($job->verified_by);
        $this->assertNull($job->verified_at);
        $this->assertSame('Missing damp reading on nearside rear wall.', $job->rejection_reason);

        $detailResponse = $this->actingAs($this->adminUser, 'web')
            ->get(route('admin.jobs.show', $job->id));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Missing damp reading on nearside rear wall.');
    }

    public function test_twin_axle_caravan_servicing_exists_and_is_exposed_in_public_services_api(): void
    {
        $service = Service::where('slug', 'twin-axle-caravan-servicing')->first();
        $this->assertNotNull($service, 'Twin Axle Caravan Servicing must be seeded');
        $this->assertTrue((bool) $service->is_active);
        $this->assertSame('by_vehicle', $service->inspection_form);

        $response = $this->getJson('/api/services');
        $response->assertStatus(200);
        $slugs = collect($response->json('data'))->pluck('slug')->all();
        $this->assertContains('caravan-servicing', $slugs);
        $this->assertContains('twin-axle-caravan-servicing', $slugs);
    }

    public function test_twin_axle_caravan_servicing_allows_caravan_and_blocks_motorhome(): void
    {
        $twinAxle = Service::where('slug', 'twin-axle-caravan-servicing')->firstOrFail();

        $basePayload = [
            'service_ids' => [$twinAxle->id],
            'customer_name' => 'Gordon Fraser',
            'customer_email' => 'gordon@example.com',
            'customer_phone' => '07700900555',
            'customer_address' => '15 Lochside Road',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(5)->toDateString(),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
        ];

        // Blocked for motorhome
        $this->postJson('/api/bookings', array_merge($basePayload, ['vehicle_type' => 'motorhome']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['vehicle_type']);

        // Allowed for caravan
        $this->postJson('/api/bookings', array_merge($basePayload, ['vehicle_type' => 'caravan']))
            ->assertStatus(201)
            ->assertJson(['success' => true]);
    }

    public function test_admin_can_edit_twin_axle_caravan_servicing_price_and_description(): void
    {
        $twinAxle = Service::where('slug', 'twin-axle-caravan-servicing')->firstOrFail();

        $response = $this->actingAs($this->adminUser, 'web')
            ->put(route('admin.services.update', $twinAxle->id), [
                'subtitle' => 'Updated twin-axle subtitle',
                'short_description' => 'Updated short copy for twin axle caravans.',
                'description' => 'Full updated twin-axle description.',
                'price_from' => 345.00,
                'duration_minutes' => 240,
                'is_active' => '1',
                'is_featured' => '1',
            ]);

        $response->assertSessionHasNoErrors();
        $twinAxle->refresh();
        $this->assertSame('345.00', (string) $twinAxle->price_from);
        $this->assertSame('Updated twin-axle subtitle', $twinAxle->subtitle);
        $this->assertSame('Updated short copy for twin axle caravans.', $twinAxle->short_description);
    }
}
