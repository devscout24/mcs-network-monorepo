<?php

namespace Tests\Feature\ClientRequirements;

use App\Mail\ContactInquiryMail;
use App\Models\ContactMessage;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PostcodeLookupAndContactTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Cache::flush();
    }

    public function test_postcode_lookup_rejects_invalid_uk_postcode_format(): void
    {
        $response = $this->getJson('/api/postcode-lookup?postcode=NOTVALID');

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_postcode_lookup_uses_postcodes_io_and_returns_empty_addresses_without_api_key(): void
    {
        Http::fake([
            'api.postcodes.io/postcodes/G402AA' => Http::response([
                'status' => 200,
                'result' => [
                    'postcode' => 'G40 2AA',
                    'admin_district' => 'Glasgow City',
                    'admin_county' => null,
                    'region' => 'Scotland',
                    'country' => 'Scotland',
                    'latitude' => 55.8498,
                    'longitude' => -4.2286,
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/postcode-lookup?postcode=g40%202aa');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'postcode' => 'G40 2AA',
                    'town' => 'Glasgow City',
                    'country' => 'Scotland',
                    'addresses' => [],
                ],
            ]);
    }

    public function test_postcode_lookup_returns_full_uk_address_list_when_ideal_postcodes_key_is_set_in_admin(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        // Save encrypted API key via Admin Settings form
        $saveResponse = $this->actingAs($admin, 'web')->post(route('admin.settings.update'), [
            'address_lookup_api_key' => 'ak_test_secret_key_9999',
        ]);
        $saveResponse->assertRedirect(route('admin.settings', ['tab' => 'general']));

        // Verify stored encrypted and masked in settings UI
        $rawStored = SiteSetting::where('key', 'address_lookup_api_key')->value('value');
        $this->assertNotSame('ak_test_secret_key_9999', $rawStored, 'API key must be encrypted at rest');
        $this->assertSame('ak_test_secret_key_9999', SiteSetting::getEncrypted('address_lookup_api_key'));
        $this->assertStringContainsString('9999', SiteSetting::getMasked('address_lookup_api_key'));

        Http::fake([
            'api.postcodes.io/postcodes/EH11YZ' => Http::response([
                'status' => 200,
                'result' => [
                    'postcode' => 'EH1 1YZ',
                    'admin_district' => 'City of Edinburgh',
                    'country' => 'Scotland',
                    'latitude' => 55.9533,
                    'longitude' => -3.1883,
                ],
            ], 200),
            'api.ideal-postcodes.co.uk/v1/postcodes/EH11YZ*' => Http::response([
                'code' => 2000,
                'message' => 'Success',
                'result' => [
                    [
                        'line_1' => '10 Princes Street',
                        'line_2' => 'New Town',
                        'line_3' => '',
                        'post_town' => 'EDINBURGH',
                    ],
                    [
                        'line_1' => '12 Princes Street',
                        'line_2' => '',
                        'line_3' => '',
                        'post_town' => 'EDINBURGH',
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/postcode-lookup?postcode=EH1+1YZ');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'postcode' => 'EH1 1YZ',
                    'town' => 'City of Edinburgh',
                    'addresses' => [
                        [
                            'line1' => '10 Princes Street',
                            'line2' => 'New Town',
                            'town' => 'EDINBURGH',
                            'label' => '10 Princes Street, New Town, EDINBURGH',
                        ],
                        [
                            'line1' => '12 Princes Street',
                            'line2' => '',
                            'town' => 'EDINBURGH',
                            'label' => '12 Princes Street, EDINBURGH',
                        ],
                    ],
                ],
            ]);
    }

    public function test_postcode_lookup_returns_404_when_postcodes_io_cannot_find_postcode(): void
    {
        Http::fake([
            'api.postcodes.io/postcodes/ZZ999ZZ' => Http::response(['status' => 404], 404),
        ]);

        $response = $this->getJson('/api/postcode-lookup?postcode=ZZ999ZZ');

        $response->assertStatus(404)
            ->assertJson(['success' => false]);
    }

    public function test_postcode_lookup_falls_back_cleanly_if_ideal_postcodes_errors(): void
    {
        SiteSetting::setEncrypted('address_lookup_api_key', 'ak_expired_key', 'general');

        Http::fake([
            'api.postcodes.io/postcodes/G11AA' => Http::response([
                'status' => 200,
                'result' => [
                    'postcode' => 'G1 1AA',
                    'admin_district' => 'Glasgow City',
                    'country' => 'Scotland',
                    'latitude' => 55.8642,
                    'longitude' => -4.2518,
                ],
            ], 200),
            'api.ideal-postcodes.co.uk/v1/postcodes/G11AA*' => Http::response(['code' => 4020, 'message' => 'No lookups left'], 402),
        ]);

        $response = $this->getJson('/api/postcode-lookup?postcode=G11AA');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'postcode' => 'G1 1AA',
                    'town' => 'Glasgow City',
                    'addresses' => [],
                ],
            ]);
    }

    public function test_contact_form_persists_inquiry_and_emails_admin_notification_email_with_reply_to(): void
    {
        Mail::fake();
        SiteSetting::set('admin_notification_email', 'info@mcsnetwork.co.uk', 'notifications');

        $response = $this->postJson('/api/contact', [
            'name' => 'Hamish Stewart',
            'email' => 'hamish@example.com',
            'phone' => '07700900321',
            'subject' => 'Twin axle booking inquiry',
            'message' => 'Can you service a twin axle Swift Conqueror in Perth?',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Hamish Stewart',
            'email' => 'hamish@example.com',
            'subject' => 'Twin axle booking inquiry',
        ]);

        Mail::assertSent(ContactInquiryMail::class, function (ContactInquiryMail $mail) {
            $hasRecipient = $mail->hasTo('info@mcsnetwork.co.uk');
            $hasReplyTo = $mail->hasReplyTo('hamish@example.com', 'Hamish Stewart');
            $html = $mail->render();

            return $hasRecipient
                && $hasReplyTo
                && str_contains($html, 'Hamish Stewart')
                && str_contains($html, 'Swift Conqueror');
        });
    }

    public function test_contact_form_falls_back_to_company_contact_email_when_notification_email_empty(): void
    {
        Mail::fake();
        SiteSetting::set('admin_notification_email', '', 'notifications');
        SiteSetting::set('contact_email', 'desk@mcsnetwork.co.uk', 'general');

        $this->postJson('/api/contact', [
            'name' => 'Ailsa Murray',
            'email' => 'ailsa@example.com',
            'subject' => 'General question',
            'message' => 'Hello team!',
        ])->assertStatus(201);

        Mail::assertSent(ContactInquiryMail::class, function (ContactInquiryMail $mail) {
            return $mail->hasTo('desk@mcsnetwork.co.uk');
        });
    }
}
