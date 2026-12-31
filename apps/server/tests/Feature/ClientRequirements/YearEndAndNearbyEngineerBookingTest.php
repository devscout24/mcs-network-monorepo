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
use App\Services\EngineerMatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class YearEndAndNearbyEngineerBookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 10:00:00');
        $this->seed();
        Cache::flush();
        SiteSetting::set('booking_min_days_notice', '2', 'booking');
        SiteSetting::set('booking_max_days_advance', '30', 'booking');
    }

    public function test_qr_calendar_offers_january_dates_and_booking_one_saves_the_correct_year(): void
    {
        [$requested] = $this->twoGlasgowEngineers();
        $dates = collect($this->checkAvailability($requested)->assertOk()->json('data.dates'));
        $january = $dates->firstWhere('id', '2027-01-06');

        $this->assertNotNull($january);
        $this->submitBooking($january, $requested)->assertCreated();
        $this->assertSame('2027-01-06', Booking::latest('id')->firstOrFail()->preferred_date->format('Y-m-d'));
    }

    public function test_main_booking_page_accepts_january_date_with_display_text_missing_the_year(): void
    {
        $this->twoGlasgowEngineers();

        $response = $this->submitBooking(['id' => '2027-01-06', 'fullDateString' => 'Wed 6 Jan']);

        $response->assertCreated();
        $this->assertSame('2027-01-06', Booking::latest('id')->firstOrFail()->preferred_date->format('Y-m-d'));
    }

    #[DataProvider('bookingWindowProvider')]
    public function test_booking_window_is_enforced_across_the_year_boundary(string $date, int $expectedStatus): void
    {
        $this->twoGlasgowEngineers();

        $this->submitBooking(['id' => $date])->assertStatus($expectedStatus);
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function bookingWindowProvider(): array
    {
        return [
            'tomorrow is too soon' => ['2026-12-11', 422],
            'day after tomorrow is the first bookable day' => ['2026-12-12', 201],
            'day 30 is the last bookable day' => ['2027-01-09', 201],
            'day 31 is too far ahead' => ['2027-01-10', 422],
        ];
    }

    public function test_engineer_day_off_is_returned_as_unavailable_and_not_bookable_on_their_link(): void
    {
        [$requested] = $this->twoGlasgowEngineers();
        $this->blockDate($requested, '2027-01-06');

        $response = $this->checkAvailability($requested)->assertOk();

        $this->assertSame(['2027-01-06'], collect($response->json('data.unavailable_dates'))->pluck('id')->all());
        $this->assertNotContains('2027-01-06', collect($response->json('data.dates'))->pluck('id')->all());
    }

    public function test_nearby_engineer_dates_are_offered_when_requested_engineer_has_no_free_dates(): void
    {
        [$requested] = $this->twoGlasgowEngineers();
        EngineerSchedule::where('engineer_id', $requested->id)->update(['is_available' => false]);

        $response = $this->checkAvailability($requested);

        $response->assertOk()->assertJsonPath('data.is_nearby_fallback', true);
        $this->assertNotEmpty($response->json('data.dates'));
        $this->assertStringContainsString($requested->user->name, $response->json('data.message'));
    }

    public function test_nearby_engineer_dates_are_offered_when_requested_engineer_is_switched_off(): void
    {
        [$requested] = $this->twoGlasgowEngineers();
        $requested->update(['is_available' => false]);

        $this->checkAvailability($requested)
            ->assertOk()
            ->assertJsonPath('data.is_nearby_fallback', true)
            ->assertJsonPath('data.engineers_count', 1);
    }

    public function test_free_requested_engineer_keeps_the_job_without_a_reassignment_record(): void
    {
        Mail::fake();
        [$requested] = $this->twoGlasgowEngineers();
        $booking = $this->paidQrBooking($requested);

        $assigned = app(EngineerMatchingService::class)->matchAndAssignEngineer($booking);

        $this->assertSame($requested->id, $assigned?->id);
        $this->assertDatabaseHas('service_jobs', [
            'booking_id' => $booking->id,
            'engineer_id' => $requested->id,
            'referred_unavailable_reason' => null,
            'auto_reassigned_at' => null,
        ]);
    }

    public function test_unavailable_requested_engineer_is_replaced_by_free_nearby_engineer_and_shown_to_admin(): void
    {
        Mail::fake();
        [$requested, $nearby] = $this->twoGlasgowEngineers();
        $this->blockDate($requested, '2027-01-06');
        $this->submitBooking(['id' => '2027-01-06'], $requested)->assertCreated();
        $booking = Booking::latest('id')->firstOrFail();

        $assigned = app(EngineerMatchingService::class)->matchAndAssignEngineer($booking);

        $this->assertSame($nearby->id, $assigned?->id);
        $job = Job::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame($requested->id, (int) $job->referred_engineer_id);
        $this->assertNotNull($job->auto_reassigned_at);

        $this->actingAs(User::whereIn('role', ['admin', 'super_admin'])->firstOrFail());
        $reason = 'Not free in their diary on this date and time';
        $this->get(route('admin.overview'))->assertOk()
            ->assertSee('Requested Engineer Unavailable (1)')
            ->assertSeeInOrder([$booking->reference, $requested->user->name, $reason, $nearby->user->name]);
        $this->get(route('admin.bookings', ['status' => 'engineer_unavailable']))->assertOk()
            ->assertSee($booking->reference)->assertSee('Auto-assigned');
        $this->get(route('admin.bookings.show', $booking->id))->assertOk()
            ->assertSee('nearby engineer assigned automatically')->assertSee($reason);
        $this->get(route('admin.jobs.show', $job->id))->assertOk()
            ->assertSee('nearby engineer assigned automatically');
    }

    public function test_job_stays_unassigned_for_admin_when_no_nearby_engineer_is_free(): void
    {
        Mail::fake();
        [$requested, $nearby] = $this->twoGlasgowEngineers();
        $booking = $this->paidQrBooking($requested);
        $this->blockDate($requested, '2027-01-06');
        $this->blockDate($nearby, '2027-01-06');

        $assigned = app(EngineerMatchingService::class)->matchAndAssignEngineer($booking);

        $this->assertNull($assigned);
        $this->actingAs(User::whereIn('role', ['admin', 'super_admin'])->firstOrFail())
            ->get(route('admin.bookings.show', $booking->id))
            ->assertOk()
            ->assertSee('no nearby engineer was free, please assign one');
    }

    public function test_booking_returns_422_when_neither_requested_nor_nearby_engineer_is_free(): void
    {
        [$requested, $nearby] = $this->twoGlasgowEngineers();
        $this->blockDate($requested, '2027-01-06');
        $this->blockDate($nearby, '2027-01-06');

        $response = $this->submitBooking(['id' => '2027-01-06'], $requested);

        $response->assertUnprocessable();
        $this->assertStringContainsString('no nearby engineer is free', $response->json('message'));
    }

    public function test_engineer_dashboard_shows_days_without_saved_hours_as_unavailable(): void
    {
        [$engineer] = $this->twoGlasgowEngineers();
        EngineerSchedule::where('engineer_id', $engineer->id)->where('day_of_week', 3)->delete();
        Sanctum::actingAs(User::findOrFail($engineer->user_id));

        $response = $this->getJson('/api/engineer/schedule?days=84')->assertOk();

        $wednesday = collect($response->json('data.days'))->firstWhere('date', '2027-01-06');
        $this->assertTrue($wednesday['isUnavailable']);
        $this->assertTrue(collect($response->json('data.workingHours'))->firstWhere('day', 'Wednesday')['isUnavailable']);
        $this->assertNotContains('2027-01-06', collect($this->checkAvailability($engineer)->json('data.dates'))->pluck('id')->all());
    }

    /**
     * Leave exactly two engineers covering Glasgow, both free every day 08:00-18:00.
     *
     * @return array{Engineer, Engineer}
     */
    private function twoGlasgowEngineers(): array
    {
        Http::preventStrayRequests();
        Http::fake(['api.postcodes.io/postcodes/G402AA' => Http::response([
            'status' => 200,
            'result' => ['latitude' => 55.8498, 'longitude' => -4.2286],
        ])]);

        $engineers = Engineer::with('user')->take(2)->get();
        Engineer::whereNotIn('id', $engineers->pluck('id'))->update(['is_available' => false]);

        foreach ($engineers as $engineer) {
            $engineer->update(['covered_postcodes' => ['G'], 'is_available' => true]);
            foreach (range(0, 6) as $day) {
                EngineerSchedule::updateOrCreate(
                    ['engineer_id' => $engineer->id, 'day_of_week' => $day],
                    ['start_time' => '08:00', 'end_time' => '18:00', 'is_available' => true]
                );
            }
        }

        return [$engineers[0], $engineers[1]];
    }

    private function blockDate(Engineer $engineer, string $date): void
    {
        EngineerScheduleOverride::create([
            'engineer_id' => $engineer->id,
            'date' => $date,
            'is_available' => false,
            'start_time' => '08:00',
            'end_time' => '18:00',
        ]);
    }

    private function checkAvailability(Engineer $engineer): TestResponse
    {
        return $this->postJson('/api/booking/check-availability', [
            'postcode' => 'G40 2AA',
            'engineer_slug' => $engineer->slug,
        ]);
    }

    /**
     * Submit the same payload shape the booking wizard sends.
     *
     * @param  array<string, mixed>  $selectedDate
     */
    private function submitBooking(array $selectedDate, ?Engineer $engineer = null): TestResponse
    {
        return $this->postJson('/api/bookings', [
            'selectedServiceIds' => [Service::where('slug', 'motorhome-habitation-check')->firstOrFail()->slug],
            'selectedDateId' => $selectedDate['id'],
            'selectedDate' => $selectedDate,
            'selectedTimeSlot' => ['id' => 'morning', 'title' => 'Morning'],
            'customer' => ['fullName' => 'Test Customer', 'email' => 'customer@example.com', 'phone' => '07700900777'],
            'location' => ['addressLine1' => '4 Test Street', 'townCity' => 'Glasgow', 'postcode' => 'G40 2AA'],
            'vehicle' => ['vehicle_type' => 'motorhome', 'makeModel' => 'Swift Escape'],
            'assignedEngineer' => $engineer ? ['id' => $engineer->slug] : null,
            'isQrBooking' => $engineer !== null,
        ]);
    }

    private function paidQrBooking(Engineer $engineer): Booking
    {
        return Booking::create([
            'reference' => 'MCS-2026-QRTST',
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '07700900777',
            'customer_address' => '4 Test Street',
            'customer_postcode' => 'G40 2AA',
            'preferred_date' => '2027-01-06',
            'preferred_time_slot' => 'Morning (08:00 - 12:00)',
            'notes' => "[REF:eng={$engineer->id}:flyer=1]",
            'total_amount' => 260,
            'deposit_amount' => 260,
            'status' => 'confirmed',
            'payment_status' => 'authorized',
        ]);
    }
}
