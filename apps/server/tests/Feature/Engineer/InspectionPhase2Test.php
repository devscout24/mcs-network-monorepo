<?php

namespace Tests\Feature\Engineer;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Engineer;
use App\Models\InspectionForm;
use App\Models\InspectionItem;
use App\Models\Job;
use App\Models\JobChecklistResponse;
use App\Models\JobInspection;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\InspectionFormResolver;
use Database\Seeders\InspectionFormSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspectionPhase2Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ServiceSeeder::class);
        $this->seed(InspectionFormSeeder::class);
    }

    protected function createBooking(string $ref, float $amount = 260.00): Booking
    {
        return Booking::create([
            'reference' => $ref,
            'customer_name' => 'John Doe',
            'customer_email' => 'john@example.com',
            'customer_phone' => '07700 900222',
            'customer_address' => '10 Test Street',
            'customer_city' => 'Leeds',
            'customer_postcode' => 'LS1 1AA',
            'preferred_date' => now()->addDays(1),
            'status' => 'confirmed',
            'total_amount' => $amount,
        ]);
    }

    public function test_seeder_produces_exact_forms_sections_and_item_counts(): void
    {
        $this->assertEquals(2, InspectionForm::count());

        $motorhome = InspectionForm::where('key', 'motorhome')->first();
        $caravan = InspectionForm::where('key', 'caravan')->first();

        $this->assertNotNull($motorhome);
        $this->assertNotNull($caravan);

        $this->assertEquals(7, $motorhome->sections()->count());
        $this->assertEquals(7, $caravan->sections()->count());

        // Motorhome: 43 items
        $this->assertEquals(43, $motorhome->items()->count());

        // Caravan: 57 items
        $this->assertEquals(57, $caravan->items()->count());

        // Exactly one yes_no item per form, in Water system, labelled 'No test due to frost'
        $mhFrost = $motorhome->items()->where('response_type', 'yes_no')->get();
        $this->assertCount(1, $mhFrost);
        $this->assertEquals('No test due to frost', $mhFrost->first()->label);
        $this->assertEquals('water', $mhFrost->first()->section->key);

        $cvFrost = $caravan->items()->where('response_type', 'yes_no')->get();
        $this->assertCount(1, $cvFrost);
        $this->assertEquals('No test due to frost', $cvFrost->first()->label);
        $this->assertEquals('water', $cvFrost->first()->section->key);

        // Caravan has repeated Charge voltage
        $chargeVoltages = $caravan->items()->where('label', 'Charge voltage')->count();
        $this->assertEquals(2, $chargeVoltages);
    }

    public function test_resolver_resolves_correct_form_key_by_vehicle_type(): void
    {
        $resolver = app(InspectionFormResolver::class);

        $user = User::factory()->create(['role' => 'engineer']);
        $engineer = Engineer::create([
            'user_id' => $user->id,
            'name' => 'Test Engineer',
            'email' => $user->email,
            'phone' => '07700 900111',
            'postcode' => 'LS1 1AA',
            'status' => 'active',
        ]);

        $motorhomeService = Service::where('slug', 'motorhome-habitation-check')->first();
        $caravanService = Service::where('slug', 'caravan-servicing')->first();
        $repairsService = Service::where('slug', 'repairs')->first();

        // 1. Caravan booking
        $caravanBooking = $this->createBooking('MCS-CARAVAN-001', 260.00);
        BookingItem::create([
            'booking_id' => $caravanBooking->id,
            'service_id' => $caravanService->id,
            'price_at_booking' => 260.00,
        ]);
        Vehicle::create([
            'booking_id' => $caravanBooking->id,
            'vehicle_type' => 'caravan',
            'make' => 'Bailey',
            'model' => 'Pegasus',
            'vin' => 'CV12345678',
        ]);
        $caravanJob = Job::create([
            'booking_id' => $caravanBooking->id,
            'engineer_id' => $engineer->id,
            'status' => 'new',
        ]);

        $this->assertEquals('caravan', $resolver->formKeyForJob($caravanJob));

        // 2. Motorhome booking
        $mhBooking = $this->createBooking('MCS-MOTORHOME-001', 260.00);
        BookingItem::create([
            'booking_id' => $mhBooking->id,
            'service_id' => $motorhomeService->id,
            'price_at_booking' => 260.00,
        ]);
        Vehicle::create([
            'booking_id' => $mhBooking->id,
            'vehicle_type' => 'motorhome',
            'make' => 'Swift',
            'model' => 'Kon-Tiki',
            'vin' => 'MH12345678',
            'registration' => 'AB26 XYZ',
            'mileage' => 15000,
        ]);
        $mhJob = Job::create([
            'booking_id' => $mhBooking->id,
            'engineer_id' => $engineer->id,
            'status' => 'new',
        ]);

        $this->assertEquals('motorhome', $resolver->formKeyForJob($mhJob));

        // 3. Repairs only booking -> returns null (no inspection form)
        $repairsBooking = $this->createBooking('MCS-REPAIRS-001', 75.00);
        BookingItem::create([
            'booking_id' => $repairsBooking->id,
            'service_id' => $repairsService->id,
            'price_at_booking' => 75.00,
        ]);
        Vehicle::create([
            'booking_id' => $repairsBooking->id,
            'vehicle_type' => 'motorhome',
            'make' => 'Swift',
            'model' => 'Kon-Tiki',
        ]);
        $repairsJob = Job::create([
            'booking_id' => $repairsBooking->id,
            'engineer_id' => $engineer->id,
            'status' => 'new',
        ]);

        $this->assertNull($resolver->formKeyForJob($repairsJob));
    }

    public function test_resolver_ensures_inspection_and_responses_exist(): void
    {
        $resolver = app(InspectionFormResolver::class);

        $user = User::factory()->create(['role' => 'engineer']);
        $engineer = Engineer::create([
            'user_id' => $user->id,
            'name' => 'Test Engineer',
            'email' => $user->email,
            'phone' => '07700 900111',
            'postcode' => 'LS1 1AA',
            'status' => 'active',
        ]);
        $service = Service::where('slug', 'motorhome-habitation-check')->first();

        $booking = $this->createBooking('MCS-TEST-RESOLVER', 260.00);
        BookingItem::create([
            'booking_id' => $booking->id,
            'service_id' => $service->id,
            'price_at_booking' => 260.00,
        ]);
        Vehicle::create([
            'booking_id' => $booking->id,
            'vehicle_type' => 'motorhome',
            'make' => 'Autotrail',
            'model' => 'Tracker',
            'vin' => 'VIN-MH-777',
            'registration_number' => 'YK26 MCS',
            'mileage' => 22400,
        ]);
        $job = Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $engineer->id,
            'status' => 'new',
        ]);

        $inspection = $resolver->ensureInspectionExists($job);

        $this->assertNotNull($inspection);
        $this->assertInstanceOf(JobInspection::class, $inspection);
        $this->assertEquals('draft', $inspection->status);
        $this->assertEquals('YK26 MCS', $inspection->registration);
        $this->assertEquals('MCS-TEST-RESOLVER', $inspection->job_reference);

        // Verify engineer can enter vin and mileage on the inspection
        $inspection->update([
            'vin' => 'VIN-MH-777',
            'mileage' => '22400',
        ]);
        $this->assertEquals('VIN-MH-777', $inspection->fresh()->vin);
        $this->assertEquals('22400', $inspection->fresh()->mileage);

        // Verify checklist responses created (43 items for motorhome)
        $responses = $job->checklistResponses()->get();
        $this->assertCount(43, $responses);
        $this->assertEquals(43, $responses->where('status', 'pending')->count());

        // Verify idempotency
        $secondCall = $resolver->ensureInspectionExists($job);
        $this->assertEquals($inspection->id, $secondCall->id);
        $this->assertCount(43, $job->fresh()->checklistResponses()->get());
    }
}
