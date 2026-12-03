<?php

namespace Tests\Feature\ClientRequirements;

use App\Mail\AdminJobExpiryAlertMail;
use App\Mail\EngineerJobDeclinedAdminMail;
use App\Mail\InspectionReportSharedMail;
use App\Mail\JobCompletedMail;
use App\Models\Booking;
use App\Models\Engineer;
use App\Models\EngineerSchedule;
use App\Models\EngineerScheduleOverride;
use App\Models\Job;
use App\Models\JobPhoto;
use App\Models\RepairProof;
use App\Models\RepairQuote;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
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

    public function test_engineer_booking_link_uses_frontend_url_not_admin_app_url(): void
    {
        config()->set('app.url', 'https://admin.mcsnetwork.co.uk');
        config()->set('services.frontend_url', 'https://mcsnetwork.co.uk');

        $engineer = Engineer::with('user')->firstOrFail();
        Sanctum::actingAs($engineer->user);

        $res = $this->getJson('/api/engineer/booking-link');
        $res->assertStatus(200);
        $res->assertJsonPath('data.slug', $engineer->slug);
        $res->assertJsonPath('data.full_url', "https://mcsnetwork.co.uk/book/{$engineer->slug}");
        $this->assertStringNotContainsString('admin.mcsnetwork.co.uk', (string) $res->json('data.full_url'));
    }

    public function test_repair_email_templates_use_configured_frontend_url_instead_of_localhost(): void
    {
        config()->set('services.frontend_url', 'https://mcsnetwork.co.uk');

        $engineer = Engineer::with('user')->firstOrFail();
        $booking = Booking::create([
            'reference' => 'MCS-REPAIR-URL-01',
            'customer_name' => 'Fiona MacLeod',
            'customer_email' => 'fiona@example.com',
            'customer_phone' => '07700900333',
            'customer_postcode' => 'G40 2AA',
            'customer_address' => '4 Rogart Street',
            'customer_city' => 'Glasgow',
            'preferred_date' => now()->addDays(4)->format('Y-m-d'),
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'total_amount' => 269,
        ]);
        $job = Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $engineer->id,
            'status' => 'accepted',
        ]);
        $quote = RepairQuote::create([
            'job_id' => $job->id,
            'engineer_id' => $engineer->id,
            'quote_reference' => 'Q-TEST-99',
            'token' => 'test-quote-token-99',
            'description' => 'Replace water pump',
            'parts_cost' => 100,
            'labour_cost' => 80,
            'total_amount' => 180,
            'engineer_earnings' => 140,
            'platform_fee' => 40,
            'status' => 'sent',
            'valid_until' => now()->addDays(14),
        ]);
        $proof = RepairProof::create([
            'job_id' => $job->id,
            'repair_quote_id' => $quote->id,
            'engineer_id' => $engineer->id,
            'video_url' => '/storage/repairs/proof.mp4',
            'status' => 'approved',
        ]);

        $views = [
            ['emails.repair-complete', ['job' => $job, 'proof' => $proof, 'reviewToken' => 'rev-tok-1'], 'https://mcsnetwork.co.uk/review/rev-tok-1'],
            ['emails.repair-payment-received', ['quote' => $quote], 'https://mcsnetwork.co.uk/quote/test-quote-token-99/invoice'],
            ['emails.repair-quote-changed', ['quote' => $quote, 'changeReason' => 'Updated parts'], 'https://mcsnetwork.co.uk/quote/test-quote-token-99'],
            ['emails.repair-quote-declined', ['quote' => $quote, 'declineReason' => 'Too expensive'], "https://mcsnetwork.co.uk/dashboard/jobs/{$job->id}/repair-quote"],
            ['emails.repair-quote-paid', ['quote' => $quote], "https://mcsnetwork.co.uk/dashboard/jobs/{$job->id}/book-repair"],
            ['emails.repair-quote-ready', ['quote' => $quote], 'https://mcsnetwork.co.uk/quote/test-quote-token-99'],
        ];

        foreach ($views as [$viewName, $data, $expectedUrl]) {
            $html = view($viewName, $data)->render();
            $this->assertStringContainsString($expectedUrl, $html, "Failed asserting {$viewName} contains {$expectedUrl}");
            $this->assertStringNotContainsString('http://localhost:3000', $html, "Unexpected localhost:3000 link in {$viewName}");
        }
    }

    public function test_inspection_emails_include_clickable_video_walkthrough_links(): void
    {
        $engineer = Engineer::with('user')->firstOrFail();
        $booking = Booking::create([
            'reference' => 'MCS-VID-EMAIL-01',
            'customer_name' => 'Graham Reid',
            'customer_email' => 'graham@example.com',
            'customer_phone' => '07700900444',
            'customer_postcode' => 'G40 2AA',
            'customer_address' => '4 Rogart Street',
            'customer_city' => 'Glasgow',
            'preferred_date' => now()->addDays(2)->format('Y-m-d'),
            'status' => 'completed',
            'payment_status' => 'paid',
            'total_amount' => 269,
        ]);
        $job = Job::create([
            'booking_id' => $booking->id,
            'engineer_id' => $engineer->id,
            'status' => 'completed',
        ]);
        JobPhoto::create([
            'job_id' => $job->id,
            'media_type' => 'video',
            'photo_url' => '/storage/inspections/walkthrough-1.mp4',
            'caption' => 'Full Habitation Video Walk-through',
        ]);

        $sharedHtml = (new InspectionReportSharedMail($job))->render();
        $completedHtml = (new JobCompletedMail($job))->render();

        $this->assertStringContainsString('walkthrough-1.mp4', $sharedHtml);
        $this->assertStringContainsString('Full Habitation Video Walk-through', $sharedHtml);
        $this->assertStringContainsString('walkthrough-1.mp4', $completedHtml);
        $this->assertStringContainsString('Full Habitation Video Walk-through', $completedHtml);
    }

    public function test_expire_pending_command_alerts_admin_for_expiring_holds_and_unaccepted_jobs(): void
    {
        Mail::fake();
        SiteSetting::set('admin_notification_email', 'ops@mcsnetwork.co.uk', 'notifications');

        $engineer = Engineer::with('user')->firstOrFail();

        // 1. Booking with Stripe hold > 6 days old
        $holdBooking = Booking::create([
            'reference' => 'MCS-HOLD-EXP-01',
            'customer_name' => 'Helen Stewart',
            'customer_email' => 'helen@example.com',
            'customer_phone' => '07700900555',
            'customer_postcode' => 'G40 2AA',
            'customer_address' => '4 Rogart Street',
            'customer_city' => 'Glasgow',
            'preferred_date' => now()->addDays(2)->format('Y-m-d'),
            'status' => 'assigned',
            'payment_status' => 'authorized',
            'total_amount' => 269,
        ]);
        Booking::where('id', $holdBooking->id)->update(['created_at' => now()->subDays(6)->subHours(2)]);

        // 2. Assigned job left unaccepted > 24h
        $staleBooking = Booking::create([
            'reference' => 'MCS-UNACC-01',
            'customer_name' => 'Ian Fraser',
            'customer_email' => 'ian@example.com',
            'customer_phone' => '07700900666',
            'customer_postcode' => 'G40 2AA',
            'customer_address' => '4 Rogart Street',
            'customer_city' => 'Glasgow',
            'preferred_date' => now()->addDays(3)->format('Y-m-d'),
            'status' => 'assigned',
            'payment_status' => 'paid',
            'total_amount' => 269,
        ]);
        $staleJob = Job::create([
            'booking_id' => $staleBooking->id,
            'engineer_id' => $engineer->id,
            'status' => 'new',
        ]);
        Job::where('id', $staleJob->id)->update(['created_at' => now()->subHours(26)]);

        Artisan::call('bookings:expire-pending');

        Mail::assertSent(AdminJobExpiryAlertMail::class, 2);
        Mail::assertSent(AdminJobExpiryAlertMail::class, function (AdminJobExpiryAlertMail $mail) use ($holdBooking) {
            return $mail->hasTo('ops@mcsnetwork.co.uk')
                && $mail->alertType === 'payment_hold_expiring'
                && $mail->booking->id === $holdBooking->id;
        });
        Mail::assertSent(AdminJobExpiryAlertMail::class, function (AdminJobExpiryAlertMail $mail) use ($staleJob) {
            return $mail->hasTo('ops@mcsnetwork.co.uk')
                && $mail->alertType === 'unaccepted_job'
                && $mail->job?->id === $staleJob->id;
        });

        // Running again immediately must NOT duplicate emails within 24h window
        Artisan::call('bookings:expire-pending');
        Mail::assertSent(AdminJobExpiryAlertMail::class, 2);
    }

    public function test_global_footer_filters_out_inactive_services_and_keeps_active_ones(): void
    {
        \App\Models\Service::whereIn('slug', ['electrical-checks', 'water-damp-checks', 'repairs'])
            ->update(['is_active' => false]);

        Cache::flush();

        $response = $this->getJson('/api/content/global');
        $response->assertStatus(200);

        $hrefs = collect($response->json('data.footer.servicesLinks.links'))->pluck('href')->all();

        $this->assertContains('/services#motorhome-habitation-check', $hrefs);
        $this->assertContains('/services#caravan-servicing', $hrefs);
        $this->assertContains('/services#twin-axle-caravan-servicing', $hrefs);
        $this->assertContains('/services#gas-safety-checks', $hrefs);
        $this->assertNotContains('/services#electrical-checks', $hrefs);
        $this->assertNotContains('/services#water-damp-checks', $hrefs);
        $this->assertNotContains('/services#repairs', $hrefs);
    }
}
