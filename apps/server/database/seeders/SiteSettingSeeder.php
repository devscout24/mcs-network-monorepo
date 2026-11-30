<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // Platform Economics
            ['key' => 'platform_fee_percent', 'value' => '15', 'group' => 'economics'],
            ['key' => 'booking_deposit_percent', 'value' => '25', 'group' => 'economics'],
            ['key' => 'payout_minimum_amount', 'value' => '50.00', 'group' => 'economics'],
            ['key' => 'currency', 'value' => 'GBP', 'group' => 'economics'],

            // Platform Contact & Company
            ['key' => 'company_name', 'value' => 'MCS Network Ltd', 'group' => 'general'],
            ['key' => 'contact_email', 'value' => 'support@mcsnetwork.co.uk', 'group' => 'general'],
            ['key' => 'contact_phone', 'value' => '0330 127 6009', 'group' => 'general'],
            ['key' => 'company_registration_number', 'value' => '', 'group' => 'general'],
            ['key' => 'company_registered_country', 'value' => 'Scotland', 'group' => 'general'],
            ['key' => 'company_tagline', 'value' => 'Motorhome and caravan servicing across the UK. Certified engineers, booked and paid online.', 'group' => 'general'],
            ['key' => 'company_registered_address', 'value' => '', 'group' => 'general'],
            ['key' => 'email_logo_url', 'value' => '', 'group' => 'general'],
            ['key' => 'social_facebook_url', 'value' => 'https://www.facebook.com/mcsnetworkuk', 'group' => 'general'],
            ['key' => 'social_instagram_url', 'value' => 'https://www.instagram.com/mcsnetworkuk?cnvx=Y3h5OGl3M3dkYXo3&utm_source=qr', 'group' => 'general'],
            ['key' => 'allow_nationwide_fallback', 'value' => 'true', 'group' => 'booking'],
            ['key' => 'office_hours', 'value' => 'Mon - Fri: 8:00 AM - 6:00 PM', 'group' => 'general'],
            ['key' => 'emergency_phone', 'value' => '07700 900999', 'group' => 'general'],

            // Mail / SMTP Gateway Configuration
            ['key' => 'mail_mailer', 'value' => 'smtp', 'group' => 'mail'],
            ['key' => 'mail_host', 'value' => 'smtp.mailgun.org', 'group' => 'mail'],
            ['key' => 'mail_port', 'value' => '587', 'group' => 'mail'],
            ['key' => 'mail_encryption', 'value' => 'tls', 'group' => 'mail'],
            ['key' => 'mail_username', 'value' => '', 'group' => 'mail'],
            ['key' => 'mail_from_address', 'value' => 'support@mcsnetwork.co.uk', 'group' => 'mail'],
            ['key' => 'mail_from_name', 'value' => 'MCS Network', 'group' => 'mail'],

            // Payment Gateway (Stripe)
            ['key' => 'stripe_mode', 'value' => 'test', 'group' => 'payments'],
            ['key' => 'stripe_currency', 'value' => 'GBP', 'group' => 'payments'],
            ['key' => 'stripe_preauth_enabled', 'value' => 'true', 'group' => 'payments'],
            ['key' => 'stripe_test_publishable_key', 'value' => '', 'group' => 'payments'],
            ['key' => 'stripe_live_publishable_key', 'value' => '', 'group' => 'payments'],

            // Notification / Alert settings
            ['key' => 'notify_admin_new_booking', 'value' => 'true', 'group' => 'notifications'],
            ['key' => 'notify_admin_new_application', 'value' => 'true', 'group' => 'notifications'],
            ['key' => 'admin_notification_email', 'value' => 'admin@mcsnetwork.co.uk', 'group' => 'notifications'],

            // Testing & QA Controls
            ['key' => 'bypass_inspection_validation', 'value' => 'false', 'group' => 'testing'],

            // Booking Schedule Rules & Date Restraints
            ['key' => 'booking_min_days_notice', 'value' => '2', 'group' => 'booking'],
            ['key' => 'booking_max_days_advance', 'value' => '30', 'group' => 'booking'],
        ];

        foreach ($settings as $setting) {
            // Only create missing keys - never overwrite values edited in the admin dashboard
            SiteSetting::firstOrCreate(
                ['key' => $setting['key']],
                ['value' => $setting['value'], 'group' => $setting['group']]
            );
        }
    }
}
