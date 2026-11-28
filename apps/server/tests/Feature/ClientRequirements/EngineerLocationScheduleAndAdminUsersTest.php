<?php

namespace Tests\Feature\ClientRequirements;

use App\Models\Engineer;
use App\Models\EngineerApplication;
use App\Models\EngineerSchedule;
use App\Models\EngineerScheduleOverride;
use App\Models\User;
use App\Services\AvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EngineerLocationScheduleAndAdminUsersTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected Engineer $engineer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Cache::flush();

        $this->adminUser = User::where('role', 'super_admin')->firstOrFail();
        $this->engineer = Engineer::with('user')->firstOrFail();
    }

    public function test_admin_can_update_engineer_location_and_auto_geocode_coordinates(): void
    {
        Http::fake([
            'api.postcodes.io/postcodes/G402AA' => Http::response([
                'status' => 200,
                'result' => [
                    'postcode' => 'G40 2AA',
                    'latitude' => 55.8498,
                    'longitude' => -4.2286,
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->adminUser, 'web')
            ->from(route('admin.engineers.show', $this->engineer->id))
            ->post(route('admin.engineers.location', $this->engineer->id), [
                'postcode' => 'g40 2aa',
                'service_area' => 'Glasgow & Central Belt',
                'service_radius_miles' => 45,
            ]);

        $response->assertRedirect(route('admin.engineers.show', $this->engineer->id));
        $response->assertSessionHas('success');

        $this->engineer->refresh();
        $this->assertSame('G40 2AA', $this->engineer->postcode);
        $this->assertSame('Glasgow & Central Belt', $this->engineer->service_area);
        $this->assertSame(45, (int) $this->engineer->service_radius_miles);
        $this->assertEqualsWithDelta(55.8498, (float) $this->engineer->latitude, 0.001);
        $this->assertEqualsWithDelta(-4.2286, (float) $this->engineer->longitude, 0.001);

        // Verify detail page renders location editor and QR download link
        $detail = $this->actingAs($this->adminUser, 'web')
            ->get(route('admin.engineers.show', $this->engineer->id));
        $detail->assertStatus(200);
        $detail->assertSee('Save Location');
        $detail->assertSee('Download QR Code PNG');
        $detail->assertSee('/book/' . $this->engineer->slug);
    }

    public function test_approving_engineer_application_geocodes_postcode_and_creates_qr_slug(): void
    {
        Mail::fake();

        Http::fake([
            'api.postcodes.io/postcodes/EH11YZ' => Http::response([
                'status' => 200,
                'result' => [
                    'postcode' => 'EH1 1YZ',
                    'latitude' => 55.9533,
                    'longitude' => -3.1883,
                ],
            ], 200),
        ]);

        $application = EngineerApplication::create([
            'name' => 'Duncan Campbell',
            'email' => 'duncan.campbell@example.com',
            'phone' => '07700900888',
            'postcode' => 'EH1 1YZ',
            'service_area' => 'Edinburgh & Lothians',
            'radius_miles' => 40,
            'experience_years' => 8,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser, 'web')
            ->post(route('admin.applications.approve', $application->id));

        $response->assertSessionHas('success');

        $user = User::where('email', 'duncan.campbell@example.com')->firstOrFail();
        $newEngineer = Engineer::where('user_id', $user->id)->firstOrFail();

        $this->assertSame('duncan-campbell', $newEngineer->slug);
        $this->assertSame('EH1 1YZ', $newEngineer->postcode);
        $this->assertEqualsWithDelta(55.9533, (float) $newEngineer->latitude, 0.001);
        $this->assertEqualsWithDelta(-3.1883, (float) $newEngineer->longitude, 0.001);
    }

    public function test_engineer_profile_postcode_update_auto_geocodes_coordinates(): void
    {
        Sanctum::actingAs($this->engineer->user);

        Http::fake([
            'api.postcodes.io/postcodes/AB101XG' => Http::response([
                'status' => 200,
                'result' => [
                    'postcode' => 'AB10 1XG',
                    'latitude' => 57.1497,
                    'longitude' => -2.0943,
                ],
            ], 200),
        ]);

        $response = $this->putJson('/api/engineer/profile', [
            'postcode' => 'AB10 1XG',
            'service_area' => 'Aberdeen & Shire',
            'service_radius_miles' => 50,
        ]);

        $response->assertStatus(200);

        $this->engineer->refresh();
        $this->assertSame('AB10 1XG', $this->engineer->postcode);
        $this->assertEqualsWithDelta(57.1497, (float) $this->engineer->latitude, 0.001);
        $this->assertEqualsWithDelta(-2.0943, (float) $this->engineer->longitude, 0.001);
    }

    public function test_engineer_can_create_and_delete_date_specific_schedule_overrides_and_availability_respects_them(): void
    {
        Sanctum::actingAs($this->engineer->user);

        // Pick a future weekday (Monday-Friday) within booking window
        $targetDate = Carbon::today()->addDays(7);
        while ($targetDate->isWeekend()) {
            $targetDate->addDay();
        }
        $dateStr = $targetDate->format('Y-m-d');

        // Ensure engineer is normally available on that day of week
        EngineerSchedule::updateOrCreate(
            ['engineer_id' => $this->engineer->id, 'day_of_week' => $targetDate->dayOfWeek],
            ['start_time' => '08:00', 'end_time' => '18:00', 'is_available' => true]
        );

        // 1. Mark that specific date unavailable via API
        $putRes = $this->putJson('/api/engineer/schedule/date', [
            'date' => $dateStr,
            'is_available' => false,
            'start_time' => '08:00',
            'end_time' => '18:00',
        ]);
        $putRes->assertStatus(200);

        $this->assertDatabaseHas('engineer_schedule_overrides', [
            'engineer_id' => $this->engineer->id,
            'is_available' => false,
        ]);

        // Isolate this engineer as the only available engineer in Glasgow to verify AvailabilityService honors override
        Engineer::where('id', '!=', $this->engineer->id)->update(['is_available' => false]);
        $this->engineer->update([
            'is_available' => true,
            'postcode' => 'G40 2AA',
            'latitude' => 55.8498,
            'longitude' => -4.2286,
            'service_radius_miles' => 30,
        ]);

        Http::fake([
            'api.postcodes.io/postcodes/G402AA' => Http::response([
                'status' => 200,
                'result' => ['latitude' => 55.8498, 'longitude' => -4.2286],
            ], 200),
        ]);

        $availability = app(AvailabilityService::class)->getAvailableSlots('G40 2AA');
        $availableDates = collect($availability['slots'])->pluck('date')->all();
        $this->assertNotContains($dateStr, $availableDates, 'Date blocked by override must not appear in available slots');

        // 2. Delete the date override -> reverts to weekly template
        $delRes = $this->deleteJson("/api/engineer/schedule/date/{$dateStr}");
        $delRes->assertStatus(200);
        $this->assertSame(0, EngineerScheduleOverride::where('engineer_id', $this->engineer->id)->count());

        $availabilityAfter = app(AvailabilityService::class)->getAvailableSlots('G40 2AA');
        $availableDatesAfter = collect($availabilityAfter['slots'])->pluck('date')->all();
        $this->assertContains($dateStr, $availableDatesAfter, 'Date should become available again after deleting override');
    }

    public function test_admin_users_management_lists_creates_toggles_and_deletes_admins_and_protects_self(): void
    {
        // 1. Index shows seeded super_admin accounts
        $index = $this->actingAs($this->adminUser, 'web')->get(route('admin.users.index'));
        $index->assertStatus(200);
        $index->assertSee($this->adminUser->email);

        // 2. Create a new super_admin account
        $create = $this->actingAs($this->adminUser, 'web')
            ->post(route('admin.users.store'), [
                'name' => 'Brian Head Engineer',
                'email' => 'brian.admin@mcsnetwork.co.uk',
                'role' => 'super_admin',
                'password' => 'SecurePass123!',
                'password_confirmation' => 'SecurePass123!',
            ]);
        $create->assertSessionHas('success');

        $newAdmin = User::where('email', 'brian.admin@mcsnetwork.co.uk')->firstOrFail();
        $this->assertSame('super_admin', $newAdmin->role);
        $this->assertTrue($newAdmin->isAdmin(), 'Created super_admin must pass User::isAdmin() check');

        // 3. Cannot deactivate or delete self
        $this->actingAs($this->adminUser, 'web')
            ->post(route('admin.users.toggle', $this->adminUser->id))
            ->assertSessionHas('error');
        $this->actingAs($this->adminUser, 'web')
            ->delete(route('admin.users.destroy', $this->adminUser->id))
            ->assertSessionHas('error');

        // 4. Can toggle active status of the newly created admin
        $this->actingAs($this->adminUser, 'web')
            ->post(route('admin.users.toggle', $newAdmin->id))
            ->assertSessionHas('success');
        $this->assertFalse((bool) $newAdmin->fresh()->is_active);

        // 5. Can delete the newly created admin
        $this->actingAs($this->adminUser, 'web')
            ->delete(route('admin.users.destroy', $newAdmin->id))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $newAdmin->id]);
    }
}
