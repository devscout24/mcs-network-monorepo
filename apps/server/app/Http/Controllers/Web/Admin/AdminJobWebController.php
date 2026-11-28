<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Engineer;
use App\Models\Job;
use App\Services\InspectionPdfService;
use Illuminate\Http\Request;

class AdminJobWebController extends Controller
{
    /**
     * List all service jobs with lifecycle filters and search.
     */
    public function jobs(Request $request)
    {
        $status = $request->get('status', 'all');
        $search = $request->get('search');

        $query = Job::with(['booking.vehicle', 'engineer.user', 'inspection'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('booking', function ($bq) use ($search) {
                    $bq->where('reference', 'like', "%{$search}%")
                       ->orWhere('customer_name', 'like', "%{$search}%")
                       ->orWhere('customer_postcode', 'like', "%{$search}%");
                })->orWhereHas('engineer.user', function ($eq) use ($search) {
                    $eq->where('name', 'like', "%{$search}%");
                });
            });
        }

        $jobs = $query->paginate(15)->withQueryString();
        $engineers = Engineer::with('user')->whereHas('user', fn($q) => $q->where('is_active', true))->get();

        return view('admin.jobs', compact('jobs', 'engineers', 'status', 'search'));
    }

    /**
     * View detailed service job record.
     */
    public function showJob(int $id)
    {
        $job = Job::with([
            'booking.items.service',
            'booking.vehicle',
            'engineer.user',
            'checklistResponses',
            'photos',
            'earning',
            'review',
            'referredEngineer.user',
            'inspection',
            'repairQuotes.items',
            'repairAppointment',
            'repairProof.signedOffBy',
        ])->findOrFail($id);

        return view('admin.job-detail', compact('job'));
    }

    /**
     * Read-only digital inspection dossier viewer (4 sheets).
     */
    public function showInspection(int $id)
    {
        $job = Job::with([
            'booking.vehicle',
            'engineer.user',
            'inspection.form.sections.items',
            'inspection.responses.inspectionItem',
            'inspection.signatures',
            'inspection.dampReadings',
            'inspection.dampIcons',
            'photos',
        ])->findOrFail($id);

        $inspection = $job->inspection;
        if (!$inspection) {
            return back()->with('error', 'No digital inspection has been initiated for this job yet.');
        }

        $isCaravan = ($inspection->vehicle_type === 'caravan' || ($inspection->form && $inspection->form->key === 'caravan'));
        $responses = $inspection->responses->keyBy('inspection_item_id');
        $signatures = $inspection->signatures->keyBy('role');

        return view('admin.jobs.inspection', compact('job', 'inspection', 'isCaravan', 'responses', 'signatures'));
    }

    /**
     * Download the official 4-sheet PDF report.
     */
    public function downloadInspectionPdf(int $id, InspectionPdfService $pdfService)
    {
        $job = Job::with(['inspection'])->findOrFail($id);

        if (!$job->inspection) {
            return back()->with('error', 'No digital inspection exists for this job.');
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
    public function emailInspectionReport(Request $request, int $id, InspectionPdfService $pdfService)
    {
        $job = Job::with([
            'booking.vehicle',
            'booking.items.service',
            'engineer.user',
            'inspection',
            'review',
        ])->findOrFail($id);

        if (!$job->inspection) {
            return back()->with('error', 'Cannot send email: No digital inspection exists for this job.');
        }

        $validated = $request->validate([
            'email' => ['nullable', 'email'],
            'custom_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $recipientEmail = !empty($validated['email']) ? $validated['email'] : $job->booking?->customer_email;
        if (empty($recipientEmail)) {
            return back()->with('error', 'No recipient customer email address found for this booking.');
        }

        \Illuminate\Support\Facades\Mail::to($recipientEmail)
            ->send(new \App\Mail\InspectionReportSharedMail($job, $validated['custom_notes'] ?? null, $job->review));

        $job->inspection->update([
            'last_emailed_at' => now(),
            'last_emailed_to' => $recipientEmail,
        ]);

        return back()->with('success', "Inspection report successfully emailed to {$recipientEmail}.");
    }

    /**
     * Senior MCS Network Admin checks repair proof and signs off.
     */
    public function signOffRepair(Request $request, int $id, \App\Services\RepairQuoteService $repairService)
    {
        $job = Job::with(['repairProof', 'latestRepairQuote', 'earning'])->findOrFail($id);
        $admin = $request->user();

        $validated = $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $repairService->adminSignOff($job, $admin, $validated['admin_notes'] ?? null);

        return back()->with('success', "Repair job #{$job->id} verified, signed off, and engineer funds released.");
    }

    /**
     * Head engineer / admin approves a completed inspection job.
     */
    public function verifyJob(Request $request, int $id)
    {
        $job = Job::findOrFail($id);
        $job->update([
            'status' => 'completed',
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'rejection_reason' => null,
        ]);

        return back()->with('success', "Job #{$job->id} approved and signed off.");
    }

    /**
     * Reject a job back to the engineer with a reason.
     */
    public function rejectJob(Request $request, int $id)
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:1000']]);
        $job = Job::findOrFail($id);
        $job->update([
            'status' => 'in_progress',
            'verified_by' => null,
            'verified_at' => null,
            'rejection_reason' => $data['rejection_reason'],
        ]);

        return back()->with('success', "Job #{$job->id} sent back to the engineer.");
    }
}
