<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\Engineer;
use Illuminate\Http\JsonResponse;

class EngineerPublicController extends Controller
{
    /**
     * Resolve public engineer profile by slug or ID for QR scan and booking referrals.
     */
    public function show(string $slug): JsonResponse
    {
        $engineer = Engineer::where('slug', $slug)
            ->orWhere('id', is_numeric($slug) ? (int) $slug : 0)
            ->with(['user'])
            ->whereHas('user', fn($q) => $q->where('is_active', true))
            ->first();

        if (!$engineer) {
            return $this->errorResponse("Engineer profile not found for '{$slug}'.", 404);
        }

        $user = $engineer->user;
        $nameParts = explode(' ', trim($user->name));
        $initials = count($nameParts) >= 2
            ? strtoupper(substr($nameParts[0], 0, 1) . substr(end($nameParts), 0, 1))
            : strtoupper(substr($user->name, 0, 2));

        $firstName = explode(' ', trim($user->name))[0] ?? 'The engineer';

        return $this->successResponse([
            'id' => (int) $engineer->id,
            'name' => $user->name,
            'initials' => $initials,
            'slug' => $engineer->slug,
            'avatar_url' => $user->avatar,
            'avatarUrl' => $user->avatar,
            'bio' => $engineer->bio ?? "Certified mobile leisure vehicle engineer covering {$engineer->service_area}.",
            'service_area' => $engineer->service_area,
            'rating' => (float) $engineer->average_rating,
            'completed_jobs_count' => (int) $engineer->jobs_completed,
            'qualifications' => $engineer->qualifications ?? [],
            'is_available' => (bool) $engineer->is_available,
            'eyebrow' => "YOU'RE BOOKING WITH",
            'badgeText' => "booked via QR link",
            'fallbackNotice' => "{$firstName} will be offered this job first. If he can't take it, we'll arrange another certified MCS engineer for you.",
        ], 'Engineer public profile retrieved successfully.');
    }
}
