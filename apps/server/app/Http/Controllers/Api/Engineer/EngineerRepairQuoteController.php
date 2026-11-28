<?php

namespace App\Http\Controllers\Api\Engineer;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Services\RepairQuoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EngineerRepairQuoteController extends Controller
{
    public function __construct(
        protected RepairQuoteService $quoteService
    ) {}

    /**
     * Get repair quote data and history for a job.
     */
    public function show(int $jobId, Request $request): JsonResponse
    {
        $job = Job::with(['latestRepairQuote.items', 'repairQuotes.items', 'repairAppointment', 'repairProof'])->find($jobId);

        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        Gate::authorize('view', $job);

        $latestQuote = $job->latestRepairQuote;

        return $this->successResponse([
            'job_id' => $job->id,
            'status' => $job->status,
            'booking_reference' => $job->booking?->reference,
            'customer' => [
                'name' => $job->booking?->customer_name,
                'email' => $job->booking?->customer_email,
                'phone' => $job->booking?->customer_phone,
                'address' => $job->booking?->customer_address,
                'postcode' => $job->booking?->customer_postcode,
                'notes' => $job->booking?->notes,
            ],
            'vehicle' => $job->booking?->vehicle,
            'callout_charge_paid' => 75.00,
            'latest_quote' => $latestQuote,
            'quotes_history' => $job->repairQuotes,
            'appointment' => $job->repairAppointment,
            'proof' => $job->repairProof,
        ], 'Repair quote details retrieved.');
    }

    /**
     * Calculate quote totals on the fly without saving.
     */
    public function calculate(int $jobId, Request $request): JsonResponse
    {
        $job = Job::find($jobId);
        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        Gate::authorize('view', $job);

        $validated = $request->validate([
            'parts' => 'array',
            'parts.*.description' => 'required|string',
            'parts.*.cost_price' => 'required|numeric|min:0',
            'parts.*.receipt_url' => 'nullable|string',
            'delivery' => 'array',
            'delivery.*.description' => 'nullable|string',
            'delivery.*.cost_price' => 'required|numeric|min:0',
            'delivery.*.receipt_url' => 'nullable|string',
            'labour' => 'array',
            'labour.*.description' => 'required|string',
            'labour.*.hours' => 'required|numeric|min:0.25',
            'labour.*.hourly_rate' => 'nullable|numeric|min:0',
        ]);

        $calculation = $this->quoteService->calculate(
            $validated['parts'] ?? [],
            $validated['delivery'] ?? [],
            $validated['labour'] ?? []
        );

        return $this->successResponse($calculation, 'Quote calculation completed.');
    }

    /**
     * Save and send quote (version 1 or version 2) to customer.
     */
    public function store(int $jobId, Request $request): JsonResponse
    {
        $job = Job::find($jobId);
        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        Gate::authorize('update', $job);

        $validated = $request->validate([
            'version' => 'nullable|integer|min:1',
            'parts' => 'array',
            'parts.*.description' => 'required|string',
            'parts.*.cost_price' => 'required|numeric|min:0',
            'parts.*.receipt_url' => 'nullable|string',
            'delivery' => 'array',
            'delivery.*.description' => 'nullable|string',
            'delivery.*.cost_price' => 'required|numeric|min:0',
            'delivery.*.receipt_url' => 'nullable|string',
            'labour' => 'array',
            'labour.*.description' => 'required|string',
            'labour.*.hours' => 'required|numeric|min:0.25',
            'labour.*.hourly_rate' => 'nullable|numeric|min:0',
        ]);

        $version = $validated['version'] ?? 1;
        if (!$version || $version <= 1) {
            // Determine version automatically if quote already declined
            $latest = $job->latestRepairQuote;
            if ($latest && $latest->status === 'declined') {
                $version = $latest->version + 1;
            } else {
                $version = 1;
            }
        }

        $quote = $this->quoteService->saveAndSendQuote($job, $validated, $version);

        return $this->successResponse($quote, 'Repair quote sent to customer successfully.');
    }

    /**
     * Upload an item receipt or parts invoice photo.
     */
    public function uploadReceipt(int $jobId, Request $request): JsonResponse
    {
        $job = Job::find($jobId);
        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        Gate::authorize('update', $job);

        $request->validate([
            'file' => 'required|file|mimes:jpeg,png,jpg,webp,pdf|max:10240',
        ]);

        $path = $request->file('file')->store('repair-receipts', 'public');
        $url = Storage::url($path);

        return $this->successResponse([
            'url' => $url,
            'path' => $path,
        ], 'Receipt uploaded successfully.');
    }

    /**
     * Book repair appointment (Figma Frame R2).
     */
    public function bookRepair(int $jobId, Request $request): JsonResponse
    {
        $job = Job::find($jobId);
        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        Gate::authorize('update', $job);

        $validated = $request->validate([
            'scheduled_date' => 'required|date|after_or_equal:today',
            'time_slot' => 'required|in:morning,afternoon',
            'notes' => 'nullable|string',
        ]);

        $appointment = $this->quoteService->bookAppointment(
            $job,
            $validated['scheduled_date'],
            $validated['time_slot'],
            $validated['notes'] ?? null
        );

        return $this->successResponse($appointment, 'Repair appointment booked successfully.');
    }

    /**
     * Submit proof of completed repair (Figma Frame R3).
     */
    public function submitProof(int $jobId, Request $request): JsonResponse
    {
        $job = Job::find($jobId);
        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        Gate::authorize('update', $job);

        $validated = $request->validate([
            'video_url' => 'nullable|string',
            'photos' => 'nullable|array',
            'photos.*' => 'string',
            'photo_files' => 'nullable|array',
            'photo_files.*' => 'image|max:10240',
            'customer_confirmed' => 'required|boolean',
            'engineer_notes' => 'nullable|string',
            'video_file' => 'nullable|file|mimes:mp4,mov,avi,webm|max:2097152', // 2GB
        ]);

        $videoUrl = $validated['video_url'] ?? null;
        if ($request->hasFile('video_file')) {
            $path = $request->file('video_file')->store('repair-proofs/videos', 'public');
            $videoUrl = Storage::url($path);
        }

        $photoUrls = $validated['photos'] ?? [];
        if ($request->hasFile('photo_files')) {
            foreach ($request->file('photo_files') as $file) {
                $path = $file->store('repair-proofs/photos', 'public');
                $photoUrls[] = Storage::url($path);
            }
        }

        $proof = $this->quoteService->submitProof(
            $job,
            $videoUrl,
            $photoUrls,
            (bool) $validated['customer_confirmed'],
            $validated['engineer_notes'] ?? null
        );

        return $this->successResponse($proof, 'Repair completed and submitted for MCS check.');
    }
}

