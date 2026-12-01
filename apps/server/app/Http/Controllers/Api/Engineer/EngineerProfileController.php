<?php

namespace App\Http\Controllers\Api\Engineer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Engineer\ChangePasswordRequest;
use App\Http\Requests\Engineer\UpdateProfileRequest;
use App\Http\Resources\EngineerProfileResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class EngineerProfileController extends Controller
{
    /**
     * Get engineer full profile.
     */
    public function show(Request $request): JsonResponse
    {
        $engineer = $request->user()->engineer;
        $engineer->syncPerformanceMetrics();
        $engineer->refresh();
        $engineer->load('user');

        return $this->successResponse(
            new EngineerProfileResource($engineer),
            'Profile retrieved.'
        );
    }

    /**
     * Update engineer profile information.
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $engineer = $user->engineer;

        $validated = $request->validated();

        if (isset($validated['name']) || isset($validated['phone'])) {
            $user->update([
                'name' => $validated['name'] ?? $user->name,
                'phone' => $validated['phone'] ?? $user->phone,
            ]);
        }

        $newPostcode = $validated['postcode'] ?? $engineer->postcode;
        $coords = ($newPostcode && $newPostcode !== $engineer->postcode)
            ? app(\App\Services\AvailabilityService::class)->geocodePostcode($newPostcode)
            : null;

        $engineer->update([
            'bio' => $validated['bio'] ?? $engineer->bio,
            'service_area' => $validated['service_area'] ?? $engineer->service_area,
            'service_radius_miles' => $validated['service_radius_miles'] ?? $engineer->service_radius_miles,
            'postcode' => $newPostcode,
            'latitude' => $coords['lat'] ?? $engineer->latitude,
            'longitude' => $coords['lng'] ?? $engineer->longitude,
            'insurance_expiry' => $validated['insurance_expiry'] ?? $engineer->insurance_expiry,
            'qualifications' => $validated['qualifications'] ?? $engineer->qualifications,
        ]);

        $engineer->load('user');

        return $this->successResponse(
            new EngineerProfileResource($engineer),
            'Profile updated successfully.'
        );
    }

    /**
     * Get unique booking link and QR preview for the logged-in engineer.
     */
    public function bookingLink(Request $request): JsonResponse
    {
        $engineer = $request->user()->engineer;
        $user = $request->user();

        if (!$engineer->slug) {
            $engineer->update([
                'slug' => \Illuminate\Support\Str::slug($user->name) . '-' . $engineer->id,
            ]);
        }

        $frontendUrl = rtrim((string) (config('services.frontend_url') ?: env('FRONTEND_URL', 'https://mcsnetwork.co.uk')), '/');
        $urlPath = "/book/{$engineer->slug}";
        $fullUrl = "{$frontendUrl}{$urlPath}";

        $nameParts = explode(' ', trim($user->name));
        $initials = count($nameParts) >= 2
            ? strtoupper(substr($nameParts[0], 0, 1) . substr(end($nameParts), 0, 1))
            : strtoupper(substr($user->name, 0, 2));

        return $this->successResponse([
            'slug' => $engineer->slug,
            'url_path' => $urlPath,
            'full_url' => $fullUrl,
            'customer_preview' => [
                'name' => $user->name,
                'initials' => $initials,
                'avatar_url' => $user->avatar,
                'bio' => $engineer->bio ?? "Certified mobile leisure vehicle engineer covering {$engineer->service_area}.",
                'service_area' => $engineer->service_area,
                'rating' => (float) $engineer->average_rating,
                'completed_jobs_count' => (int) $engineer->jobs_completed,
                'qualifications' => $engineer->qualifications ?? [],
            ],
        ], 'Booking link retrieved.');
    }

    /**
     * Upload engineer avatar picture.
     */
    public function uploadAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'file', 'image', 'max:5120'], // Max 5MB
        ]);

        $user = $request->user();
        $path = $request->file('avatar')->store("avatars/{$user->id}", 'public');

        $user->update([
            'avatar' => Storage::url($path),
        ]);

        return $this->successResponse([
            'avatar' => $user->avatar,
        ], 'Avatar updated.');
    }

    /**
     * Change engineer password with current password confirmation.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return $this->errorResponse('Current password does not match our records.', 422);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return $this->successResponse(null, 'Password updated successfully.');
    }
}
