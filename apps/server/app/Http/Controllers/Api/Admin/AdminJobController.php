<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Mail\EngineerJobAssignedMail;
use App\Models\Engineer;
use App\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AdminJobController extends Controller
{
    /**
     * List all service jobs with filtering and search.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Job::with([
            'booking.vehicle',
            'engineer.user',
            'checklistResponses',
            'photos',
            'review',
        ])->latest();

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('engineer_id')) {
            $query->where('engineer_id', $request->engineer_id);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->whereHas('booking', function ($bq) use ($s) {
                    $bq->where('reference', 'like', "%{$s}%")
                       ->orWhere('customer_name', 'like', "%{$s}%")
                       ->orWhere('customer_postcode', 'like', "%{$s}%");
                })->orWhereHas('engineer.user', function ($eq) use ($s) {
                    $eq->where('name', 'like', "%{$s}%");
                });
            });
        }

        $jobs = $query->paginate($request->query('per_page', 15));

        return $this->paginatedResponse($jobs, 'Service jobs retrieved.');
    }

    /**
     * Get job detail.
     */
    public function show(int $id): JsonResponse
    {
        $job = Job::with([
            'booking.items.service',
            'booking.vehicle',
            'engineer.user',
            'checklistResponses.inspectionItem',
            'photos',
            'earning',
            'review',
        ])->find($id);

        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        return $this->successResponse($job, 'Job details retrieved.');
    }

    /**
     * Update job status or assign engineer.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $job = Job::find($id);
        if (!$job) {
            return $this->errorResponse('Job not found.', 404);
        }

        $validated = $request->validate([
            'status' => ['sometimes', 'string', 'in:new,accepted,in_progress,completed,declined,cancelled'],
            'engineer_id' => ['sometimes', 'nullable', 'exists:engineers,id'],
            'engineer_notes' => ['sometimes', 'nullable', 'string'],
        ]);

        $originalEngineerId = $job->engineer_id;
        $job->update($validated);

        if (!empty($validated['engineer_id']) && $validated['engineer_id'] != $originalEngineerId) {
            $job->booking?->update(['status' => 'assigned']);
            $engineer = Engineer::with('user')->find($validated['engineer_id']);
            if ($engineer && $engineer->user && $engineer->user->email) {
                try {
                    Mail::to($engineer->user->email)->send(new EngineerJobAssignedMail($engineer, $job));
                } catch (\Throwable $e) {
                    Log::warning("Failed to dispatch EngineerJobAssignedMail for job #{$job->id}: " . $e->getMessage());
                }
            }
        } elseif (!empty($validated['status']) && $job->booking) {
            $bookingStatus = match($validated['status']) {
                'new' => $job->engineer_id ? 'assigned' : 'pending',
                'accepted' => 'confirmed',
                'in_progress' => 'in_progress',
                'completed' => 'completed',
                'cancelled' => 'cancelled',
                'declined' => 'pending',
                default => null
            };
            if ($bookingStatus) {
                $job->booking->update(['status' => $bookingStatus]);
            }
        }

        return $this->successResponse($job->fresh(['booking', 'engineer.user']), 'Job updated successfully.');
    }

    /**
     * Download the official 4-sheet PDF report.
     */
    public function downloadPdf(int $id, \App\Services\InspectionPdfService $pdfService)
    {
        $job = Job::with(['inspection'])->find($id);
        if (!$job || !$job->inspection) {
            return $this->errorResponse('No digital inspection exists for this job.', 404);
        }

        $ref = $job->booking?->reference ?? 'JOB-' . str_pad((string) $job->id, 5, '0', STR_PAD_LEFT);
        $filename = "MCS_Inspection_Report_{$ref}.pdf";

        $pdfPath = $job->inspection->pdf_path;
        if ($pdfPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($pdfPath)) {
            return \Illuminate\Support\Facades\Storage::disk('public')->download($pdfPath, $filename, [
                'Content-Type' => 'application/pdf',
            ]);
        }

        $binary = $pdfService->outputPdf($job->inspection);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Send or resend official inspection report with PDF attachment to customer.
     */
    public function emailReport(Request $request, int $id)
    {
        $job = Job::with([
            'booking.vehicle',
            'booking.items.service',
            'engineer.user',
            'inspection',
            'review',
        ])->find($id);

        if (!$job || !$job->inspection) {
            return $this->errorResponse('Cannot send email: No digital inspection exists for this job.', 404);
        }

        $validated = $request->validate([
            'email' => ['nullable', 'email'],
            'custom_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $recipientEmail = !empty($validated['email']) ? $validated['email'] : $job->booking?->customer_email;
        if (empty($recipientEmail)) {
            return $this->errorResponse('No recipient customer email address found for this booking.', 422);
        }

        Mail::to($recipientEmail)
            ->send(new \App\Mail\InspectionReportSharedMail($job, $validated['custom_notes'] ?? null, $job->review));

        $job->inspection->update([
            'last_emailed_at' => now(),
            'last_emailed_to' => $recipientEmail,
        ]);

        return $this->successResponse([
            'recipient' => $recipientEmail,
            'emailed_at' => now()->toIso8601String(),
        ], "Inspection report successfully emailed to {$recipientEmail}.");
    }
}
