<?php

namespace Tests\Feature\Admin;

use App\Mail\AdminTestEmailMail;
use App\Models\Engineer;
use App\Models\SiteSetting;
use App\Models\User;
use App\Providers\DynamicSettingsServiceProvider;
use App\Services\StripePaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminSettingsSmtpStripeTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $engineerUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'email' => 'admin@mcsnetwork.co.uk',
        ]);

        $this->engineerUser = User::factory()->create([
            'role' => 'engineer',
            'is_active' => true,
        ]);
        Engineer::create([
            'user_id' => $this->engineerUser->id,
            'postcode' => 'SW1A 1AA',
            'service_radius_miles' => 50,
        ]);
    }

    public function test_admin_can_view_settings_page_and_tabs(): void
    {
        $response = $this->actingAs($this->adminUser, 'web')->get('/admin/settings');

        $response->assertStatus(200);
        $response->assertSee('Platform Settings');
        $response->assertSee('General &amp; Economics', false);
        $response->assertSee('Mail &amp; SMTP Gateway', false);
        $response->assertSee('Stripe Payment Gateway', false);
        $response->assertSee('Live SMTP Connection Test');
        $response->assertSee('Live Stripe API Connection Ping');
    }

    public function test_admin_can_update_mail_settings_and_encrypts_password(): void
    {
        $payload = [
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.mailgun.org',
            'mail_port' => 587,
            'mail_username' => 'postmaster@mg.mcsnetwork.co.uk',
            'mail_password' => 'super-secret-smtp-token-12345',
            'mail_encryption' => 'tls',
            'mail_from_address' => 'dispatch@mcsnetwork.co.uk',
            'mail_from_name' => 'MCS Network Dispatch',
        ];

        $response = $this->actingAs($this->adminUser, 'web')
            ->post('/admin/settings/mail', $payload);

        $response->assertRedirect(route('admin.settings', ['tab' => 'mail']));
        $response->assertSessionHas('success');

        $this->assertEquals('smtp.mailgun.org', SiteSetting::get('mail_host'));
        $this->assertEquals('587', SiteSetting::get('mail_port'));
        $this->assertEquals('dispatch@mcsnetwork.co.uk', SiteSetting::get('mail_from_address'));

        // Verify password was stored encrypted and can be retrieved decrypted
        $rawStored = SiteSetting::where('key', 'mail_password')->value('value');
        $this->assertNotEquals('super-secret-smtp-token-12345', $rawStored);
        $this->assertEquals('super-secret-smtp-token-12345', Crypt::decryptString($rawStored));
        $this->assertEquals('super-secret-smtp-token-12345', SiteSetting::getEncrypted('mail_password'));
    }

    public function test_empty_password_submission_preserves_existing_encrypted_password(): void
    {
        SiteSetting::setEncrypted('mail_password', 'original-secure-pass', 'mail');

        $payload = [
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.updated.com',
            'mail_port' => 587,
            'mail_username' => 'newuser',
            'mail_password' => '', // Left empty intentionally
            'mail_encryption' => 'tls',
            'mail_from_address' => 'support@mcsnetwork.co.uk',
            'mail_from_name' => 'MCS Network',
        ];

        $response = $this->actingAs($this->adminUser, 'web')
            ->post('/admin/settings/mail', $payload);

        $response->assertRedirect(route('admin.settings', ['tab' => 'mail']));
        $this->assertEquals('original-secure-pass', SiteSetting::getEncrypted('mail_password'));
    }

    public function test_admin_can_update_stripe_settings_and_encrypts_secrets(): void
    {
        $payload = [
            'stripe_mode' => 'test',
            'stripe_currency' => 'gbp',
            'stripe_preauth_enabled' => 'true',
            'stripe_test_publishable_key' => 'pk_test_sample123',
            'stripe_test_secret_key' => 'sk_test_secret_sample456',
            'stripe_test_webhook_secret' => 'whsec_sample_hook789',
            'stripe_live_publishable_key' => 'pk_live_sample999',
            'stripe_live_secret_key' => 'sk_live_secret_sample888',
            'stripe_live_webhook_secret' => 'whsec_live_hook777',
        ];

        $response = $this->actingAs($this->adminUser, 'web')
            ->post('/admin/settings/stripe', $payload);

        $response->assertRedirect(route('admin.settings', ['tab' => 'stripe']));
        $response->assertSessionHas('success');

        $this->assertEquals('test', SiteSetting::get('stripe_mode'));
        $this->assertEquals('GBP', SiteSetting::get('stripe_currency'));
        $this->assertEquals('pk_test_sample123', SiteSetting::get('stripe_test_publishable_key'));
        $this->assertEquals('pk_live_sample999', SiteSetting::get('stripe_live_publishable_key'));

        // Verify secrets were encrypted
        $rawTestSecret = SiteSetting::where('key', 'stripe_test_secret_key')->value('value');
        $this->assertNotEquals('sk_test_secret_sample456', $rawTestSecret);
        $this->assertEquals('sk_test_secret_sample456', Crypt::decryptString($rawTestSecret));
        $this->assertEquals('sk_test_secret_sample456', SiteSetting::getEncrypted('stripe_test_secret_key'));

        $this->assertEquals('whsec_sample_hook789', SiteSetting::getEncrypted('stripe_test_webhook_secret'));
        $this->assertEquals('sk_live_secret_sample888', SiteSetting::getEncrypted('stripe_live_secret_key'));
        $this->assertEquals('whsec_live_hook777', SiteSetting::getEncrypted('stripe_live_webhook_secret'));
    }

    public function test_dynamic_config_hydration_switches_keys_based_on_mode(): void
    {
        SiteSetting::set('stripe_test_publishable_key', 'pk_test_mode_key', 'payments');
        SiteSetting::setEncrypted('stripe_test_secret_key', 'sk_test_mode_secret', 'payments');
        SiteSetting::setEncrypted('stripe_test_webhook_secret', 'whsec_test_mode', 'payments');

        SiteSetting::set('stripe_live_publishable_key', 'pk_live_mode_key', 'payments');
        SiteSetting::setEncrypted('stripe_live_secret_key', 'sk_live_mode_secret', 'payments');
        SiteSetting::setEncrypted('stripe_live_webhook_secret', 'whsec_live_mode', 'payments');

        // 1. Test mode
        SiteSetting::set('stripe_mode', 'test', 'payments');
        $provider = new DynamicSettingsServiceProvider(app());
        $provider->boot();

        $this->assertEquals('pk_test_mode_key', config('services.stripe.key'));
        $this->assertEquals('sk_test_mode_secret', config('services.stripe.secret'));
        $this->assertEquals('whsec_test_mode', config('services.stripe.webhook_secret'));

        // 2. Live mode
        SiteSetting::set('stripe_mode', 'live', 'payments');
        $provider->boot();

        $this->assertEquals('pk_live_mode_key', config('services.stripe.key'));
        $this->assertEquals('sk_live_mode_secret', config('services.stripe.secret'));
        $this->assertEquals('whsec_live_mode', config('services.stripe.webhook_secret'));
    }

    public function test_admin_can_send_test_email(): void
    {
        Mail::fake();

        $response = $this->actingAs($this->adminUser, 'web')
            ->post('/admin/settings/mail/test', [
                'test_email' => 'admin_test@mcsnetwork.co.uk',
            ]);

        $response->assertRedirect(route('admin.settings', ['tab' => 'mail']));
        $response->assertSessionHas('success');

        Mail::assertSent(AdminTestEmailMail::class, function ($mail) {
            return $mail->hasTo('admin_test@mcsnetwork.co.uk');
        });
    }

    public function test_admin_can_send_test_email_via_ajax_json(): void
    {
        Mail::fake();

        $response = $this->actingAs($this->adminUser, 'web')
            ->postJson('/admin/settings/mail/test', [
                'test_email' => 'ajax_test@mcsnetwork.co.uk',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        Mail::assertSent(AdminTestEmailMail::class);
    }

    public function test_admin_can_test_stripe_connection(): void
    {
        // Mock StripePaymentService
        $this->mock(StripePaymentService::class, function ($mock) {
            $mock->shouldReceive('testConnection')
                ->once()
                ->andReturn([
                    'success' => true,
                    'mode' => 'test',
                    'livemode' => false,
                    'currencies' => 'GBP',
                    'message' => 'Stripe API connection verified successfully.',
                ]);
        });

        $response = $this->actingAs($this->adminUser, 'web')
            ->postJson('/admin/settings/stripe/test');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'mode' => 'test',
        ]);
    }

    public function test_unauthenticated_and_engineer_users_cannot_access_or_modify_settings(): void
    {
        // Guests redirected
        $guestResponse = $this->get('/admin/settings');
        $guestResponse->assertRedirect('/login');

        $guestPost = $this->post('/admin/settings/mail', ['mail_mailer' => 'smtp']);
        $guestPost->assertRedirect('/login');

        // Non-admin web requests are logged out and redirected to admin login
        $engineerResponse = $this->actingAs($this->engineerUser, 'web')->get('/admin/settings');
        $engineerResponse->assertRedirect(route('admin.login'));

        $engineerPost = $this->actingAs($this->engineerUser, 'web')->post('/admin/settings/mail', ['mail_mailer' => 'smtp']);
        $engineerPost->assertRedirect(route('admin.login'));

        // API calls from engineers receive 403 forbidden
        $engineerApi = $this->actingAs($this->engineerUser, 'sanctum')->getJson('/api/admin/settings');
        $engineerApi->assertStatus(403);
    }
}
