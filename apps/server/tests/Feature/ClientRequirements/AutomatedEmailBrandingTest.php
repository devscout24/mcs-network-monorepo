<?php

namespace Tests\Feature\ClientRequirements;

use App\Mail\AdminTestEmailMail;
use App\Mail\BookingCancelledMail;
use App\Mail\BookingConfirmedMail;
use App\Mail\ContactInquiryMail;
use App\Mail\CustomerEngineerAcceptedMail;
use App\Mail\CustomerEngineerAssignedMail;
use App\Mail\EngineerApplicationReceivedMail;
use App\Mail\EngineerApplicationRejectedMail;
use App\Mail\EngineerJobAssignedMail;
use App\Mail\EngineerPasswordResetMail;
use App\Mail\EngineerWelcomeMail;
use App\Mail\JobCompletedMail;
use App\Mail\NewsletterWelcomeMail;
use App\Mail\PaymentFailedMail;
use App\Mail\PaymentRefundedMail;
use App\Mail\PayoutProcessedMail;
use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\Engineer;
use App\Models\EngineerApplication;
use App\Models\Job;
use App\Models\PayoutRequest;
use App\Models\SiteSetting;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AutomatedEmailBrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        SiteSetting::set('company_name', 'MCS Network Ltd', 'general');
        SiteSetting::set('contact_phone', '0330 127 6009', 'general');
        SiteSetting::set('contact_email', 'info@mcsnetwork.co.uk', 'general');
        SiteSetting::set('company_registered_country', 'Scotland', 'general');
        SiteSetting::set('company_registration_number', 'SC789012', 'general');
        SiteSetting::set('company_registered_address', '4 Rogart Street, Glasgow, G40 2AA', 'general');
        SiteSetting::set('company_tagline', 'Motorhome and caravan servicing across the UK.', 'general');
        SiteSetting::set('email_logo_url', '', 'general');
    }

    public function test_company_helper_reads_all_values_from_admin_settings_without_hardcoding(): void
    {
        $this->assertSame('MCS Network Ltd', Company::name());
        $this->assertSame('0330 127 6009', Company::phone());
        $this->assertSame('info@mcsnetwork.co.uk', Company::email());
        $this->assertSame('Scotland', Company::country());
        $this->assertSame('SC789012', Company::registrationNumber());
        $this->assertSame('4 Rogart Street, Glasgow, G40 2AA', Company::address());
        $this->assertStringEndsWith('/logo.png', Company::logoUrl());
        $this->assertSame(
            'MCS Network Ltd. Registered in Scotland (Company No. SC789012), 4 Rogart Street, Glasgow, G40 2AA.',
            Company::legalLine()
        );

        // Changing Admin Settings immediately updates Company helper
        SiteSetting::set('contact_phone', '0141 999 8888', 'general');
        SiteSetting::set('email_logo_url', 'https://cdn.example.co.uk/brand-logo.png', 'general');

        $this->assertSame('0141 999 8888', Company::phone());
        $this->assertSame('https://cdn.example.co.uk/brand-logo.png', Company::logoUrl());
    }

    public function test_no_email_blade_template_contains_legacy_phone_or_england_and_wales(): void
    {
        $emailFiles = File::glob(resource_path('views/emails/*.blade.php'));
        $this->assertGreaterThanOrEqual(25, count($emailFiles), 'Expected all automated email templates to exist');

        foreach ($emailFiles as $file) {
            $content = File::get($file);
            $basename = basename($file);

            $this->assertStringNotContainsString('0333 123 4567', $content, "Legacy phone found in {$basename}");
            $this->assertStringNotContainsString('England and Wales', $content, "Legacy registration found in {$basename}");
            $this->assertStringNotContainsString('logo.svg', $content, "Legacy SVG logo reference found in {$basename}");
        }
    }

    public function test_official_logo_png_exists_in_public_directory(): void
    {
        $this->assertFileExists(public_path('logo.png'));
        $this->assertGreaterThan(1000, filesize(public_path('logo.png')));
    }

    public function test_rendered_automated_emails_use_dynamic_admin_branding_logo_phone_and_scottish_footer(): void
    {
        $booking = Booking::with(['items.service', 'vehicle'])->firstOrFail();
        $engineer = Engineer::with('user')->firstOrFail();
        $job = Job::with(['booking.items.service', 'booking.vehicle', 'engineer.user'])->firstOrFail();
        $user = $engineer->user;

        $application = EngineerApplication::create([
            'name' => 'Callum Reid',
            'email' => 'callum@example.com',
            'phone' => '07700900456',
            'postcode' => 'G1 1AA',
            'service_area' => 'Glasgow',
            'radius_miles' => 40,
            'experience_years' => 6,
            'status' => 'pending',
        ]);

        $inquiry = ContactMessage::create([
            'name' => 'Fiona MacLeod',
            'email' => 'fiona@example.com',
            'phone' => '07700900789',
            'subject' => 'Habitation check query',
            'message' => 'Do you cover Edinburgh?',
        ]);

        $subscriber = Subscriber::create([
            'email' => 'subscriber@example.com',
            'status' => 'active',
        ]);

        $payout = PayoutRequest::create([
            'engineer_id' => $engineer->id,
            'reference_number' => 'PAY-TEST-001',
            'amount' => 150.00,
            'status' => 'approved',
            'processed_at' => now(),
        ]);

        $mailables = [
            'AdminTestEmailMail' => new AdminTestEmailMail(['host' => 'smtp.example.com', 'port' => 587]),
            'BookingConfirmedMail' => new BookingConfirmedMail($booking),
            'BookingCancelledMail' => new BookingCancelledMail($booking, 'Customer requested reschedule'),
            'CustomerEngineerAssignedMail' => new CustomerEngineerAssignedMail($booking, $engineer),
            'CustomerEngineerAcceptedMail' => new CustomerEngineerAcceptedMail($booking, $engineer),
            'EngineerJobAssignedMail' => new EngineerJobAssignedMail($engineer, $job),
            'EngineerWelcomeMail' => new EngineerWelcomeMail($user, 'test-onboarding-token'),
            'EngineerPasswordResetMail' => new EngineerPasswordResetMail($user, 'https://mcsnetwork.co.uk/reset?token=abc'),
            'EngineerApplicationReceivedMail' => new EngineerApplicationReceivedMail($application),
            'EngineerApplicationRejectedMail' => new EngineerApplicationRejectedMail($application, 'Missing Gas Safe certificate'),
            'JobCompletedMail' => new JobCompletedMail($job),
            'PaymentFailedMail' => new PaymentFailedMail($booking, 'Insufficient funds'),
            'PaymentRefundedMail' => new PaymentRefundedMail($booking, 260.00, 'Full refund'),
            'PayoutProcessedMail' => new PayoutProcessedMail($payout),
            'ContactInquiryMail' => new ContactInquiryMail($inquiry),
            'NewsletterWelcomeMail' => new NewsletterWelcomeMail($subscriber),
        ];

        foreach ($mailables as $name => $mailable) {
            $html = $mailable->render();

            $this->assertStringContainsString('/logo.png', $html, "{$name} missing official logo.png");
            $this->assertStringContainsString('0330 127 6009', $html, "{$name} missing configured phone number");
            $this->assertStringContainsString('Registered in Scotland (Company No. SC789012)', $html, "{$name} missing Scottish registration footer");
            $this->assertStringContainsString('info@mcsnetwork.co.uk', $html, "{$name} missing support email");
            $this->assertStringNotContainsString('0333 123 4567', $html, "{$name} leaked legacy phone number");
            $this->assertStringNotContainsString('England and Wales', $html, "{$name} leaked England and Wales");
        }
    }

    public function test_admin_can_update_company_registration_and_logo_settings_via_web_form(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $response = $this->actingAs($admin, 'web')->post(route('admin.settings.update'), [
            'company_name' => 'MCS Scotland Ltd',
            'contact_email' => 'hello@mcsnetwork.co.uk',
            'contact_phone' => '0330 127 6009',
            'company_registration_number' => 'SC999888',
            'company_registered_country' => 'Scotland',
            'company_registered_address' => '100 George Street, Glasgow',
            'company_tagline' => 'Certified mobile leisure vehicle engineers.',
            'email_logo_url' => 'https://admin.mcsnetwork.co.uk/logo.png',
        ]);

        $response->assertRedirect(route('admin.settings', ['tab' => 'general']));
        $response->assertSessionHas('success');

        $html = (new AdminTestEmailMail([]))->render();
        $this->assertStringContainsString('MCS Scotland Ltd', $html);
        $this->assertStringContainsString('SC999888', $html);
        $this->assertStringContainsString('100 George Street, Glasgow', $html);
    }
}
