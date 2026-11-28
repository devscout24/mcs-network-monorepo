<?php

namespace App\Providers;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Stripe\Stripe;

class DynamicSettingsServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services from dynamic database settings.
     */
    public function boot(): void
    {
        try {
            // Guard against unmigrated database or early CLI stages
            if (!Schema::hasTable('site_settings')) {
                return;
            }

            $this->hydrateMailSettings();
            $this->hydrateStripeSettings();
        } catch (\Throwable $e) {
            // Silently fall back to .env / static configs on DB connection failure
        }
    }

    /**
     * Hydrate Laravel Mail configuration from SiteSetting.
     */
    protected function hydrateMailSettings(): void
    {
        $mailer = SiteSetting::get('mail_mailer');
        $host = SiteSetting::get('mail_host');
        $port = SiteSetting::get('mail_port');
        $username = SiteSetting::get('mail_username');
        $password = SiteSetting::getEncrypted('mail_password');
        $encryption = SiteSetting::get('mail_encryption');
        $fromAddress = SiteSetting::get('mail_from_address');
        $fromName = SiteSetting::get('mail_from_name');

        $updates = [];

        // In local/testing environments, keep .env mailer (e.g. 'log'/'array') when SMTP credentials are still unconfigured placeholders
        $isUnconfiguredPlaceholderSmtp = $mailer === 'smtp'
            && empty($username)
            && empty($password)
            && in_array($host, [null, '', 'smtp.mailgun.org', '127.0.0.1'], true);

        if (!empty($mailer) && !($isUnconfiguredPlaceholderSmtp && !app()->isProduction())) {
            $updates['mail.default'] = $mailer;
        }

        if (!empty($host)) {
            $updates['mail.mailers.smtp.host'] = $host;
        }

        if (!empty($port)) {
            $updates['mail.mailers.smtp.port'] = (int) $port;
        }

        if ($username !== null && $username !== '') {
            $updates['mail.mailers.smtp.username'] = $username;
        }

        if ($password !== null && $password !== '') {
            $updates['mail.mailers.smtp.password'] = $password;
        }

        if (!empty($encryption)) {
            $normalized = strtolower(trim((string) $encryption));
            $updates['mail.mailers.smtp.encryption'] = $normalized === 'none' ? null : $normalized;
            $updates['mail.mailers.smtp.scheme'] = match ($normalized) {
                'ssl', 'smtps' => 'smtps',
                'tls', 'starttls', 'smtp' => 'smtp',
                default => null,
            };
        }

        if (!empty($fromAddress)) {
            $updates['mail.from.address'] = $fromAddress;
        }

        if (!empty($fromName)) {
            $updates['mail.from.name'] = $fromName;
        }

        if (!empty($updates)) {
            config($updates);
        }
    }

    /**
     * Hydrate Stripe service credentials from SiteSetting based on active environment mode.
     */
    protected function hydrateStripeSettings(): void
    {
        $mode = SiteSetting::get('stripe_mode', config('services.stripe.mode', 'test'));
        $currency = SiteSetting::get('stripe_currency', config('services.stripe.currency', 'gbp'));

        if ($mode === 'live') {
            $publishableKey = SiteSetting::get('stripe_live_publishable_key')
                ?: SiteSetting::get('stripe_publishable_key')
                ?: config('services.stripe.key');

            $secretKey = SiteSetting::getEncrypted('stripe_live_secret_key')
                ?: SiteSetting::getEncrypted('stripe_secret_key')
                ?: config('services.stripe.secret');

            $webhookSecret = SiteSetting::getEncrypted('stripe_live_webhook_secret')
                ?: SiteSetting::getEncrypted('stripe_webhook_secret')
                ?: config('services.stripe.webhook_secret');
        } else {
            $publishableKey = SiteSetting::get('stripe_test_publishable_key')
                ?: SiteSetting::get('stripe_publishable_key')
                ?: config('services.stripe.key');

            $secretKey = SiteSetting::getEncrypted('stripe_test_secret_key')
                ?: SiteSetting::getEncrypted('stripe_secret_key')
                ?: config('services.stripe.secret');

            $webhookSecret = SiteSetting::getEncrypted('stripe_test_webhook_secret')
                ?: SiteSetting::getEncrypted('stripe_webhook_secret')
                ?: config('services.stripe.webhook_secret');
        }

        config([
            'services.stripe.mode' => $mode,
            'services.stripe.key' => $publishableKey,
            'services.stripe.secret' => $secretKey,
            'services.stripe.webhook_secret' => $webhookSecret,
            'services.stripe.currency' => $currency,
        ]);

        if (!empty($secretKey)) {
            Stripe::setApiKey($secretKey);
        }
    }
}
