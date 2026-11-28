<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Mail\EngineerApplicationRejectedMail;
use App\Mail\EngineerWelcomeMail;
use App\Models\Engineer;
use App\Models\EngineerApplication;
use App\Models\EngineerSchedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AdminApplicationWebController extends Controller
{
    /**
     * List incoming partner applications.
     */
    public function applications(Request $request)
    {
        $status = $request->get('status', 'all');
        $query = EngineerApplication::latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $applications = $query->paginate(15)->withQueryString();

        return view('admin.applications', compact('applications', 'status'));
    }

    /**
     * View detailed application dossier.
     */
    public function showApplication(int $id)
    {
        $application = EngineerApplication::findOrFail($id);
        return view('admin.application-detail', compact('application'));
    }

    /**
     * 1-Click Approve Application: create user, engineer record, schedules, and send invitation.
     */
    public function approveApplication(int $id)
    {
        $application = EngineerApplication::findOrFail($id);

        if ($application->status === 'approved') {
            return back()->with('error', 'This application is already approved.');
        }

        DB::transaction(function () use ($application) {
            $tempPassword = Str::random(12);
            $onboardingToken = Str::random(60);

            $user = User::updateOrCreate(
                ['email' => $application->email],
                [
                    'name' => $application->name,
                    'phone' => $application->phone,
                    'role' => 'engineer',
                    'password' => Hash::make($tempPassword),
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'onboarding_token' => $onboardingToken,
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

            $engineer = Engineer::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'slug' => $slug,
                    'service_area' => $application->service_area ?? ($application->postcode . ' & Surrounding Areas'),
                    'service_radius_miles' => $application->radius_miles ?? 35,
                    'postcode' => substr(trim($application->postcode), 0, 15),
                    'latitude' => $coords['lat'] ?? 53.8008,
                    'longitude' => $coords['lng'] ?? -1.5491,
                    'qualifications' => $application->qualifications ?? ['Certified Mobile Engineer'],
                    'insurance_expiry' => now()->addYear(),
                    'is_available' => true,
                    'acceptance_rate' => 0.0,
                    'on_time_rate' => 0.0,
                    'average_rating' => 0.0,
                    'jobs_completed' => 0,
                ]
            );

            if (empty($engineer->slug)) {
                $engineer->update(['slug' => $slug]);
            }

            // Seed initial schedules (Mon-Fri 08:00-18:00) if not exists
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

            $application->update([
                'status' => 'approved',
                'reviewed_at' => now(),
            ]);

            try {
                Mail::to($user->email)->send(new EngineerWelcomeMail($user, $onboardingToken));
            } catch (\Exception $e) {
                Log::warning("Failed to send welcome email to {$user->email}: " . $e->getMessage());
            }

            Log::info('Engineer application approved', [
                'application_id' => $application->id,
                'user_id' => $user->id,
                'engineer_id' => $engineer->id,
                'email' => $user->email,
            ]);
        });

        return back()->with('success', "Application approved! Account created for {$application->name}.");
    }

    /**
     * Reject partner application with reason.
     */
    public function rejectApplication(Request $request, int $id)
    {
        $application = EngineerApplication::findOrFail($id);
        $reason = $request->get('notes', 'Application rejected by administrator.');

        $application->update([
            'status' => 'rejected',
            'admin_notes' => $reason,
            'reviewed_at' => now(),
        ]);

        try {
            Mail::to($application->email)->send(new EngineerApplicationRejectedMail($application, $reason));
        } catch (\Exception $e) {
            Log::warning("Failed to send rejection email to {$application->email}: " . $e->getMessage());
        }

        Log::info('Engineer application rejected', [
            'application_id' => $application->id,
            'reason' => $reason,
        ]);

        return back()->with('info', "Application for {$application->name} has been rejected.");
    }
}
