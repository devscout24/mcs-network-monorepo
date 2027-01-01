<?php

namespace Tests\Feature\ClientRequirements;

use App\Models\Booking;
use App\Models\Engineer;
use App\Models\EngineerSchedule;
use App\Models\EngineerScheduleOverride;
use App\Models\Job;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PostcodeListAndQrDiaryAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-05 10:00:00'); // Fixed Tuesday: results must not depend on the weekday CI runs
        $this->seed();
        Cache::flush();

        // Keep notice window predictable for test assertions
        SiteSetting::set('booking_min_days_notice', '2', 'booking');
        SiteSetting::set('booking_max_days_advance', '21', 'booking');
    }

    public function test_admin_can_save_covered_postcodes_list_and_matching_avoids_uk_prefix_collisions(): void
    {
        Http::fake([
            'api.postcodes.io/*' => Http::response([
                'status' => 200,
                'result' => ['latitude' => 55.8498, 'longitude' => -4.2286],
            ], 200),
        ]);

        $admin = User::whereIn('role', ['admin', 'super_admin'])->firstOrFail();
        $engineer = Engineer::firstOrFail();

        $res = $this->actingAs($admin)->post("/admin/engineers/{$engineer->id}/location", [
            'postcode' => 'G40 2AA',
            'service_area' => 'Glasgow & Central Scotland',
            'service_radius_miles' => 40,
            'covered_postcodes' => "g, ml, pa\neh1, g4",
        ]);

        $res->assertRedirect();
        $engineer->refresh();

        $this->assertSame(['G', 'ML', 'PA', 'EH1', 'G4'], $engineer->covered_postcodes);
        $this->assertTrue($engineer->coversPostcodeExplicitly('G40 2AA'));
        $this->assertTrue($engineer->coversPostcodeExplicitly('ML1 1AA'));
        $this->assertTrue($engineer->coversPostcodeExplicitly('EH1 3DG'));

        // Critical UK prefix collision guards:
        // "G" must NEVER match Guildford (GU1) or Gloucester (GL1)
        $this->assertFalse($engineer->coversPostcodeExplicitly('GU1 1AA'));
        $this->assertFalse($engineer->coversPostcodeExplicitly('GL1 1AA'));
        // "EH1" district must NEVER match EH2 or EH10
        $this->assertFalse($engineer->coversPostcodeExplicitly('EH2 4DR'));
        $this->assertFalse($engineer->coversPostcodeExplicitly('EH10 5AA'));

        // "G4" district alone must NOT match G40
        $engineer->update(['covered_postcodes' => ['G4']]);
        $this->assertTrue($engineer->coversPostcodeExplicitly('G4 0AA'));
        $this->assertFalse($engineer->coversPostcodeExplicitly('G40 2AA'));
    }

    public function test_qr_booking_strictly_rejects_postcode_outside_qr_engineers_covered_postcodes_without_fallback(): void
    {
        SiteSetting::set('allow_nationwide_fallback', 'true', 'booking');

        Http::fake([
            'api.postcodes.io/postcodes/EH11AA' => Http::response([
                'status' => 200,
                'result' => ['latitude' => 55.9533, 'longitude' => -3.1883],
            ], 200),
            'api.postcodes.io/postcodes/G402AA' => Http::response([
                'status' => 200,
                'result' => ['latitude' => 55.8498, 'longitude' => -4.2286],
            ], 200),
        ]);

        $engineers = Engineer::with('user')->take(2)->get();
        $this->assertGreaterThanOrEqual(2, $engineers->count());
        [$glasgowEng, $edinburghEng] = [$engineers[0], $engineers[1]];

        $glasgowEng->update([
            'postcode' => 'G40 2AA',
            'covered_postcodes' => ['G', 'ML', 'PA'],
            'is_available' => true,
        ]);
        $edinburghEng->update([
            'postcode' => 'EH1 1AA',
            'covered_postcodes' => ['EH'],
            'is_available' => true,
        ]);

        // Booking via Glasgow engineer's QR code for an Edinburgh postcode MUST be rejected (no fallback to Edinburgh engineer or nationwide)
        $res = $this->postJson('/api/booking/check-availability', [
            'postcode' => 'EH1 1AA',
            'engineer_slug' => $glasgowEng->slug,
        ]);

        $res->assertStatus(404);
        $this->assertStringContainsString('EH1 1AA', (string) $res->json('message'));

        // Booking via Glasgow engineer's QR code for a Glasgow postcode succeeds
        $ok = $this->postJson('/api/booking/check-availability', [
            'postcode' => 'G40 2AA',
            'engineer_slug' => $glasgowEng->slug,
        ]);
        $ok->assertStatus(200);
        $this->assertTrue($ok->json('data.covered'));
        $this->assertSame(1, $ok->json('data.engineers_count'));
    }

    public function test_qr_booking_respects_engineer_working_hours_and_returns_per_date_time_slots(): void
    {
        Http::fake([
            'api.postcodes.io/postcodes/G402AA' => Http::response([
                'status' => 200,
                'result' => ['latitude' => 55.8498, 'longitude' => -4.2286],
            ], 200),
        ]);

        $engineer = Engineer::firstOrFail();
        $engineer->update([
            'postcode' => 'G40 2AA',
            'covered_postcodes' => ['G'],
            'is_available' => true,
        ]);

        // Clear all weekly schedules first -> mark all days unavailable by default
        for ($d = 0; $d <= 6; $d++) {
            EngineerSchedule::updateOrCreate(
                ['engineer_id' => $engineer->id, 'day_of_week' => $d],
                ['start_time' => '08:00', 'end_time' => '18:00', 'is_available' => false]
            );
        }

        // Open Monday morning-only (08:00-12:00), Tuesday afternoon-only (12:00-16:00), Wednesday full+evening (08:00-19:00)
        EngineerSchedule::where('engineer_id', $engineer->id)->where('day_of_week', 1)
            ->update(['start_time' => '08:00', 'end_time' => '12:00', 'is_available' => true]);
        EngineerSchedule::where('engineer_id', $engineer->id)->where('day_of_week', 2)
            ->update(['start_time' => '12:00', 'end_time' => '16:00', 'is_available' => true]);
        EngineerSchedule::where('engineer_id', $engineer->id)->where('day_of_week', 3)
            ->update(['start_time' => '08:00', 'end_time' => '19:00', 'is_available' => true]);

        $res = $this->postJson('/api/booking/check-availability', [
            'postcode' => 'G40 2AA',
            'engineer_slug' => $engineer->slug,
        ]);

        $res->assertStatus(200);
        $dates = collect($res->json('data.dates'));
        $this->assertNotEmpty($dates);

        // No Thu/Fri/Sat/Sun dates should appear
        foreach ($dates as $dateItem) {
            $dow = Carbon::parse($dateItem['id'])->dayOfWeek;
            $this->assertContains($dow, [1, 2, 3], "Unexpected off-day returned: {$dateItem['id']}");

            $slotIds = collect($dateItem['time_slots'])->pluck('id')->all();
            if ($dow === 1) {
                $this->assertSame(['morning'], $slotIds);
            } elseif ($dow === 2) {
                $this->assertSame(['afternoon'], $slotIds);
            } elseif ($dow === 3) {
                $this->assertSame(['morning', 'afternoon', 'evening'], $slotIds);
            }
        }
    }

    public function test_qr_booking_excludes_already_booked_time_slots_and_reopens_declined_slots(): void
    {
        Http::fake([
            'api.postcodes.io/postcodes/G402AA' => Http::response([
                'status' => 200,
                'result' => ['latitude' => 55.8498, 'longitude' => -4.2286],
            ], 200),
        ]);

        $engineer = Engineer::firstOrFail();
        $engineer->update([
            'postcode' => 'G40 2AA',
            'covered_postcodes' => ['G'],
            'is_available' => true,
        ]);

        for ($d = 0; $d <= 6; $d++) {
            EngineerSchedule::updateOrCreate(
                ['engineer_id' => $engineer->id, 'day_of_week' => $d],
                ['start_time' => '08:00', 'end_time' => '18:00', 'is_available' => $d >= 1 && $d <= 5]
            );
        }

        // Pick a weekday well inside the notice window
        $targetDate = Carbon::today()->addDays(5);
        while ($targetDate->isWeekend()) {
            $targetDate->addDay();
        }
        $dateStr = $targetDate->format('Y-m-d');

        // Book Morning slot for this engineer on $dateStr
        $booking = Booking::create([
            'reference' => 'MCS-SLOT-BLOCK-1',
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '07700900111',
            'customer_postcode' => 'G40 2AA',
            'customer_address' => '10 High St',
            'customer_city' => 'Glasgow',
            'preferred_date' => $dateStr,
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'status' => 'assigned',
            'payment_status' => 'authorized',
            'total_amount' => 269,
        ]);
        $job = Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $engineer->id,
            'status' => 'accepted',
        ]);

        $res = $this->postJson('/api/booking/check-availability', [
            'postcode' => 'G40 2AA',
            'engineer_slug' => $engineer->slug,
        ]);
        $res->assertStatus(200);

        $targetEntry = collect($res->json('data.dates'))->firstWhere('id', $dateStr);
        $this->assertNotNull($targetEntry);
        $this->assertSame(['afternoon'], collect($targetEntry['time_slots'])->pluck('id')->all());

        // Now also book Afternoon -> entire date should disappear from QR diary!
        $booking2 = Booking::create([
            'reference' => 'MCS-SLOT-BLOCK-2',
            'customer_name' => 'Second Customer',
            'customer_email' => 'second@example.com',
            'customer_phone' => '07700900222',
            'customer_postcode' => 'G40 2AA',
            'customer_address' => '12 High St',
            'customer_city' => 'Glasgow',
            'preferred_date' => $dateStr,
            'preferred_time_slot' => 'afternoon',
            'status' => 'assigned',
            'payment_status' => 'authorized',
            'total_amount' => 269,
        ]);
        Job::create([
            'booking_id' => $booking2->id,
            'engineer_id' => $engineer->id,
            'status' => 'new',
        ]);

        $resFull = $this->postJson('/api/booking/check-availability', [
            'postcode' => 'G40 2AA',
            'engineer_slug' => $engineer->slug,
        ]);
        $resFull->assertStatus(200);
        $this->assertNull(collect($resFull->json('data.dates'))->firstWhere('id', $dateStr));

        // If first job is declined, Morning reopens immediately
        $job->update(['status' => 'declined']);
        $resReopened = $this->postJson('/api/booking/check-availability', [
            'postcode' => 'G40 2AA',
            'engineer_slug' => $engineer->slug,
        ]);
        $reopenedEntry = collect($resReopened->json('data.dates'))->firstWhere('id', $dateStr);
        $this->assertNotNull($reopenedEntry);
        $this->assertSame(['morning'], collect($reopenedEntry['time_slots'])->pluck('id')->all());
    }

    public function test_qr_booking_returns_empty_dates_when_engineer_blocks_entire_diary(): void
    {
        Http::fake([
            'api.postcodes.io/postcodes/G402AA' => Http::response([
                'status' => 200,
                'result' => ['latitude' => 55.8498, 'longitude' => -4.2286],
            ], 200),
        ]);

        $engineer = Engineer::firstOrFail();
        $engineer->update([
            'postcode' => 'G40 2AA',
            'covered_postcodes' => ['G'],
            'is_available' => true,
        ]);

        for ($d = 0; $d <= 6; $d++) {
            EngineerSchedule::updateOrCreate(
                ['engineer_id' => $engineer->id, 'day_of_week' => $d],
                ['start_time' => '08:00', 'end_time' => '18:00', 'is_available' => false]
            );
        }

        $res = $this->postJson('/api/booking/check-availability', [
            'postcode' => 'G40 2AA',
            'engineer_slug' => $engineer->slug,
        ]);

        $res->assertStatus(200);
        $this->assertSame([], $res->json('data.dates'));
        $this->assertSame([], $res->json('data.time_slots'));
    }

    public function test_booking_creation_rejects_unavailable_date_or_slot_in_qr_engineers_diary(): void
    {
        Http::fake([
            'api.postcodes.io/postcodes/G402AA' => Http::response([
                'status' => 200,
                'result' => ['latitude' => 55.8498, 'longitude' => -4.2286],
            ], 200),
        ]);

        $engineer = Engineer::firstOrFail();
        $engineer->update([
            'postcode' => 'G40 2AA',
            'covered_postcodes' => ['G'],
            'is_available' => true,
        ]);

        $blockedDate = Carbon::today()->addDays(6);
        while ($blockedDate->isWeekend()) {
            $blockedDate->addDay();
        }
        $dateStr = $blockedDate->format('Y-m-d');

        // Block that specific date in engineer's diary via override
        EngineerScheduleOverride::updateOrCreate(
            ['engineer_id' => $engineer->id, 'date' => $dateStr],
            ['is_available' => false, 'start_time' => '08:00', 'end_time' => '18:00']
        );

        $service = Service::where('is_active', true)->firstOrFail();

        $res = $this->postJson('/api/bookings', [
            'service_ids' => [$service->id],
            'customer_name' => 'Direct QR Customer',
            'customer_email' => 'qr@example.com',
            'customer_phone' => '07700900777',
            'customer_address' => '4 Rogart Street',
            'customer_city' => 'Glasgow',
            'customer_postcode' => 'G40 2AA',
            'preferred_date' => $dateStr,
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'vehicle_type' => 'motorhome',
            'vehicle_make' => 'Swift',
            'vehicle_model' => 'Escape',
            'engineer_slug' => $engineer->slug,
            'is_flyer_booking' => true,
        ]);

        $res->assertStatus(422);
        $this->assertStringContainsString('diary', strtolower((string) $res->json('message')));
    }
}
