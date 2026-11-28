<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContactRequest;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;

class ContactController extends Controller
{
    /**
     * Submit contact / inquiry form.
     */
    public function store(ContactRequest $request): JsonResponse
    {
        $message = ContactMessage::create($request->validated());

        try {
            $to = \App\Models\SiteSetting::get('admin_notification_email')
                ?: \App\Support\Company::email();
            \Illuminate\Support\Facades\Mail::to($to)->send(new \App\Mail\ContactInquiryMail($message));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Contact inquiry email failed: ' . $e->getMessage());
        }

        return $this->successResponse([
            'id' => $message->id,
            'name' => $message->name,
            'email' => $message->email,
            'created_at' => $message->created_at->toIso8601String(),
        ], 'Thank you for getting in touch. Our team will respond shortly.', 201);
    }
}
