<?php

namespace Tests\Feature\ClientRequirements;

use App\Mail\EngineerJobDeclinedAdminMail;
use App\Models\Booking;
use App\Models\Engineer;
use App\Models\EngineerSchedule;
use App\Models\EngineerScheduleOverride;
use App\Models\Job;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LaunchReadinessFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Cache::flush();
    }

    public function test_engineer_declining_job_sends_email_notification_to_admin(): void
    {
        Mail::fake();
        SiteSetting::set('admin_notification_email', 'info@mcsnetwork.co.uk', 'notifications');
        SiteSetting::set('contact_phone', '0330 127 6009', 'general');
        SiteSetting::set('company_registered_country', 'Scotland', 'general');

        $engineer = Engineer::with('user')->firstOrFail();
        $booking = Booking::firstOrFail();

        $job = Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $engineer->id,
            'status' => 'new',
        ]);

        Sanctum::actingAs($engineer->user);

        $response = $this->postJson("/api/engineer/jobs/{$job->id}/decline", [
            'reason' => 'Van in garage for MOT',
        ]);

        $response->assertStatus(200);
        $this->assertSame('declined', $job->fresh()->status);

        Mail::assertSent(EngineerJobDeclinedAdminMail::class, function (EngineerJobDeclinedAdminMail $mail) use ($booking) {
            $html = $mail->render();
            return $mail->hasTo('info@mcsnetwork.co.uk')
                && str_contains($html, $booking->reference)
                && str_contains($html, 'Van in garage for MOT')
                && str_contains($html, 'Registered in Scotland')
                && !str_contains($html, '0333 123 4567');
        });
    }

    public function test_global_content_api_exposes_admin_configurable_facebook_and_instagram_links(): void
    {
        $response = $this->getJson('/api/content/global');
        $response->assertStatus(200);
        $this->assertSame(
            'https://www.facebook.com/mcsnetworkuk',
            $response->json('data.footer.socialLinks.facebook')
        );
        $this->assertStringContainsString(
            'instagram.com/mcsnetworkuk',
            (string) $response->json('data.footer.socialLinks.instagram')
        );

        // Updating via Admin Settings immediately updates /api/content/global
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $this->actingAs($admin, 'web')->post(route('admin.settings.update'), [
            'social_facebook_url' => 'https://www.facebook.com/mcsnetworkscotland',
            'social_instagram_url' => 'https://www.instagram.com/mcsnetworkscotland',
        ])->assertRedirect(route('admin.settings', ['tab' => 'general']));

        Cache::flush();

        $updated = $this->getJson('/api/content/global');
        $updated->assertStatus(200);
        $this->assertSame(
            'https://www.facebook.com/mcsnetworkscotland',
            $updated->json('data.footer.socialLinks.facebook')
        );
        $this->assertSame(
            'https://www.instagram.com/mcsnetworkscotland',
            $updated->json('data.footer.socialLinks.instagram')
        );
    }

    public function test_strict_coverage_mode_blocks_uncovered_postcodes_like_bristol(): void
    {
        // Put all engineers in Glasgow so Bristol (BS1 4PB) is out of radius
        Engineer::query()->update([
            'postcode' => 'G40 2AA',
            'latitude' => 55.8498,
            'longitude' => -4.2286,
            'service_radius_miles' => 35,
            'is_available' => true,
        ]);

        Http::fake([
            'api.postcodes.io/postcodes/BS14PB' => Http::response([
                'status' => 200,
                'result' => [
                    'postcode' => 'BS1 4PB',
                    'latitude' => 51.4545,
                    'longitude' => -2.5879,
                ],
            ], 200),
        ]);

        // 1. Strict Scotland launch mode: uncovered Bristol postcode MUST be rejected (404)
        SiteSetting::set('allow_nationwide_fallback', 'false', 'booking');
        $blocked = $this->postJson('/api/booking/check-availability', ['postcode' => 'BS1 4PB']);
        $blocked->assertStatus(404);
        $this->assertStringContainsString('BS1 4PB', (string) $blocked->json('message'));

        // 2. Nationwide fallback enabled: Bristol postcode succeeds with nationwide dispatch
        SiteSetting::set('allow_nationwide_fallback', 'true', 'booking');
        $allowed = $this->postJson('/api/booking/check-availability', ['postcode' => 'BS1 4PB']);
        $allowed->assertStatus(200);
        $this->assertTrue((bool) $allowed->json('data.covered'));
        $this->assertTrue((bool) $allowed->json('data.is_nationwide_dispatch'));
    }

    public function test_qr_booking_availability_scopes_calendar_to_referred_engineer_diary(): void
    {
        $engineers = Engineer::with('user')->take(2)->get();
        $this->assertGreaterThanOrEqual(2, $engineers->count());

        [$engA, $engB] = [$engineers[0], $engineers[1]];

        // Both engineers cover G40 2AA
        foreach ([$engA, $engB] as $eng) {
            $eng->update([
                'postcode' => 'G40 2AA',
                'latitude' => 55.8498,
                'longitude' => -4.2286,
                'service_radius_miles' => 40,
                'is_available' => true,
            ]);
            for ($d = 1; $d <= 5; $d++) {
                EngineerSchedule::updateOrCreate(
                    ['engineer_id' => $eng->id, 'day_of_week' => $d],
                    ['start_time' => '08:00', 'end_time' => '18:00', 'is_available' => true]
                );
            }
        }

        $targetDate = Carbon::today()->addDays(6);
        while ($targetDate->isWeekend()) {
            $targetDate->addDay();
        }
        $dateStr = $targetDate->format('Y-m-d');

        // Engineer A blocks that specific date; Engineer B remains available
        EngineerScheduleOverride::updateOrCreate(
            ['engineer_id' => $engA->id, 'date' => $dateStr],
            ['is_available' => false, 'start_time' => '08:00', 'end_time' => '18:00']
        );

        Http::fake([
            'api.postcodes.io/postcodes/G402AA' => Http::response([
                'status' => 200,
                'result' => ['latitude' => 55.8498, 'longitude' => -4.2286],
            ], 200),
        ]);

        // Without engineer_slug -> date IS available (because Engineer B is free)
        $general = $this->postJson('/api/booking/check-availability', ['postcode' => 'G40 2AA']);
        $general->assertStatus(200);
        $this->assertContains($dateStr, collect($general->json('data.slots'))->pluck('date')->all());

        // With engineer_slug = Engineer A -> date is NOT available (strictly Engineer A's diary!)
        $qrScoped = $this->postJson('/api/booking/check-availability', [
            'postcode' => 'G40 2AA',
            'engineer_slug' => $engA->slug,
        ]);
        $qrScoped->assertStatus(200);
        $this->assertNotContains($dateStr, collect($qrScoped->json('data.slots'))->pluck('date')->all());
    }
}
