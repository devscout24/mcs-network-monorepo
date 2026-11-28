<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AdminTestEmailMail;
use App\Models\SiteSetting;
use App\Services\FrontendRevalidationService;
use App\Services\StripePaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class AdminSettingController extends Controller
{
    /**
     * Get all site settings.
     */
    public function index(): JsonResponse
    {
        $settings = SiteSetting::pluck('value', 'key');

        $masked = [
            'mail_password' => SiteSetting::getMasked('mail_password'),
            'stripe_test_secret_key' => SiteSetting::getMasked('stripe_test_secret_key'),
            'stripe_test_webhook_secret' => SiteSetting::getMasked('stripe_test_webhook_secret'),
            'stripe_live_secret_key' => SiteSetting::getMasked('stripe_live_secret_key'),
            'stripe_live_webhook_secret' => SiteSetting::getMasked('stripe_live_webhook_secret'),
        ];

        return $this->successResponse([
            'settings' => $settings,
            'masked' => $masked,
            'mail_diagnostics' => [
                'mailer' => config('mail.default'),
                'host' => config('mail.mailers.smtp.host'),
                'port' => config('mail.mailers.smtp.port'),
                'encryption' => config('mail.mailers.smtp.encryption') ?: 'none',
                'from_address' => config('mail.from.address'),
                'from_name' => config('mail.from.name'),
            ],
            'stripe_status' => [
                'mode' => config('services.stripe.mode', 'test'),
                'is_live' => config('services.stripe.mode') === 'live',
                'has_publishable_key' => !empty(config('services.stripe.key')),
                'has_secret_key' => !empty(config('services.stripe.secret')),
                'has_webhook_secret' => !empty(config('services.stripe.webhook_secret')),
            ],
        ], 'Settings retrieved.');
    }

    /**
     * Update site settings key-values.
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable'],
        ]);

        $settingsInput = $validated['settings'];
        if (isset($settingsInput['booking_min_days_notice'], $settingsInput['booking_max_days_advance'])) {
            $minDays = (int) $settingsInput['booking_min_days_notice'];
            $maxDays = (int) $settingsInput['booking_max_days_advance'];
            if ($minDays < 0 || $maxDays > 365 || $maxDays < $minDays) {
                return $this->errorResponse('Booking date restraints violated: minimum notice must be >= 0 and maximum advance must be <= 365 and >= minimum notice.', 422);
            }
        }

        $encryptedFields = [
            'mail_password' => 'mail',
            'stripe_test_secret_key' => 'payments',
            'stripe_test_webhook_secret' => 'payments',
            'stripe_live_secret_key' => 'payments',
            'stripe_live_webhook_secret' => 'payments',
        ];

        foreach ($settingsInput as $key => $value) {
            if (array_key_exists($key, $encryptedFields)) {
                if (!empty($value) && !str_contains($value, '••••')) {
                    SiteSetting::setEncrypted($key, $value, $encryptedFields[$key]);
                }
                continue;
            }

            $group = 'general';
            if (str_contains($key, 'fee') || str_contains($key, 'deposit') || str_contains($key, 'payout') || str_contains($key, 'currency')) {
                $group = 'economics';
            } elseif (str_contains($key, 'stripe') || str_contains($key, 'payment')) {
                $group = 'payments';
            } elseif (str_contains($key, 'mail')) {
                $group = 'mail';
            } elseif (str_contains($key, 'notify') || str_contains($key, 'notification')) {
                $group = 'notifications';
            } elseif (str_contains($key, 'booking_min') || str_contains($key, 'booking_max') || str_contains($key, 'booking_days')) {
                $group = 'booking';
            } elseif (str_contains($key, 'bypass') || str_contains($key, 'testing')) {
                $group = 'testing';
            }

            SiteSetting::set($key, $value, $group);
        }

        Mail::purge('smtp');
        FrontendRevalidationService::revalidateAll();

        $fresh = SiteSetting::pluck('value', 'key');

        return $this->successResponse($fresh, 'Settings updated successfully.');
    }

    /**
     * Send a test email via API.
     */
    public function sendTestEmail(Request $request): JsonResponse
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

            return $this->successResponse([
                'recipient' => $recipient,
                'diagnostics' => $diagnostics,
            ], "Test email successfully dispatched to {$recipient}.");
        } catch (\Throwable $e) {
            return $this->errorResponse("Failed to deliver test email: " . $e->getMessage(), 422, [
                'diagnostics' => $diagnostics,
            ]);
        }
    }

    /**
     * Test Stripe API connection via API.
     */
    public function testStripeConnection(Request $request, StripePaymentService $stripeService): JsonResponse
    {
        $customKey = $request->input('secret_key');
        $result = $stripeService->testConnection($customKey);

        if ($result['success']) {
            return $this->successResponse($result, $result['message']);
        }

        return $this->errorResponse($result['message'], 422, $result);
    }
}
