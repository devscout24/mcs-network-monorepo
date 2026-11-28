<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Booking;
use App\Models\Earning;
use App\Models\Engineer;
use App\Models\EngineerApplication;
use App\Models\Job;
use App\Models\PayoutRequest;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class AuditAllApiEndpointsCommand extends Command
{
    protected $signature = 'api:audit';
    protected $description = 'Comprehensive 360-degree audit of all MCS Network API endpoints';

    protected array $results = [];

    public function handle(): int
    {
        $this->info("================================================================================");
        $this->info("   MCS NETWORK — COMPREHENSIVE 360° API ENDPOINT AUDIT & VERIFICATION");
        $this->info("================================================================================");
        $this->line("");

        // Seed if empty
        if (User::count() === 0 || Engineer::count() === 0) {
            $this->call('db:seed');
        }

        $adminUser = User::where('role', 'super_admin')->firstOrFail();
        $adminToken = $adminUser->createToken('audit-admin', ['role:admin'])->plainTextToken;

        $engineer = Engineer::with('user')->firstOrFail();
        $engineerUser = $engineer->user;
        $engineerToken = $engineerUser->createToken('audit-engineer', ['role:engineer'])->plainTextToken;

        // 1. Health & Specs
        $this->comment("1. Checking Health & Documentation Endpoints...");
        $this->runTest('GET', '/api/health', 'Health Check');
        $this->runTest('GET', '/api/health-check', 'Health Check Alias');
        $this->runTest('GET', '/api/docs.json', 'Swagger API Spec JSON');

        // 2. Public Catalog & Content
        $this->comment("2. Checking Public Catalog & CMS Endpoints...");
        $this->runTest('GET', '/api/services', 'Public Services Catalog');
        $this->runTest('GET', '/api/services/motorhome-habitation-check', 'Single Service Detail with Checklists');
        $this->runTest('GET', '/api/news', 'Public News Articles List');
        $this->runTest('GET', '/api/news/categories', 'Public Article Categories');
        $this->runTest('GET', '/api/news/featured', 'Public Featured Articles');
        $sampleArticle = Article::where('is_published', true)->first();
        if ($sampleArticle) {
            $this->runTest('GET', '/api/news/' . $sampleArticle->slug, 'Single Article Detail');
        }

        // 3. Public Forms & Review
        $this->comment("3. Checking Public Interaction & Inquiries...");
        $this->runTest('POST', '/api/contact', 'Contact Form Submission', [
            'fullName' => 'Auditor Test',
            'email' => 'audit_' . Str::random(5) . '@example.com',
            'phone' => '07700 900999',
            'message' => 'Automated API audit inquiry message.',
        ]);
        $this->runTest('POST', '/api/newsletter/subscribe', 'Newsletter Subscription', [
            'email' => 'subscriber_' . Str::random(6) . '@example.com',
        ]);
        $this->runTest('POST', '/api/engineers/apply', 'Engineer Partnership Application', [
            'fullName' => 'Alex Audit Engineer',
            'email' => 'alex_audit_' . Str::random(5) . '@example.com',
            'phone' => '07700 900333',
            'location' => 'LS1 4DY',
            'message' => 'Certified caravan technician applying via audit.',
        ]);
        $this->runTest('GET', '/api/engineers/tom-mitchell', 'Engineer Booking Profile (/api/engineers/{slug})');
        $this->runTest('GET', '/api/engineers/tom-mitchell/public-profile', 'Engineer Public Profile (/api/engineers/{slug}/public-profile)');

        // 4. Booking Flow & Availability Engine
        $this->comment("4. Checking Booking Engine & Availability Endpoints...");
        $this->runTest('POST', '/api/booking/check-availability', 'Availability Check (/api/booking/check-availability)', [
            'location' => ['postcode' => 'LS1 1AA'],
            'selectedServiceIds' => ['motorhome-habitation-check'],
        ]);
        $this->runTest('POST', '/api/check-availability', 'Availability Check Alias (/api/check-availability)', [
            'postcode' => 'LS1 1AA',
        ]);
        $this->runTest('POST', '/api/bookings/check-availability', 'Availability Check Plural Alias (/api/bookings/check-availability)', [
            'postcode' => 'LS1 1AA',
        ]);

        $createdBookingRef = null;
        $bookingRes = $this->runTest('POST', '/api/bookings', 'Create Booking Draft with Stripe Payment Intent', [
            'selectedServiceIds' => ['motorhome-habitation-check'],
            'customer' => [
                'fullName' => 'David Audit',
                'email' => 'david.audit@example.com',
                'phone' => '07700 900777',
            ],
            'location' => [
                'addressLine1' => '10 Innovation Way',
                'townCity' => 'Leeds',
                'postcode' => 'LS1 2AB',
            ],
            'vehicle' => [
                'makeModel' => 'Swift Kon-Tiki',
                'registration' => 'YK74 AUD',
            ],
            'selectedDateId' => 'date-1',
            'selectedTimeSlotId' => 'morning',
            'assignedEngineer' => ['slug' => 'tom-mitchell'],
        ]);

        if (isset($bookingRes['data']['booking']['reference'])) {
            $createdBookingRef = $bookingRes['data']['booking']['reference'];
            $this->runTest('GET', '/api/bookings/' . $createdBookingRef, 'Retrieve Booking by Reference Code');
            $this->runTest('POST', '/api/booking/confirm', 'Confirm Booking Payment Intent', [
                'booking_reference' => $createdBookingRef,
                'payment_intent_id' => 'pi_audit_mock_' . Str::random(10),
            ]);
        }

        // 5. Engineer Authentication Endpoints
        $this->comment("5. Checking Engineer Authentication & Aliases...");
        $this->runTest('POST', '/api/auth/engineer/login', 'Engineer Login Canonical (/api/auth/engineer/login)', [
            'email' => $engineerUser->email,
            'password' => 'Password123!',
        ]);
        $this->runTest('POST', '/api/engineers/login', 'Engineer Login Alias (/api/engineers/login)', [
            'email' => $engineerUser->email,
            'password' => 'Password123!',
        ]);
        $this->runTest('POST', '/api/login', 'Engineer Login Top-Level (/api/login)', [
            'email' => $engineerUser->email,
            'password' => 'Password123!',
        ]);
        $this->runTest('GET', '/api/auth/engineer/me', 'Authenticated Engineer Self-Inspection (/api/auth/engineer/me)', [], $engineerToken);
        $this->runTest('POST', '/api/auth/engineer/forgot-password', 'Engineer Forgot Password Dispatch', [
            'email' => $engineerUser->email,
        ]);

        // 6. Engineer Protected Operations & Job Lifecycle
        $this->comment("6. Checking Authenticated Engineer Portal Operations...");
        $this->runTest('GET', '/api/engineer/dashboard', 'Engineer Dashboard Summary & Upcoming Jobs', [], $engineerToken);
        $this->runTest('GET', '/api/engineer/jobs', 'Engineer Jobs Roster with Status Filter', [], $engineerToken);

        // Create dedicated test jobs for lifecycle
        $auditBooking = Booking::first();
        $lifecycleJob = Job::create([
            'booking_id' => $auditBooking->id,
            'engineer_id' => $engineer->id,
            'status' => 'new',
        ]);
        $declineJob = Job::create([
            'booking_id' => $auditBooking->id,
            'engineer_id' => $engineer->id,
            'status' => 'new',
        ]);

        $this->runTest('GET', '/api/engineer/jobs/' . $lifecycleJob->id, 'Engineer Job Detail & Vehicle Info', [], $engineerToken);
        $this->runTest('POST', '/api/engineer/jobs/' . $lifecycleJob->id . '/accept', 'Job Lifecycle: Accept Job Offer', [], $engineerToken);
        $this->runTest('POST', '/api/engineer/jobs/' . $lifecycleJob->id . '/start', 'Job Lifecycle: Mark En-Route / Start', [], $engineerToken);
        $this->runTest('GET', '/api/engineer/jobs/' . $lifecycleJob->id . '/inspection', 'Job Inspection: Retrieve Form Dossier', [], $engineerToken);
        $sampleItem = \App\Models\InspectionItem::first();
        if ($sampleItem) {
            $this->runTest('POST', '/api/engineer/jobs/' . $lifecycleJob->id . '/inspection/checklist', 'Job Inspection: Save Digital Checklist Responses', [
                'items' => [
                    ['inspection_item_id' => $sampleItem->id, 'status' => 'pass', 'notes' => 'Inspected and verified.'],
                ],
            ], $engineerToken);
        }

        $fakePhoto = UploadedFile::fake()->image('inspection_proof.jpg', 640, 480);
        $this->runTest('POST', '/api/engineer/jobs/' . $lifecycleJob->id . '/photos', 'Job Lifecycle: Upload Evidence Photo', [
            'caption' => 'Pre-service condition audit',
        ], $engineerToken, ['photo' => $fakePhoto]);

        $delPhoto = UploadedFile::fake()->image('delete_test.jpg', 640, 480);
        $delPhotoRes = $this->runTest('POST', '/api/engineer/jobs/' . $lifecycleJob->id . '/photos', 'Job Lifecycle: Upload Photo To Delete', [
            'caption' => 'Temporary test photo',
        ], $engineerToken, ['photo' => $delPhoto]);

        if (isset($delPhotoRes['data']['id'])) {
            $this->runTest('DELETE', '/api/engineer/jobs/' . $lifecycleJob->id . '/photos/' . $delPhotoRes['data']['id'], 'Job Lifecycle: Delete Photo', [], $engineerToken);
        }

        // Satisfy inspection submit gate requirements so job complete sign-off succeeds
        $lifecycleInspection = \App\Models\JobInspection::where('job_id', $lifecycleJob->id)->first();
        if ($lifecycleInspection) {
            foreach ($lifecycleInspection->responses as $r) {
                $r->update(['status' => str_contains(strtolower($r->item_name), 'frost') ? 'no' : 'pass']);
            }
            $lifecycleInspection->update([
                'safety_dates' => ['smoke' => '05/2028', 'co' => '11/2027', 'ext' => '01/2029'],
                'test_readings' => ['bat' => '12.8V', 'rcd1' => '22ms', 'rcd5' => '14ms', 'earth' => '0.04', 'cont' => '0.02', 'chg' => '14.2V', 'hose' => '2026', 'reg' => '2024'],
                'eicr' => 'no',
                'handover_checks' => [0 => true, 1 => true, 2 => true, 3 => true, 4 => true, 5 => true, 6 => true, 7 => 'N/A', 8 => true, 9 => true, 10 => true, 11 => true],
                'torque' => ['torque' => '110Nm', 'tsig' => 'TM', 'tname' => 'Tom Mitchell', 'tsig2' => 'N/A', 'tname2' => 'N/A'],
                'tyres' => ['age_0' => '2023', 'psi_0' => '42', 'mm_0' => '6.5', 'not_fitted_1' => '1', 'age_2' => '2023', 'psi_2' => '42', 'mm_2' => '6.2', 'not_fitted_3' => '1', 'not_fitted_4' => '1'],
            ]);
            $lifecycleInspection->signatures()->updateOrCreate(
                ['role' => 'engineer'],
                ['signature_path' => 'signatures/engineer_audit.png', 'signed_by_name' => 'Tom Mitchell', 'signed_at' => now()]
            );
            $lifecycleInspection->signatures()->updateOrCreate(
                ['role' => 'customer'],
                ['signature_path' => 'signatures/customer_audit.png', 'signed_by_name' => 'Robert Client', 'signed_at' => now()]
            );
        }

        $this->runTest('POST', '/api/engineer/jobs/' . $lifecycleJob->id . '/complete', 'Job Lifecycle: Complete Job Sign-off', [
            'engineer_notes' => 'All systems verified and working flawlessly.',
        ], $engineerToken);

        $this->runTest('POST', '/api/engineer/jobs/' . $declineJob->id . '/decline', 'Job Lifecycle: Decline / Pass-Back Job', [
            'reason' => 'Schedule conflict',
        ], $engineerToken);

        $this->runTest('GET', '/api/engineer/schedule', 'Engineer 7-Day Schedule with Job Calendar', [], $engineerToken);
        $this->runTest('PUT', '/api/engineer/schedule', 'Update Working Hours & Slot Availability', [
            'day_of_week' => 1,
            'is_available' => true,
            'start_time' => '08:00',
            'end_time' => '17:00',
        ], $engineerToken);
        $this->runTest('PUT', '/api/engineer/availability', 'Toggle Live Availability Switch', [
            'is_available' => true,
        ], $engineerToken);

        // Seed available earning so payout test succeeds
        Earning::create([
            'engineer_id' => $engineer->id,
            'job_id' => $lifecycleJob->id,
            'gross_amount' => 195.00,
            'platform_fee' => 29.25,
            'net_amount' => 165.75,
            'status' => 'available',
        ]);

        $this->runTest('GET', '/api/engineer/earnings', 'Engineer Earnings Metrics (this_week, this_month, lifetime)', [], $engineerToken);
        $this->runTest('GET', '/api/engineer/payment-methods', 'List Saved Bank Accounts', [], $engineerToken);
        $pmRes = $this->runTest('POST', '/api/engineer/payment-methods', 'Add Payout Bank Account', [
            'bank_name' => 'Barclays Bank UK',
            'account_holder_name' => $engineerUser->name,
            'account_number' => '12345678',
            'sort_code' => '20-45-78',
            'is_default' => true,
        ], $engineerToken);

        $this->runTest('GET', '/api/engineer/payouts', 'Engineer Payout History', [], $engineerToken);
        $this->runTest('POST', '/api/engineer/payouts/request', 'Submit Payout Request', [
            'amount' => 50.00,
            'notes' => 'Weekly settlement request',
        ], $engineerToken);

        if (isset($pmRes['data']['id'])) {
            $this->runTest('DELETE', '/api/engineer/payment-methods/' . $pmRes['data']['id'], 'Delete Payout Bank Account', [], $engineerToken);
        }

        $this->runTest('GET', '/api/engineer/profile', 'Engineer Profile Info', [], $engineerToken);
        $this->runTest('PUT', '/api/engineer/profile', 'Update Bio & Service Radius', [
            'bio' => 'Professional mobile motorhome technician with certified Gas Safe credentials.',
            'service_radius_miles' => 35,
            'phone' => '07700 900555',
        ], $engineerToken);
        $this->runTest('GET', '/api/engineer/booking-link', 'Engineer Direct Booking Link & QR Payload', [], $engineerToken);

        // 7. Super Admin Authentication & Operations
        $this->comment("7. Checking Super Admin Authentication & Protected Operations...");
        $this->runTest('POST', '/api/auth/admin/login', 'Admin Login Canonical', [
            'email' => $adminUser->email,
            'password' => 'Password123!',
        ]);
        $this->runTest('GET', '/api/auth/admin/me', 'Admin Profile Self-Inspection', [], $adminToken);
        $this->runTest('GET', '/api/admin/overview', 'Super Admin Overview & Financial KPIs', [], $adminToken);
        $this->runTest('GET', '/api/admin/bookings', 'Admin Bookings Management Roster', [], $adminToken);

        $sampleBooking = Booking::first();
        if ($sampleBooking) {
            $this->runTest('GET', '/api/admin/bookings/' . $sampleBooking->id, 'Admin Booking Detail & Vehicle Inspection', [], $adminToken);
            $this->runTest('PUT', '/api/admin/bookings/' . $sampleBooking->id . '/assign-engineer', 'Admin Assign / Dispatch Certified Engineer', [
                'engineer_id' => $engineer->id,
            ], $adminToken);
        }

        $this->runTest('GET', '/api/admin/engineers', 'Admin Engineers Roster', [], $adminToken);
        $this->runTest('GET', '/api/admin/engineers/' . $engineer->id, 'Admin Engineer Detail & Payouts', [], $adminToken);
        $this->runTest('PUT', '/api/admin/engineers/' . $engineer->id . '/status', 'Admin Toggle Engineer Active/Suspended', [
            'is_active' => true,
        ], $adminToken);

        $this->runTest('GET', '/api/admin/applications', 'Admin Applications Queue', [], $adminToken);
        $sampleApp = EngineerApplication::first();
        if ($sampleApp) {
            $this->runTest('GET', '/api/admin/applications/' . $sampleApp->id, 'Admin Application Review Detail', [], $adminToken);
        }

        $this->runTest('GET', '/api/admin/services', 'Admin Services Catalog', [], $adminToken);
        $sampleSvc = Service::first();
        if ($sampleSvc) {
            $this->runTest('GET', '/api/admin/services/' . $sampleSvc->id, 'Admin Service Detail', [], $adminToken);
            $this->runTest('PUT', '/api/admin/services/' . $sampleSvc->id, 'Admin Update Service Pricing & Duration', [
                'name' => $sampleSvc->name,
                'price_from' => $sampleSvc->price_from,
                'duration_minutes' => $sampleSvc->duration_minutes,
                'description' => $sampleSvc->description,
                'is_active' => true,
            ], $adminToken);
        }

        $this->runTest('GET', '/api/admin/categories', 'Admin Article Categories', [], $adminToken);
        $catRes = $this->runTest('POST', '/api/admin/categories', 'Admin Create Article Category', [
            'name' => 'Audit Category ' . Str::random(4),
            'description' => 'Category created during automated audit.',
        ], $adminToken);
        if (isset($catRes['data']['id'])) {
            $this->runTest('PUT', '/api/admin/categories/' . $catRes['data']['id'], 'Admin Update Category', [
                'name' => 'Updated Audit Category',
            ], $adminToken);
            $this->runTest('DELETE', '/api/admin/categories/' . $catRes['data']['id'], 'Admin Delete Category', [], $adminToken);
        }

        $this->runTest('GET', '/api/admin/articles', 'Admin Articles List', [], $adminToken);
        if ($sampleArticle) {
            $this->runTest('GET', '/api/admin/articles/' . $sampleArticle->id, 'Admin Article Detail', [], $adminToken);
            $this->runTest('POST', '/api/admin/articles/' . $sampleArticle->id . '/toggle-featured', 'Admin Toggle Article Featured', [], $adminToken);
            $this->runTest('POST', '/api/admin/articles/' . $sampleArticle->id . '/toggle-publish', 'Admin Toggle Article Publish', [], $adminToken);
        }

        $this->runTest('GET', '/api/admin/jobs', 'Admin Jobs List', [], $adminToken);
        $this->runTest('GET', '/api/admin/jobs/' . $lifecycleJob->id, 'Admin Job Detail Inspection', [], $adminToken);
        $this->runTest('PUT', '/api/admin/jobs/' . $lifecycleJob->id, 'Admin Job Update Notes', [
            'admin_notes' => 'Audited by system check.',
        ], $adminToken);

        $this->runTest('GET', '/api/admin/reviews', 'Admin Customer Reviews Moderation List', [], $adminToken);
        $sampleReview = Review::first();
        if ($sampleReview) {
            $this->runTest('POST', '/api/admin/reviews/' . $sampleReview->id . '/toggle-publish', 'Admin Toggle Review Published', [], $adminToken);
        }

        $this->runTest('GET', '/api/admin/payouts', 'Admin Payouts Queue', [], $adminToken);
        $samplePayout = PayoutRequest::first();
        if ($samplePayout) {
            $this->runTest('GET', '/api/admin/payouts/' . $samplePayout->id, 'Admin Payout Request Detail', [], $adminToken);
        }

        $this->runTest('GET', '/api/admin/contacts', 'Admin Contact Inquiries', [], $adminToken);
        $this->runTest('GET', '/api/admin/subscribers', 'Admin Newsletter Subscribers', [], $adminToken);
        $this->runTest('GET', '/api/admin/subscribers/export', 'Admin Export Subscribers CSV', [], $adminToken);

        $this->runTest('GET', '/api/admin/settings', 'Admin Platform Settings', [], $adminToken);
        $this->runTest('PUT', '/api/admin/settings', 'Admin Update Platform Settings', [
            'settings' => [
                'platform_commission_percent' => '15',
                'deposit_percent' => '25',
            ],
        ], $adminToken);

        // Display results table
        $this->line("");
        $this->info("================================================================================");
        $this->info("   AUDIT SUMMARY RESULTS TABLE");
        $this->info("================================================================================");

        $headers = ['Method', 'Endpoint', 'Description', 'Status', 'Latency', 'Result'];
        $rows = [];
        $passCount = 0;
        $failCount = 0;

        foreach ($this->results as $r) {
            $isPass = $r['http_status'] >= 200 && $r['http_status'] < 300;
            if ($isPass) {
                $passCount++;
                $statusFormatted = "<info>{$r['http_status']} OK</info>";
                $resultFormatted = "<info>PASS</info>";
            } else {
                $failCount++;
                $statusFormatted = "<error>{$r['http_status']}</error>";
                $resultFormatted = "<error>FAIL ({$r['error']})</error>";
            }

            $rows[] = [
                $r['method'],
                Str::limit($r['uri'], 35),
                Str::limit($r['description'], 32),
                $statusFormatted,
                $r['latency_ms'] . 'ms',
                $resultFormatted,
            ];
        }

        $this->table($headers, $rows);
        $this->line("");

        $total = count($this->results);
        $this->info("TOTAL ENDPOINTS TESTED: {$total}");
        $this->info("PASSED: {$passCount} (" . round(($passCount / $total) * 100, 1) . "%)");
        if ($failCount > 0) {
            $this->error("FAILED: {$failCount}");
            return 1;
        } else {
            $this->info("ALL ENDPOINTS ARE FULLY OPERATIONAL AND RETURNING GREEN (2xx)!");
            return 0;
        }
    }

    protected function runTest(string $method, string $uri, string $description, array $data = [], ?string $bearerToken = null, array $files = []): array
    {
        auth()->forgetGuards();
        $start = microtime(true);

        $server = [
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
        ];

        if ($bearerToken) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer ' . $bearerToken;
        }

        $content = empty($files) && !empty($data) ? json_encode($data) : null;
        $parameters = !empty($files) ? $data : (empty($content) ? $data : []);

        $request = Request::create($uri, $method, $parameters, [], $files, $server, $content);
        $request->headers->set('Accept', 'application/json');
        if ($bearerToken) {
            $request->headers->set('Authorization', 'Bearer ' . $bearerToken);
        }

        try {
            $response = app()->handle($request);
            $latency = round((microtime(true) - $start) * 1000, 1);
            $statusCode = $response->getStatusCode();
            $respBody = json_decode($response->getContent(), true) ?? [];

            $errorMsg = null;
            if ($statusCode < 200 || $statusCode >= 300) {
                $errorMsg = $respBody['message'] ?? Str::limit($response->getContent(), 40);
            }

            $record = [
                'method' => $method,
                'uri' => $uri,
                'description' => $description,
                'http_status' => $statusCode,
                'latency_ms' => $latency,
                'response_data' => $respBody,
                'error' => $errorMsg,
            ];

            $this->results[] = $record;

            if ($statusCode >= 200 && $statusCode < 300) {
                $this->line("  <info>✓</info> [{$statusCode}] {$method} {$uri} — {$description} ({$latency}ms)");
            } else {
                $this->line("  <error>✗</error> [{$statusCode}] {$method} {$uri} — {$description} — Error: {$errorMsg}");
            }

            return $respBody;
        } catch (\Throwable $e) {
            $latency = round((microtime(true) - $start) * 1000, 1);
            $this->results[] = [
                'method' => $method,
                'uri' => $uri,
                'description' => $description,
                'http_status' => 500,
                'latency_ms' => $latency,
                'response_data' => [],
                'error' => $e->getMessage(),
            ];
            $this->line("  <error>✗</error> [500] {$method} {$uri} — Exception: " . $e->getMessage());
            return [];
        }
    }
}
