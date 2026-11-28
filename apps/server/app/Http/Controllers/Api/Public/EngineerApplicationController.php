<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Mail\EngineerApplicationReceivedMail;
use App\Models\EngineerApplication;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class EngineerApplicationController extends Controller
{
    /**
     * Submit an engineer partnership application.
     */
    public function apply(Request $request): JsonResponse
    {
        $name = $request->input('fullName', $request->input('name'));
        $rawPostcode = $request->input('location', $request->input('postcode'));
        $postcode = is_string($rawPostcode) ? strtoupper(trim($rawPostcode)) : $rawPostcode;

        $rawExperience = $request->input('experience_years');
        $experience = ($rawExperience === null || $rawExperience === '') ? null : (int) $rawExperience;

        $rawEmail = $request->input('email');
        $email = is_string($rawEmail) ? strtolower(trim($rawEmail)) : $rawEmail;

        $request->merge([
            'name' => $name,
            'email' => $email,
            'postcode' => $postcode,
            'experience_years' => $experience,
            'cover_note' => $request->input('cover_note', $request->input('message')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'postcode' => [
                'required',
                'string',
                'max:10',
                'regex:/^[A-Z]{1,2}[0-9][0-9A-Z]?\s?[0-9][A-Z]{2}$/i',
            ],
            'experience_years' => ['nullable', 'integer', 'min:0'],
            'qualifications' => ['nullable', 'array'],
            'qualifications.*' => ['string'],
            'cover_note' => ['nullable', 'string', 'max:2000'],
        ], [
            'postcode.max' => 'Postcode must not exceed 10 characters.',
            'postcode.regex' => 'Please enter a valid UK postcode (e.g. YO1 7AA, SW1A 1AA).',
        ]);

        // 1. Check if user account already exists with this email
        if (User::where('email', $validated['email'])->exists()) {
            throw ValidationException::withMessages([
                'email' => ['An account with this email address already exists. Please log in to your engineer portal or reset your password.'],
            ]);
        }

        // 2. Check if an application already exists for this email
        $existingApp = EngineerApplication::where('email', $validated['email'])->latest()->first();
        if ($existingApp) {
            if ($existingApp->status === 'approved') {
                throw ValidationException::withMessages([
                    'email' => ['An approved application already exists for this email address. Please check your email to set your password or log in.'],
                ]);
            }

            if ($existingApp->status === 'rejected') {
                throw ValidationException::withMessages([
                    'email' => ['An application with this email address has already been reviewed. Please contact support@mcsnetwork.co.uk if you wish to appeal or update your details.'],
                ]);
            }

            // Pending or existing status
            throw ValidationException::withMessages([
                'email' => ['An application with this email address has already been submitted and is currently under review.'],
            ]);
        }

        $application = EngineerApplication::create($validated);

        try {
            Mail::to($application->email)->send(new EngineerApplicationReceivedMail($application));
        } catch (\Exception $e) {
            Log::warning("Failed to send engineer application confirmation to {$application->email}: " . $e->getMessage());
        }

        return $this->successResponse(
            $application,
            'Thank you! Your engineer application has been submitted successfully. Our team will review your qualifications shortly.',
            201
        );
    }
}
