<?php

namespace App\Http\Controllers\Api\Engineer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Engineer\CompleteJobRequest;
use App\Http\Requests\Engineer\DeclineJobRequest;
use App\Http\Requests\Engineer\UploadPhotoRequest;
use App\Http\Resources\JobChecklistResponseResource;
use App\Http\Resources\JobDetailResource;
use App\Http\Resources\JobPhotoResource;
use App\Mail\CustomerEngineerAcceptedMail;
use App\Exceptions\PaymentException;
use App\Models\ContactMessage;
use App\Models\Earning;
use App\Models\Job;
use App\Models\JobChecklistResponse;
use App\Models\JobPhoto;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Services\StripePaymentService;
use App\Services\InspectionFormResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use App\Services\JobCompletionService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EngineerJobController extends Controller
{
    public function __construct(
        protected StripePaymentService $stripeService,
        protected InspectionFormResolver $inspectionResolver,
        protected JobCompletionService $completionService
    ) {}

    /**
     * List engineer jobs with optional tab filter.
     */
    public function index(Request $request): JsonResponse
    {
        $engineer = $request->user()->engineer;

        $query = Job::where('engineer_id', $engineer->id)
            ->with(['booking.items.service', 'booking.vehicle', 'earning', 'review', 'latestRepairQuote.items', 'repairAppointment', 'repairProof'])
            ->orderByDesc('created_at');

        $tab = $request->query('tab') ?? $request->query('status');
        if ($tab && in_array($tab, ['new', 'accepted', 'in_progress', 'completed'])) {
            if ($tab === 'accepted') {
                $query->whereIn('status', ['accepted', 'quote_sent', 'quote_declined', 'quote_paid', 'repair_booked']);
            } elseif ($tab === 'in_progress') {
                $query->whereIn('status', ['in_progress', 'awaiting_mcs_signoff']);
            } else {
                $query->where('status', $tab);
            }
        }

        $jobs = $query->paginate($request->query('per_page', 10));

        $jobs->getCollection()->transform(function ($job) {
            return new JobDetailResource($job);
        });

        return $this->paginatedResponse($jobs, 'Jobs retrieved successfully.');
    }

    /**
     * View full single job detail.
     */
    public function show(int $id, Request $request): JsonResponse
    {
        $job = Job::with(['booking.items.service', 'booking.vehicle', 'checklistResponses', 'photos', 'earning', 'review', 'latestRepairQuote.items', 'repairAppointment', 'repairProof'])
            ->find($id);

        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        Gate::authorize('view', $job);

        $this->inspectionResolver->ensureInspectionExists($job);
        $job->loadMissing(['checklistResponses', 'review']);

        return $this->successResponse(new JobDetailResource($job), 'Job detail retrieved.');
    }

    /**
     * Accept a newly assigned job.
     */
    public function accept(int $id, Request $request): JsonResponse
    {
        $job = Job::find($id);
        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        Gate::authorize('update', $job);

        if ($job->status !== 'new') {
            return $this->errorResponse("Job cannot be accepted from current status: {$job->status}", 400);
        }

        $job->update([
            'status' => 'accepted',
            'accepted_at' => now(),
        ]);

        if ($job->booking) {
            $job->booking->update(['status' => 'confirmed']);
        }

        $engineer = $request->user()->engineer;
        $engineer?->syncPerformanceMetrics();

        // Notify customer that the engineer confirmed the appointment
        if ($job->booking && !empty($job->booking->customer_email) && $engineer) {
            try {
                Mail::to($job->booking->customer_email)->send(new CustomerEngineerAcceptedMail($job->booking, $engineer));
            } catch (\Throwable $e) {
                Log::warning("Failed to dispatch CustomerEngineerAcceptedMail for booking #{$job->booking->id}: " . $e->getMessage());
            }
        }

        // Ensure digital inspection is initialized for this job
        $this->inspectionResolver->ensureInspectionExists($job);
        $job->load(['booking.items.service', 'booking.vehicle', 'checklistResponses', 'photos', 'earning', 'review']);

        Log::info('Job accepted by engineer', [
            'job_id' => $job->id,
            'engineer_id' => $job->engineer_id,
            'booking_id' => $job->booking_id,
        ]);

        return $this->successResponse(new JobDetailResource($job), 'Job accepted successfully.');
    }

    /**
     * Decline an assigned job with reason.
     */
    public function decline(int $id, DeclineJobRequest $request): JsonResponse
    {
        $job = Job::find($id);
        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        Gate::authorize('update', $job);

        if ($job->status !== 'new') {
            return $this->errorResponse("Only new jobs can be declined.", 400);
        }

        $engineer = $request->user()->engineer;
        $reason = $request->input('reason', 'Declined by engineer');

        $job->update([
            'status' => 'declined',
            'decline_reason' => $reason,
            'declined_by_engineer_id' => $engineer?->id,
            'engineer_id' => null, // Release back to matching pool or admin
        ]);

        if ($job->booking) {
            $job->booking->update(['status' => 'pending']);
        }

        $engineer?->syncPerformanceMetrics();

        Log::info('Job declined by engineer', [
            'job_id' => $job->id,
            'declined_by_engineer_id' => $engineer?->id,
            'reason' => $reason,
        ]);

        // Notify Admin immediately so the declined job can be reassigned
        try {
            $adminEmail = \App\Models\SiteSetting::get('admin_notification_email')
                ?: \App\Support\Company::email();
            if (!empty($adminEmail)) {
                $job->loadMissing(['booking']);
                $engineer?->loadMissing(['user']);
                Mail::to($adminEmail)->send(new \App\Mail\EngineerJobDeclinedAdminMail($job, $engineer, $reason));
            }
        } catch (\Throwable $e) {
            Log::warning("Failed to dispatch EngineerJobDeclinedAdminMail for job #{$job->id}: " . $e->getMessage());
        }

        return $this->successResponse(null, 'Job declined and returned to dispatch pool.');
    }

    /**
     * Report an issue with an appointment.
     */
    public function reportIssue(int $id, Request $request): JsonResponse
    {
        $job = Job::find($id);
        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        $request->validate([
            'category' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $user = $request->user();

        ContactMessage::create([
            'name' => $user->name ?? 'Engineer',
            'email' => $user->email,
            'phone' => $user->phone ?? '',
            'message' => "JOB ISSUE REPORTED [Job #{$job->id} / Ref {$job->booking?->reference}]\nCategory: {$request->category}\nDetails: {$request->description}",
        ]);

        Log::warning("Engineer reported issue for Job #{$job->id}: {$request->category} - {$request->description}");

        return $this->successResponse(null, 'Issue reported to operations team successfully.');
    }

    /**
     * Start work on accepted job (transitions to in_progress).
     */
    public function start(int $id, Request $request): JsonResponse
    {
        $job = Job::find($id);
        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        Gate::authorize('update', $job);

        if ($job->status !== 'accepted') {
            return $this->errorResponse('Job must be accepted before starting.', 400);
        }

        $job->loadMissing('booking');
        $scheduledDate = $job->booking?->preferred_date;

        $bypassValidation = filter_var(SiteSetting::get('bypass_inspection_validation', false), FILTER_VALIDATE_BOOLEAN)
            || filter_var(SiteSetting::get('bypass_job_start_date_restriction', false), FILTER_VALIDATE_BOOLEAN);

        if (!$bypassValidation && $scheduledDate && Carbon::parse($scheduledDate)->startOfDay()->isAfter(Carbon::today()->startOfDay())) {
            return $this->errorResponse(
                'This job is scheduled for ' . Carbon::parse($scheduledDate)->format('l, j F Y') . '. You cannot start it before the scheduled date.',
                422
            );
        }

        $job->update([
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        if ($job->booking) {
            $job->booking->update(['status' => 'in_progress']);
        }

        $job->load(['booking.items.service', 'booking.vehicle', 'earning', 'checklistResponses', 'photos', 'review']);

        Log::info('Job started by engineer', [
            'job_id' => $job->id,
            'engineer_id' => $job->engineer_id,
            'booking_id' => $job->booking_id,
        ]);

        return $this->successResponse(new JobDetailResource($job), 'Job marked as in progress.');
    }


    /**
     * Upload photo proof of work.
     */
    public function uploadPhoto(int $id, UploadPhotoRequest $request): JsonResponse
    {
        $job = Job::find($id);
        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        Gate::authorize('update', $job);

        $file = $request->file('photo');
        $path = $file->store("job-photos/{$job->id}", 'public');

        $photo = JobPhoto::create([
            'job_id' => $job->id,
            'photo_url' => Storage::url($path),
            'caption' => $request->caption,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
        ]);

        return $this->successResponse(new JobPhotoResource($photo), 'Photo uploaded successfully.', 201);
    }

    /**
     * Delete an uploaded photo proof.
     */
    public function deletePhoto(int $id, int $photoId, Request $request): JsonResponse
    {
        $job = Job::find($id);
        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        Gate::authorize('update', $job);

        $photo = JobPhoto::where('id', $photoId)
            ->where('job_id', $job->id)
            ->first();

        if (!$photo) {
            return $this->errorResponse('Photo not found.', 404);
        }

        $photo->delete();

        return $this->successResponse(null, 'Photo removed.');
    }

    /**
     * Complete job: verify checklist, capture Stripe funds, generate earning, generate review token.
     */
    public function complete(int $id, CompleteJobRequest $request): JsonResponse
    {
        $engineer = $request->user()->engineer;

        $job = Job::with(['booking', 'checklistResponses'])->find($id);

        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        Gate::authorize('update', $job);

        if ($job->status === 'completed') {
            return $this->errorResponse('Job is already marked as completed.', 400);
        }

        // Ensure inspection is initialized and enforce 10-rule submit gate per §9
        $inspection = $this->inspectionResolver->ensureInspectionExists($job);
        if ($inspection) {
            $eval = $this->inspectionResolver->evaluateSubmitGate($job, $inspection);
            if (!$eval['passes']) {
                return response()->json([
                    'success' => false,
                    'message' => "{$eval['total_problems']} things to finish before you can submit",
                    'errors' => [
                        'problems' => $eval['problems'],
                        'groups' => $eval['problems'],
                    ],
                ], 422);
            }

            $inspection->update([
                'status' => 'submitted',
                'submitted_at' => now(),
            ]);
        }

        $captureAmount = null;
        if ($request->filled('final_amount')) {
            $requestedAmount = (float) $request->final_amount;
            $authorizedAmount = (float) ($job->booking ? $job->booking->total_amount : 0.00);
            if ($requestedAmount > $authorizedAmount) {
                return $this->errorResponse("Final amount (£" . number_format($requestedAmount, 2) . ") cannot exceed the pre-authorized hold of £" . number_format($authorizedAmount, 2) . ".", 422);
            }
            $captureAmount = $requestedAmount;
        }

        try {
            $result = $this->completionService->completeJob(
                $job,
                $engineer,
                $captureAmount,
                $request->engineer_notes
            );

            $job->load(['booking.items.service', 'booking.vehicle', 'earning', 'checklistResponses', 'photos', 'review']);

            return $this->successResponse([
                'job' => new JobDetailResource($job),
                'review_token' => $result['review_token'],
            ], 'Job completed successfully! Payment captured and earnings credited.');
        } catch (PaymentException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }
}
