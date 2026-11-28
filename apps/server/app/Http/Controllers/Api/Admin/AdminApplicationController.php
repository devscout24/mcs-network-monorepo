<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Mail\EngineerApplicationRejectedMail;
use App\Mail\EngineerWelcomeMail;
use App\Models\Engineer;
use App\Models\EngineerApplication;
use App\Models\EngineerSchedule;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AdminApplicationController extends Controller
{
    /**
     * List engineer applications with status filter.
     */
    public function index(Request $request): JsonResponse
    {
        $query = EngineerApplication::query()->orderByDesc('created_at');

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        $applications = $query->paginate($request->query('per_page', 15));

        return $this->paginatedResponse($applications, 'Engineer applications retrieved.');
    }

    /**
     * View application detail.
     */
    public function show(int $id): JsonResponse
    {
        $application = EngineerApplication::find($id);

        if (!$application) {
            return $this->errorResponse('Application not found.', 404);
        }

        return $this->successResponse($application, 'Application detail retrieved.');
    }

    /**
     * Approve engineer application and onboard as an active engineer user.
     */
    public function approve(int $id, Request $request): JsonResponse
    {
        $application = EngineerApplication::find($id);

        if (!$application) {
            return $this->errorResponse('Application not found.', 404);
        }

        if ($application->status === 'approved') {
            return $this->errorResponse('This application has already been approved.', 422);
        }

        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
            'service_radius_miles' => ['nullable', 'integer', 'min:5', 'max:200'],
        ]);

        return DB::transaction(function () use ($application, $request) {
            $token = Str::random(60);

            // Create or update user
            $user = User::updateOrCreate(
                ['email' => $application->email],
                [
                    'name' => $application->name,
                    'phone' => $application->phone,
                    'role' => 'engineer',
                    'password' => Hash::make(Str::random(32)), // Temporary random password until set
                    'is_active' => true,
                    'onboarding_token' => $token,
                    'onboarding_token_expires_at' => now()->addDays(7),
                ]
            );

            $baseSlug = Str::slug($application->name);
            $slug = $baseSlug ?: 'engineer';
            $counter = 1;
            while (Engineer::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }

            $coords = app(\App\Services\AvailabilityService::class)->geocodePostcode((string) $application->postcode);

            // Create engineer profile if not exists
            $engineer = Engineer::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'slug' => $slug,
                    'service_area' => $application->postcode . ' & Surrounding Areas',
                    'service_radius_miles' => $request->input('service_radius_miles', 35),
                    'postcode' => substr(trim($application->postcode), 0, 15),
                    'latitude' => $coords['lat'] ?? 53.8008, // Fallback UK coordinates
                    'longitude' => $coords['lng'] ?? -1.5491,
                    'qualifications' => $application->qualifications ?? ['National Caravan Council (NCC) Certified', 'Gas Safe Registered'],
                    'insurance_expiry' => now()->addYear(),
                    'is_available' => true,
                    'acceptance_rate' => 0.00,
                    'on_time_rate' => 0.00,
                    'average_rating' => 0.00,
                    'jobs_completed' => 0,
                ]
            );

            if (empty($engineer->slug)) {
                $engineer->update(['slug' => $slug]);
            }

            // Seed initial schedules (Mon-Fri 08:00-18:00)
            if ($engineer->schedules()->count() === 0) {
                for ($day = 1; $day <= 5; $day++) {
                    EngineerSchedule::create([
                        'engineer_id' => $engineer->id,
                        'day_of_week' => $day,
                        'start_time' => '08:00:00',
                        'end_time' => '18:00:00',
                        'is_available' => true,
                    ]);
                }
            }

            // Mark application approved
            $application->update([
                'status' => 'approved',
                'admin_notes' => $request->input('admin_notes', $application->admin_notes),
                'reviewed_at' => now(),
            ]);

            // Dispatch welcome invitation email
            Mail::to($user->email)->send(new EngineerWelcomeMail($user, $token));

            return $this->successResponse([
                'application' => $application,
                'user_id' => $user->id,
                'engineer_id' => $engineer->id,
                'onboarding_token' => $token,
            ], "Application approved. Onboarding welcome email sent to {$user->email}.");
        });
    }

    /**
     * Reject engineer application.
     */
    public function reject(int $id, Request $request): JsonResponse
    {
        $application = EngineerApplication::find($id);

        if (!$application) {
            return $this->errorResponse('Application not found.', 404);
        }

        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $application->update([
            'status' => 'rejected',
            'admin_notes' => $request->input('admin_notes', $application->admin_notes),
            'reviewed_at' => now(),
        ]);

        try {
            Mail::to($application->email)->send(new EngineerApplicationRejectedMail($application, $application->admin_notes));
        } catch (\Exception $e) {
            Log::warning("Failed to send rejection email to {$application->email}: " . $e->getMessage());
        }

        return $this->successResponse($application, 'Application marked as rejected.');
    }
}
