<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Engineer;
use App\Models\InspectionForm;
use App\Models\Job;
use App\Models\JobInspection;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\InspectionFormResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSettingsAndDateRestraintsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_admin_settings_view_contains_booking_rules_and_testing_bypass_controls(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/settings');

        $response->assertStatus(200);
        $response->assertSee('Booking Schedule Rules', false);
        $response->assertSee('Testing & QA Controls', false);
        $response->assertSee('booking_min_days_notice', false);
        $response->assertSee('booking_max_days_advance', false);
        $response->assertSee('bypass_inspection_validation', false);
    }

    public function test_admin_can_update_booking_date_rules_and_testing_bypass(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/settings', [
            'company_name' => 'MCS Network Ltd',
            'contact_email' => 'support@mcsnetwork.co.uk',
            'contact_phone' => '0800 123 4567',
            'admin_notification_email' => 'admin@mcsnetwork.co.uk',
            'booking_min_days_notice' => '3',
            'booking_max_days_advance' => '60',
            'bypass_inspection_validation' => 'true',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('3', SiteSetting::get('booking_min_days_notice'));
        $this->assertEquals('60', SiteSetting::get('booking_max_days_advance'));
        $this->assertEquals('true', SiteSetting::get('bypass_inspection_validation'));
    }

    public function test_admin_cannot_set_negative_min_days_notice_restraint(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/settings', [
            'company_name' => 'MCS Network Ltd',
            'contact_email' => 'support@mcsnetwork.co.uk',
            'contact_phone' => '0800 123 4567',
            'admin_notification_email' => 'admin@mcsnetwork.co.uk',
            'booking_min_days_notice' => '-1',
            'booking_max_days_advance' => '30',
        ]);

        $response->assertSessionHasErrors(['booking_min_days_notice']);
    }

    public function test_admin_cannot_set_max_days_advance_greater_than_365_restraint(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/settings', [
            'company_name' => 'MCS Network Ltd',
            'contact_email' => 'support@mcsnetwork.co.uk',
            'contact_phone' => '0800 123 4567',
            'admin_notification_email' => 'admin@mcsnetwork.co.uk',
            'booking_min_days_notice' => '2',
            'booking_max_days_advance' => '400',
        ]);

        $response->assertSessionHasErrors(['booking_max_days_advance']);
    }

    public function test_admin_cannot_set_max_days_advance_less_than_min_notice_restraint(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/settings', [
            'company_name' => 'MCS Network Ltd',
            'contact_email' => 'support@mcsnetwork.co.uk',
            'contact_phone' => '0800 123 4567',
            'admin_notification_email' => 'admin@mcsnetwork.co.uk',
            'booking_min_days_notice' => '14',
            'booking_max_days_advance' => '7',
        ]);

        $response->assertSessionHasErrors(['booking_max_days_advance']);
    }

    public function test_booking_creation_rejects_past_date_restraint(): void
    {
        $service = Service::where('slug', 'motorhome-habitation-check')->first()
            ?? Service::create(['name' => 'Motorhome Habitation Check', 'slug' => 'motorhome-habitation-check', 'price' => 200, 'duration_minutes' => 180, 'is_active' => true]);

        $response = $this->postJson('/api/bookings', [
            'service_ids' => [$service->id],
            'customer_name' => 'Test Owner',
            'customer_email' => 'owner@example.com',
            'customer_phone' => '07700900123',
            'customer_address' => '10 Test Lane',
            'customer_city' => 'Leeds',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->subDay()->format('Y-m-d'),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'vehicle_type' => 'motorhome',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['preferred_date']);
    }

    public function test_booking_creation_rejects_date_more_than_one_year_advance_restraint(): void
    {
        $service = Service::where('slug', 'motorhome-habitation-check')->first()
            ?? Service::create(['name' => 'Motorhome Habitation Check', 'slug' => 'motorhome-habitation-check', 'price' => 200, 'duration_minutes' => 180, 'is_active' => true]);

        $response = $this->postJson('/api/bookings', [
            'service_ids' => [$service->id],
            'customer_name' => 'Test Owner',
            'customer_email' => 'owner@example.com',
            'customer_phone' => '07700900123',
            'customer_address' => '10 Test Lane',
            'customer_city' => 'Leeds',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(400)->format('Y-m-d'),
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'vehicle_type' => 'motorhome',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['preferred_date']);
    }

    public function test_inspection_submit_bypasses_validation_gate_when_setting_is_enabled(): void
    {
        $form = InspectionForm::where('key', 'motorhome')->first()
            ?? InspectionForm::create(['name' => 'Motorhome Habitation Check Form', 'key' => 'motorhome', 'vehicle_type' => 'motorhome', 'is_active' => true]);
        $service = Service::where('slug', 'motorhome-habitation-check')->first()
            ?? Service::create(['name' => 'Motorhome Habitation Check', 'slug' => 'motorhome-habitation-check', 'price' => 200, 'duration_minutes' => 180, 'is_active' => true]);

        $booking = Booking::create([
            'reference' => 'MCS-TEST-' . uniqid(),
            'customer_name' => 'Test Owner',
            'customer_email' => 'owner@example.com',
            'customer_phone' => '07700900123',
            'customer_address' => '10 Test Lane',
            'customer_city' => 'Leeds',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(2),
            'status' => 'in_progress',
            'total_amount' => 200.00,
        ]);

        $booking->items()->create([
            'service_id' => $service->id,
            'quantity' => 1,
            'unit_price' => 200.00,
            'total_price' => 200.00,
        ]);

        $vehicle = Vehicle::create([
            'booking_id' => $booking->id,
            'make' => 'Swift',
            'model' => 'Bolero',
            'vehicle_type' => 'motorhome',
        ]);

        $engineerUser = User::factory()->create(['role' => 'engineer']);
        $engineer = Engineer::create([
            'user_id' => $engineerUser->id,
            'is_available' => true,
            'service_radius_miles' => 50,
        ]);

        $job = Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $engineer->id,
            'status' => 'in_progress',
        ]);

        $inspection = JobInspection::create([
            'job_id' => $job->id,
            'inspection_form_id' => $form->id,
            'status' => 'draft',
            'eicr' => null, // Incomplete!
        ]);

        $resolver = app(InspectionFormResolver::class);

        // 1. Production Strict Mode: Submit gate fails
        SiteSetting::set('bypass_inspection_validation', 'false', 'testing');
        $evalStrict = $resolver->evaluateSubmitGate($job, $inspection);
        $this->assertFalse($evalStrict['passes']);

        // 2. Testing Bypass Mode: Submit gate passes
        SiteSetting::set('bypass_inspection_validation', 'true', 'testing');
        $evalBypass = $resolver->evaluateSubmitGate($job, $inspection);
        $this->assertTrue($evalBypass['passes']);
        $this->assertTrue($evalBypass['bypassed'] ?? false);
    }
}
