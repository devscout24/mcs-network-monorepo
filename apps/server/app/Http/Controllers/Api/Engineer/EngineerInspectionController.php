<?php

namespace App\Http\Controllers\Api\Engineer;

use App\Exceptions\PaymentException;
use App\Http\Controllers\Controller;
use App\Http\Resources\JobInspectionResource;
use App\Models\Earning;
use App\Models\InspectionForm;
use App\Models\Job;
use App\Models\JobChecklistResponse;
use App\Models\JobInspection;
use App\Models\JobPhoto;
use App\Models\JobSignature;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Services\InspectionFormResolver;
use App\Services\StripePaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use App\Services\JobCompletionService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class EngineerInspectionController extends Controller
{
    public function __construct(
        protected InspectionFormResolver $inspectionResolver,
        protected JobCompletionService $completionService
    ) {}

    /**
     * Resolve the Job and ensure it belongs to the authenticated engineer.
     */
    protected function getEngineerJob(int $id, Request $request): Job
    {
        $job = Job::findOrFail($id);

        Gate::authorize('view', $job);

        return $job;
    }

    /**
     * GET /api/engineer/jobs/{id}/inspection
     * Retrieve full digital inspection form data and checkpoints matching §7.4.
     */
    public function show(int $id, Request $request): JsonResponse
    {
        $job = $this->getEngineerJob($id, $request);

        $inspection = $this->inspectionResolver->ensureInspectionExists($job);
        if (!$inspection) {
            return $this->errorResponse('No inspection form applies to this service.', 404);
        }

        $inspection->load([
            'form.sections.items',
            'responses',
            'signatures',
            'dampReadings',
            'dampIcons',
            'job.photos',
            'job.booking.vehicle',
            'job.booking.items.service',
        ]);

        return $this->successResponse(new JobInspectionResource($inspection), 'Inspection details retrieved.');
    }

    /**
     * PATCH /api/engineer/jobs/{id}/inspection
     * Partial autosave. Must be safe to call frequently (~800ms debounce).
     */
    public function update(int $id, Request $request): JsonResponse
    {
        $job = $this->getEngineerJob($id, $request);
        $inspection = $this->inspectionResolver->ensureInspectionExists($job);
        if (!$inspection) {
            return $this->errorResponse('No inspection form found for this job.', 404);
        }

        if ($request->has('eicr')) {
            $eicrRaw = strtolower(trim((string) $request->eicr));
            if ($eicrRaw === 'n/a') {
                $eicrRaw = 'na';
            }
            $request->merge(['eicr' => $eicrRaw === '' ? null : $eicrRaw]);
        }

        $validated = $request->validate([
            'vin' => 'nullable|string|max:100',
            'mileage' => 'nullable|string|max:50',
            'registration' => 'nullable|string|max:50',
            'testing_technician_name' => 'nullable|string|max:100',
            'eicr' => 'nullable|string|in:yes,no,na',
            'observations' => 'nullable|array|max:10',
            'observations.*.text' => 'nullable|string|max:255',
            'observations.*.repaired' => 'nullable|boolean',
            'handover_checks' => 'nullable|array',
            'test_readings' => 'nullable|array',
            'safety_dates' => 'nullable|array',
            'tyres' => 'nullable|array',
            'torque' => 'nullable|array',
            'damp_comments' => 'nullable|string',
            'meter_conditions' => 'nullable|array',
        ]);

        $inspection->update($validated);

        // Sync registration to vehicle if updated
        if ($request->has('registration') && $job->booking?->vehicle) {
            $job->booking->vehicle->update(['registration_number' => $request->registration]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Inspection autosaved.',
            'data' => [
                'saved_at' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * POST /api/engineer/jobs/{id}/inspection/checklist
     * Bulk upsert checklist responses.
     */
    public function saveChecklist(int $id, Request $request): JsonResponse
    {
        $job = $this->getEngineerJob($id, $request);
        $inspection = $this->inspectionResolver->ensureInspectionExists($job);
        if (!$inspection) {
            return $this->errorResponse('No inspection form found for this job.', 404);
        }

        $request->validate([
            'items' => 'required|array',
            'items.*.inspection_item_id' => 'nullable|integer',
            'items.*.id' => 'nullable|integer',
            'items.*.status' => 'required|string|in:pending,pass,fail,na,rectified,yes,no,advisory',
            'items.*.notes' => 'nullable|string',
        ]);

        foreach ($request->input('items', []) as $item) {
            $query = JobChecklistResponse::where('job_id', $job->id);

            if (!empty($item['inspection_item_id'])) {
                $query->where('inspection_item_id', $item['inspection_item_id']);
            } elseif (!empty($item['id'])) {
                $query->where('id', $item['id']);
            } else {
                continue;
            }

            $query->update([
                'status' => $item['status'],
                'notes' => $item['notes'] ?? null,
                'job_inspection_id' => $inspection->id,
            ]);
        }

        return $this->successResponse(null, 'Checklist responses updated successfully.');
    }

    /**
     * POST /api/engineer/jobs/{id}/inspection/checklist/{itemId}/photo
     * Upload photo for a specific checklist failure line.
     */
    public function uploadItemPhoto(int $id, int $itemId, Request $request): JsonResponse
    {
        $job = $this->getEngineerJob($id, $request);

        $request->validate([
            'photo' => 'required|image|max:10240', // 10MB
        ]);

        $path = $request->file('photo')->store('inspection-item-photos', 'public');

        $response = JobChecklistResponse::where('job_id', $job->id)
            ->where(function ($q) use ($itemId) {
                $q->where('inspection_item_id', $itemId)
                  ->orWhere('id', $itemId);
            })
            ->first();

        if ($response) {
            $response->update(['photo_path' => $path]);
        }

        $photoUrl = Storage::disk('public')->url($path);

        return $this->successResponse([
            'photo_url' => $photoUrl,
            'photo_path' => $path,
        ], 'Checklist line photo uploaded successfully.');
    }

    /**
     * PUT /api/engineer/jobs/{id}/inspection/damp/{view}
     * Wholesale replacement of readings and icons for the specified view.
     */
    public function saveDampView(int $id, string $view, Request $request): JsonResponse
    {
        $job = $this->getEngineerJob($id, $request);
        $inspection = $this->inspectionResolver->ensureInspectionExists($job);
        if (!$inspection) {
            return $this->errorResponse('No inspection form found for this job.', 404);
        }

        $cleanView = strtolower(trim($view));
        $validViews = ['front', 'rear', 'nearside', 'offside', 'ceiling', 'floor'];
        if (!in_array($cleanView, $validViews, true)) {
            return $this->errorResponse("Invalid damp survey view: {$view}", 422);
        }

        $request->validate([
            'readings' => 'nullable|array',
            'readings.*.x' => 'required|numeric|between:0,1',
            'readings.*.y' => 'required|numeric|between:0,1',
            'readings.*.value' => 'required|integer|between:0,99',
            'icons' => 'nullable|array',
            'icons.*.type' => 'required|string|in:window,windowsq,ac,acsq,fan,toilet,shower,notest',
            'icons.*.x' => 'required|numeric|between:0,1',
            'icons.*.y' => 'required|numeric|between:0,1',
            'icons.*.rotation' => 'nullable|integer|between:0,359',
            'icons.*.scale' => 'nullable|numeric|between:0.5,3.0',
        ]);

        DB::transaction(function () use ($inspection, $cleanView, $request) {
            // Replace readings
            $inspection->dampReadings()->where('view', $cleanView)->delete();
            foreach ($request->input('readings', []) as $r) {
                $val = (int) $r['value'];
                // Server-derived band per §5.7: 15 -> green, 20 -> amber, 30 -> red
                $band = $val >= 30 ? 'red' : ($val > 20 ? 'orange' : ($val > 15 ? 'amber' : 'green'));

                $inspection->dampReadings()->create([
                    'view' => $cleanView,
                    'x' => $r['x'],
                    'y' => $r['y'],
                    'value' => $val,
                    'band' => $band,
                ]);
            }

            // Replace icons
            $inspection->dampIcons()->where('view', $cleanView)->delete();
            foreach ($request->input('icons', []) as $icon) {
                $inspection->dampIcons()->create([
                    'view' => $cleanView,
                    'type' => $icon['type'],
                    'x' => $icon['x'],
                    'y' => $icon['y'],
                    'rotation' => $icon['rotation'] ?? 0,
                    'scale' => $icon['scale'] ?? 1.0,
                ]);
            }
        });

        return $this->successResponse(null, "Damp survey view '{$cleanView}' updated successfully.");
    }

    /**
     * POST /api/engineer/jobs/{id}/inspection/media
     * Upload proof photos or inspection video.
     */
    public function uploadMedia(int $id, Request $request): JsonResponse
    {
        $job = $this->getEngineerJob($id, $request);

        $request->validate([
            'file' => 'required|file|max:2097152', // 2GB (video walkaround proof)
            'caption' => 'nullable|string|max:255',
        ]);

        $uploaded = $request->file('file');
        $mime = $uploaded->getMimeType();
        $mediaType = str_starts_with((string) $mime, 'video') ? 'video' : 'photo';

        $path = $uploaded->store('job-media', 'public');
        $photoUrl = Storage::url($path);

        $photo = $job->photos()->create([
            'photo_url' => $photoUrl,
            'media_type' => $mediaType,
            'caption' => $request->caption,
            'file_size' => $uploaded->getSize(),
            'mime_type' => $mime,
        ]);

        return $this->successResponse([
            'id' => $photo->id,
            'media_type' => $photo->media_type,
            'url' => Storage::disk('public')->url($path),
            'photo_url' => $photoUrl,
            'caption' => $photo->caption,
        ], 'Media uploaded successfully.', 201);
    }

    /**
     * POST /api/engineer/jobs/{id}/inspection/media/chunk
     * Chunked upload endpoint for large (up to 2GB) walkaround videos.
     */
    public function uploadMediaChunk(int $id, Request $request): JsonResponse
    {
        $job = $this->getEngineerJob($id, $request);

        $validated = $request->validate([
            'chunk' => 'required|file|max:15360', // up to 15MB per chunk
            'upload_id' => 'required|alpha_dash|max:64',
            'chunk_index' => 'required|integer|min:0',
            'total_chunks' => 'required|integer|min:1|max:500',
            'filename' => 'required|string|max:255',
            'mime_type' => 'nullable|string|max:120',
            'caption' => 'nullable|string|max:255',
        ]);

        $chunkDir = storage_path('app/chunks');
        if (!is_dir($chunkDir)) {
            mkdir($chunkDir, 0755, true);
        }

        $partPath = $chunkDir . '/' . $validated['upload_id'] . '.part';
        $chunkFile = $request->file('chunk');

        $out = fopen($partPath, (int) $validated['chunk_index'] === 0 ? 'wb' : 'ab');
        $in = fopen($chunkFile->getRealPath(), 'rb');
        if (!$out || !$in) {
            if ($out) fclose($out);
            if ($in) fclose($in);
            return $this->errorResponse('Failed to write upload chunk.', 500);
        }
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);

        if ((int) $validated['chunk_index'] + 1 < (int) $validated['total_chunks']) {
            return $this->successResponse([
                'completed' => false,
                'chunk_index' => (int) $validated['chunk_index'],
            ], 'Chunk received.');
        }

        $fileSize = filesize($partPath) ?: 0;
        if ($fileSize > 2 * 1024 * 1024 * 1024) {
            @unlink($partPath);
            return $this->errorResponse('File exceeds the 2 GB maximum size limit.', 422);
        }

        $ext = pathinfo($validated['filename'], PATHINFO_EXTENSION) ?: 'mp4';
        $safeExt = preg_replace('/[^a-zA-Z0-9]/', '', $ext) ?: 'mp4';
        $storagePath = 'job-media/' . Str::uuid() . '.' . strtolower($safeExt);

        $stream = fopen($partPath, 'rb');
        Storage::disk('public')->put($storagePath, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }
        @unlink($partPath);

        $mime = $validated['mime_type'] ?: 'video/mp4';
        $mediaType = str_starts_with((string) $mime, 'video') ? 'video' : 'photo';
        $photoUrl = Storage::url($storagePath);

        $photo = $job->photos()->create([
            'photo_url' => $photoUrl,
            'media_type' => $mediaType,
            'caption' => $validated['caption'] ?? $validated['filename'],
            'file_size' => $fileSize,
            'mime_type' => $mime,
        ]);

        return $this->successResponse([
            'completed' => true,
            'id' => $photo->id,
            'media_type' => $photo->media_type,
            'url' => Storage::disk('public')->url($storagePath),
            'photo_url' => $photoUrl,
            'caption' => $photo->caption,
        ], 'Media uploaded successfully.', 201);
    }

    /**
     * DELETE /api/engineer/jobs/{id}/inspection/media/{mediaId}
     */
    public function deleteMedia(int $id, int $mediaId, Request $request): JsonResponse
    {
        $job = $this->getEngineerJob($id, $request);

        $photo = JobPhoto::where('id', $mediaId)->where('job_id', $job->id)->firstOrFail();
        if ($photo->photo_url) {
            $relativePath = str_replace('/storage/', '', parse_url($photo->photo_url, PHP_URL_PATH) ?? $photo->photo_url);
            Storage::disk('public')->delete($relativePath);
        }
        $photo->delete();

        return $this->successResponse(null, 'Media deleted successfully.');
    }

    /**
     * POST /api/engineer/jobs/{id}/inspection/signature
     * Upload signature base64 drawing.
     */
    public function saveSignature(int $id, Request $request): JsonResponse
    {
        $job = $this->getEngineerJob($id, $request);
        $inspection = $this->inspectionResolver->ensureInspectionExists($job);
        if (!$inspection) {
            return $this->errorResponse('No inspection form found for this job.', 404);
        }

        $request->validate([
            'role' => 'required|string|in:engineer,customer,mcs',
            'signature' => 'required|string',
            'signed_by_name' => 'nullable|string|max:100',
        ]);

        $role = strtolower($request->role);
        $dataUri = $request->input('signature');

        // Extract base64 image data
        if (preg_match('/^data:image\/(\w+);base64,/', $dataUri, $type)) {
            $data = substr($dataUri, strpos($dataUri, ',') + 1);
            $type = strtolower($type[1]);
            $decoded = base64_decode($data);
            if ($decoded === false) {
                return $this->errorResponse('Failed to decode base64 signature image.', 422);
            }
        } else {
            $decoded = base64_decode($dataUri);
            $type = 'png';
        }

        $filename = "signatures/{$job->id}_{$role}_" . time() . ".{$type}";
        Storage::disk('public')->put($filename, $decoded);

        $sig = $inspection->signatures()->updateOrCreate(
            ['role' => $role],
            [
                'signature_path' => $filename,
                'signed_by_name' => $request->signed_by_name,
                'signed_at' => now(),
            ]
        );

        return $this->successResponse([
            'role' => $sig->role,
            'url' => Storage::disk('public')->url($filename),
            'signed_by_name' => $sig->signed_by_name,
            'signed_at' => $sig->signed_at->toIso8601String(),
        ], 'Signature saved successfully.');
    }

    /**
     * POST /api/engineer/jobs/{id}/inspection/submit
     * 10-rule validation gate per §9. On success, completes job and captures funds.
     */
    public function submit(int $id, Request $request): JsonResponse
    {
        $job = $this->getEngineerJob($id, $request);
        $inspection = $this->inspectionResolver->ensureInspectionExists($job);
        if (!$inspection) {
            return $this->errorResponse('No inspection form found for this job. Please contact MCS support so we can resolve this.', 404);
        }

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

        // Success: Mark inspection as submitted
        $inspection->update([
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        // Pre-generate and persist official PDF report to disk
        try {
            app(\App\Services\InspectionPdfService::class)->saveToDisk($inspection);
        } catch (\Throwable $e) {
            Log::error('Failed to pre-generate inspection PDF to disk: ' . $e->getMessage());
        }

        Log::info('Inspection submitted', [
            'inspection_id' => $inspection->id,
            'job_id' => $job->id,
            'engineer_id' => $job->engineer_id,
            'vehicle_type' => $job->booking?->vehicle?->vehicle_type,
        ]);

        // Complete job & capture pre-authorized payment
        $engineer = $request->user()->engineer;

        try {
            $result = $this->completionService->completeJob(
                $job,
                $engineer,
                null,
                $request->engineer_notes
            );

            return response()->json([
                'success' => true,
                'message' => 'Inspection submitted successfully! Job completed and payment captured.',
                'data' => [
                    'inspection_id' => $inspection->id,
                    'job_id' => $job->id,
                    'status' => 'completed',
                    'review_token' => $result['review_token'],
                ],
            ]);
        } catch (PaymentException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/engineer/jobs/{id}/inspection/pdf
     * Download the official 4-sheet PDF report.
     */
    public function downloadPdf(int $id, Request $request, \App\Services\InspectionPdfService $pdfService)
    {
        $job = $this->getEngineerJob($id, $request);

        $inspection = $job->inspection;
        if (!$inspection) {
            return response()->json([
                'success' => false,
                'message' => 'No digital inspection exists for this job.',
            ], 404);
        }

        $ref = $job->booking?->reference ?? 'JOB-' . str_pad((string) $job->id, 5, '0', STR_PAD_LEFT);
        $filename = "MCS_Inspection_Report_{$ref}.pdf";

        $pdfPath = $inspection->pdf_path;
        if ($pdfPath && Storage::disk('public')->exists($pdfPath)) {
            return Storage::disk('public')->download($pdfPath, $filename, [
                'Content-Type' => 'application/pdf',
            ]);
        }

        $binary = $pdfService->outputPdf($inspection);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
