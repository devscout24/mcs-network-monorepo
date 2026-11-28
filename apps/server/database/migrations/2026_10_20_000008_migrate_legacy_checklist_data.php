<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Fetch all jobs that have checklist responses
        $jobIds = DB::table('job_checklist_responses')
            ->distinct()
            ->pluck('job_id');

        if ($jobIds->isEmpty()) {
            return;
        }

        $motorhomeFormId = DB::table('inspection_forms')->where('key', 'motorhome')->value('id');
        $caravanFormId = DB::table('inspection_forms')->where('key', 'caravan')->value('id');

        // If forms aren't seeded yet, we cannot create valid foreign keys for job_inspections
        if (!$motorhomeFormId && !$caravanFormId) {
            return;
        }

        foreach ($jobIds as $jobId) {
            $job = DB::table('service_jobs')->where('id', $jobId)->first();
            if (!$job) {
                continue;
            }

            // Check if job_inspections already exists
            $existingInspection = DB::table('job_inspections')->where('job_id', $jobId)->first();
            if ($existingInspection) {
                $inspectionId = $existingInspection->id;
            } else {
                // Determine vehicle type from booking
                $vehicle = null;
                if ($job->booking_id) {
                    $vehicle = DB::table('vehicles')->where('booking_id', $job->booking_id)->first();
                }

                $vehicleType = strtolower(trim((string) ($vehicle->vehicle_type ?? '')));
                $isCaravan = ($vehicleType === 'caravan' || str_contains($vehicleType, 'caravan'));

                $formId = ($isCaravan && $caravanFormId) ? $caravanFormId : ($motorhomeFormId ?: $caravanFormId);
                if (!$formId) {
                    continue;
                }

                $status = ($job->status === 'completed') ? 'submitted' : 'draft';

                $booking = $job->booking_id ? DB::table('bookings')->where('id', $job->booking_id)->first() : null;

                $inspectionId = DB::table('job_inspections')->insertGetId([
                    'job_id' => $jobId,
                    'inspection_form_id' => $formId,
                    'status' => $status,
                    'vin' => $vehicle->vin ?? null,
                    'mileage' => $vehicle->mileage ?? null,
                    'registration' => $vehicle->registration ?? null,
                    'job_reference' => $booking->reference ?? null,
                    'started_at' => $job->started_at,
                    'submitted_at' => $job->completed_at,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Update responses with job_inspection_id
            DB::table('job_checklist_responses')
                ->where('job_id', $jobId)
                ->whereNull('job_inspection_id')
                ->update(['job_inspection_id' => $inspectionId]);

            // Best-effort match inspection_item_id by exact label
            $responses = DB::table('job_checklist_responses')
                ->where('job_inspection_id', $inspectionId)
                ->whereNull('inspection_item_id')
                ->get();

            foreach ($responses as $resp) {
                $matchedItemId = DB::table('inspection_items')
                    ->where('label', $resp->item_name)
                    ->value('id');

                if ($matchedItemId) {
                    DB::table('job_checklist_responses')
                        ->where('id', $resp->id)
                        ->update(['inspection_item_id' => $matchedItemId]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Clear foreign keys added during migration
        DB::table('job_checklist_responses')->update([
            'job_inspection_id' => null,
            'inspection_item_id' => null,
        ]);
        DB::table('job_inspections')->delete();
    }
};
