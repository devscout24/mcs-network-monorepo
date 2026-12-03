<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AdminTestEmailMail;
use App\Models\Payment;
use App\Models\SiteSetting;
use App\Models\StripeEvent;
use App\Services\FrontendRevalidationService;
use App\Services\StripePaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class AdminSettingsWebController extends Controller
{
    /**
     * View system configuration, Mail status, and Stripe health status.
     */
    public function settings(Request $request)
    {
        $settings = SiteSetting::pluck('value', 'key');

        $activeTab = $request->query('tab', 'general');

        $maskedSecrets = [
            'mail_password' => SiteSetting::getMasked('mail_password'),
            'address_lookup_api_key' => SiteSetting::getMasked('address_lookup_api_key'),
            'stripe_test_secret_key' => SiteSetting::getMasked('stripe_test_secret_key'),
            'stripe_test_webhook_secret' => SiteSetting::getMasked('stripe_test_webhook_secret'),
            'stripe_live_secret_key' => SiteSetting::getMasked('stripe_live_secret_key'),
            'stripe_live_webhook_secret' => SiteSetting::getMasked('stripe_live_webhook_secret'),
        ];

        $stripeStats = [
            'mode' => config('services.stripe.mode', 'test'),
            'has_api_key' => !empty(config('services.stripe.key')),
            'has_secret' => !empty(config('services.stripe.secret')),
            'has_webhook_secret' => !empty(config('services.stripe.webhook_secret')),
            'is_live' => config('services.stripe.mode') === 'live' || str_starts_with((string) config('services.stripe.key', 'pk_test'), 'pk_live'),
            'total_events' => StripeEvent::count(),
            'last_event_at' => StripeEvent::latest('processed_at')->value('processed_at'),
            'captured_count' => Payment::where('status', 'captured')->count(),
            'captured_revenue' => (float) Payment::where('status', 'captured')->sum('captured_amount'),
            'authorized_holds' => Payment::where('status', 'authorized')->count(),
            'refunded_count' => Payment::where('status', 'refunded')->count(),
        ];

        $pendingJobs = 0;
        $failedJobs = 0;
        $schedulerHeartbeat = null;
        try {
            if (Schema::hasTable('jobs')) {
                $pendingJobs = DB::table('jobs')->count();
            }
            if (Schema::hasTable('failed_jobs')) {
                $failedJobs = DB::table('failed_jobs')->count();
            }
            $schedulerHeartbeat = Cache::get('mcs:scheduler:last_heartbeat');
        } catch (\Throwable $e) {
            // Keep safe defaults
        }

        $mailDiagnostics = [
            'mailer' => config('mail.default', 'smtp'),
            'host' => config('mail.mailers.smtp.host', '127.0.0.1'),
            'port' => config('mail.mailers.smtp.port', 587),
            'encryption' => config('mail.mailers.smtp.encryption', 'tls') ?: 'None',
            'username' => config('mail.mailers.smtp.username', ''),
            'from_address' => config('mail.from.address', 'hello@example.com'),
            'from_name' => config('mail.from.name', 'MCS Network'),
            'has_password' => !empty(config('mail.mailers.smtp.password')),
            'queue_connection' => config('queue.default', 'sync'),
            'pending_jobs' => $pendingJobs,
            'failed_jobs' => $failedJobs,
            'scheduler_heartbeat' => $schedulerHeartbeat,
        ];

        return view('admin.settings', compact('settings', 'stripeStats', 'mailDiagnostics', 'maskedSecrets', 'activeTab'));
    }

    /**
     * Update platform economics and general settings.
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'booking_min_days_notice' => ['nullable', 'integer', 'min:0', 'max:90'],
            'booking_max_days_advance' => ['nullable', 'integer', 'min:1', 'max:365'],
            'bypass_inspection_validation' => ['nullable', 'in:true,false'],
            'platform_fee_percent' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'booking_deposit_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payout_minimum_amount' => ['nullable', 'numeric', 'min:10', 'max:1000'],
        ]);

        if ($request->filled('booking_min_days_notice') && $request->filled('booking_max_days_advance')) {
            if ((int) $request->booking_max_days_advance < (int) $request->booking_min_days_notice) {
                return back()->withInput()->withErrors([
                    'booking_max_days_advance' => 'Maximum booking advance days must be greater than or equal to minimum booking notice days.',
                ]);
            }
        }

        $data = $request->except(['_token', '_method']);

        // Secret: address lookup API key (encrypted, blank keeps existing)
        if (array_key_exists('address_lookup_api_key', $data)) {
            SiteSetting::setEncrypted('address_lookup_api_key', $data['address_lookup_api_key'], 'general');
            unset($data['address_lookup_api_key']);
        }

        foreach ($data as $key => $value) {
            $group = 'general';
            if (str_contains($key, 'fee') || str_contains($key, 'deposit') || str_contains($key, 'payout') || str_contains($key, 'currency')) {
                $group = 'economics';
            } elseif (str_contains($key, 'notify') || str_contains($key, 'notification')) {
                $group = 'notifications';
            } elseif (str_contains($key, 'booking_min') || str_contains($key, 'booking_max') || str_contains($key, 'booking_days')) {
                $group = 'booking';
            } elseif (str_contains($key, 'bypass') || str_contains($key, 'testing')) {
                $group = 'testing';
            }

            SiteSetting::set($key, $value, $group);
        }

        FrontendRevalidationService::revalidateAll();

        return redirect()->route('admin.settings', ['tab' => 'general'])->with('success', 'General & Economics settings saved successfully.');
    }

    /**
     * Update Mail / SMTP settings.
     */
    public function updateMailSettings(Request $request)
    {
        $validated = $request->validate([
            'mail_mailer' => ['required', 'string', 'in:smtp,log,sendmail'],
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_encryption' => ['nullable', 'string', 'in:tls,ssl,none'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:255'],
        ]);

        SiteSetting::set('mail_mailer', $validated['mail_mailer'], 'mail');
        SiteSetting::set('mail_host', $validated['mail_host'] ?? '', 'mail');
        SiteSetting::set('mail_port', (string) ($validated['mail_port'] ?? 587), 'mail');
        SiteSetting::set('mail_username', $validated['mail_username'] ?? '', 'mail');
        SiteSetting::set('mail_encryption', $validated['mail_encryption'] ?? 'tls', 'mail');
        SiteSetting::set('mail_from_address', $validated['mail_from_address'] ?? 'support@mcsnetwork.co.uk', 'mail');
        SiteSetting::set('mail_from_name', $validated['mail_from_name'] ?? 'MCS Network', 'mail');

        if (!empty($validated['mail_password']) && !str_contains($validated['mail_password'], '••••')) {
            SiteSetting::setEncrypted('mail_password', $validated['mail_password'], 'mail');
        }

        Mail::purge('smtp');

        return redirect()->route('admin.settings', ['tab' => 'mail'])->with('success', 'Mail / SMTP server settings saved successfully.');
    }

    /**
     * Update Stripe payment gateway settings.
     */
    public function updateStripeSettings(Request $request)
    {
        $validated = $request->validate([
            'stripe_mode' => ['required', 'string', 'in:test,live'],
            'stripe_currency' => ['required', 'string', 'size:3'],
            'stripe_preauth_enabled' => ['required', 'string', 'in:true,false'],
            'stripe_test_publishable_key' => ['nullable', 'string', 'max:255'],
            'stripe_test_secret_key' => ['nullable', 'string', 'max:255'],
            'stripe_test_webhook_secret' => ['nullable', 'string', 'max:255'],
            'stripe_live_publishable_key' => ['nullable', 'string', 'max:255'],
            'stripe_live_secret_key' => ['nullable', 'string', 'max:255'],
            'stripe_live_webhook_secret' => ['nullable', 'string', 'max:255'],
        ]);

        SiteSetting::set('stripe_mode', $validated['stripe_mode'], 'payments');
        SiteSetting::set('stripe_currency', strtoupper($validated['stripe_currency']), 'payments');
        SiteSetting::set('stripe_preauth_enabled', $validated['stripe_preauth_enabled'], 'payments');

        SiteSetting::set('stripe_test_publishable_key', $validated['stripe_test_publishable_key'] ?? '', 'payments');
        SiteSetting::set('stripe_live_publishable_key', $validated['stripe_live_publishable_key'] ?? '', 'payments');

        if (!empty($validated['stripe_test_secret_key']) && !str_contains($validated['stripe_test_secret_key'], '••••')) {
            SiteSetting::setEncrypted('stripe_test_secret_key', $validated['stripe_test_secret_key'], 'payments');
        }

        if (!empty($validated['stripe_test_webhook_secret']) && !str_contains($validated['stripe_test_webhook_secret'], '••••')) {
            SiteSetting::setEncrypted('stripe_test_webhook_secret', $validated['stripe_test_webhook_secret'], 'payments');
        }

        if (!empty($validated['stripe_live_secret_key']) && !str_contains($validated['stripe_live_secret_key'], '••••')) {
            SiteSetting::setEncrypted('stripe_live_secret_key', $validated['stripe_live_secret_key'], 'payments');
        }

        if (!empty($validated['stripe_live_webhook_secret']) && !str_contains($validated['stripe_live_webhook_secret'], '••••')) {
            SiteSetting::setEncrypted('stripe_live_webhook_secret', $validated['stripe_live_webhook_secret'], 'payments');
        }

        return redirect()->route('admin.settings', ['tab' => 'stripe'])->with('success', 'Stripe payment gateway settings saved successfully.');
    }

    /**
     * Send a test email to verify SMTP configuration.
     */
    public function sendTestEmail(Request $request): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'test_email' => ['required', 'email'],
        ]);

        $recipient = $validated['test_email'];

        $diagnostics = [
            'mailer' => config('mail.default', 'smtp'),
            'host' => config('mail.mailers.smtp.host'),
            'port' => config('mail.mailers.smtp.port'),
            'encryption' => config('mail.mailers.smtp.encryption', 'tls') ?: 'None',
            'from_address' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
        ];

        try {
            Mail::purge('smtp');
            Mail::to($recipient)->send(new AdminTestEmailMail($diagnostics));

            $msg = "Test email successfully dispatched to {$recipient} via {$diagnostics['host']}:{$diagnostics['port']}.";

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'diagnostics' => $diagnostics,
                ]);
            }

            return redirect()->route('admin.settings', ['tab' => 'mail'])->with('success', $msg);
        } catch (\Throwable $e) {
            $errorMsg = "Failed to deliver test email: " . $e->getMessage();

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                    'diagnostics' => $diagnostics,
                ], 422);
            }

            return redirect()->route('admin.settings', ['tab' => 'mail'])->with('error', $errorMsg);
        }
    }

    /**
     * Test Stripe API connectivity with current or supplied keys.
     */
    public function testStripeConnection(Request $request, StripePaymentService $stripeService): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $customKey = $request->input('secret_key');
        $result = $stripeService->testConnection($customKey);

        if ($request->wantsJson()) {
            return response()->json($result, $result['success'] ? 200 : 422);
        }

        if ($result['success']) {
            return redirect()->route('admin.settings', ['tab' => 'stripe'])->with('success', $result['message']);
        }

        return redirect()->route('admin.settings', ['tab' => 'stripe'])->with('error', $result['message']);
    }
}
