<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubscribeRequest;
use App\Mail\NewsletterWelcomeMail;
use App\Models\Subscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NewsletterController extends Controller
{
    /**
     * Subscribe to newsletter with graceful duplicate handling and automated welcome email.
     */
    public function subscribe(SubscribeRequest $request): JsonResponse
    {
        $subscriber = Subscriber::firstOrCreate(
            ['email' => strtolower(trim($request->email))],
            ['is_active' => true]
        );

        $wasInactive = !$subscriber->is_active;

        if ($wasInactive) {
            $subscriber->update(['is_active' => true, 'unsubscribed_at' => null]);
        }

        // Send welcome email if new subscription or re-activation
        try {
            Mail::to($subscriber->email)->send(new NewsletterWelcomeMail($subscriber));
        } catch (\Throwable $e) {
            Log::warning("Failed to send newsletter welcome email to {$subscriber->email}: " . $e->getMessage());
        }

        return $this->successResponse(
            ['email' => $subscriber->email],
            'Thank you for subscribing to the MCS Network newsletter!'
        );
    }

    /**
     * Unsubscribe via tokenized link or email.
     */
    public function unsubscribe(Request $request): JsonResponse
    {
        $token = $request->query('token', $request->input('token'));
        $email = $request->input('email');

        if (!empty($token)) {
            $decoded = base64_decode($token, true);
            if ($decoded && str_contains($decoded, '|')) {
                [$tokenEmail, $tokenId] = explode('|', $decoded, 2);
                $subscriber = Subscriber::where('id', $tokenId)->where('email', $tokenEmail)->first();
            }
        } elseif (!empty($email)) {
            $subscriber = Subscriber::where('email', strtolower(trim($email)))->first();
        }

        if (isset($subscriber) && $subscriber) {
            $subscriber->update([
                'is_active' => false,
                'unsubscribed_at' => now(),
            ]);

            return $this->successResponse(
                ['email' => $subscriber->email, 'is_active' => false],
                'You have been successfully unsubscribed from the MCS Network newsletter.'
            );
        }

        return $this->errorResponse('Subscriber record not found or invalid token.', 404);
    }
}
