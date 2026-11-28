<?php

namespace App\Services;

use App\Models\InspectionForm;
use App\Models\Job;
use App\Models\JobChecklistResponse;
use App\Models\JobInspection;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Log;

class InspectionFormResolver
{
    /**
     * Static convenience helper to resolve or ensure inspection for a job.
     */
    public static function resolveForJob(Job $job): ?JobInspection
    {
        return app(self::class)->ensureInspectionExists($job);
    }

    /**
     * Resolve the inspection form key ('motorhome' | 'caravan' | null) for a given Job.
     *
     * Rules:
     * - Every booked service has inspection_form = 'none' -> null
     * - caravan -> 'caravan'
     * - motorhome | campervan -> 'motorhome'
     * - null vehicle -> 'motorhome' (default, log a warning)
     */
    public function formKeyForJob(Job $job): ?string
    {
        $job->loadMissing(['booking.items.service', 'booking.vehicle']);

        $booking = $job->booking;
        if (!$booking) {
            return 'motorhome';
        }

        // Check if all booked services declare inspection_form = 'none'
        $items = $booking->items;
        if ($items && $items->isNotEmpty()) {
            $hasInspectionRequired = false;
            foreach ($items as $item) {
                if ($item->service && $item->service->inspection_form !== 'none') {
                    $hasInspectionRequired = true;
                    break;
                }
            }

            if (!$hasInspectionRequired) {
                Log::info("InspectionFormResolver: Job #{$job->id} (Booking #{$booking->id}) has only non-inspection services (e.g. repairs only); returning null form.");
                return null;
            }
        }

        $vehicle = $booking->vehicle;
        if (!$vehicle) {
            Log::warning("InspectionFormResolver: Job #{$job->id} (Booking #{$booking->id}) has no vehicle record; defaulting inspection form to 'motorhome'.");
            return 'motorhome';
        }

        $vehicleType = strtolower(trim((string) $vehicle->vehicle_type));

        if ($vehicleType === 'caravan' || str_contains($vehicleType, 'caravan')) {
            return 'caravan';
        }

        if ($vehicleType === 'motorhome' || $vehicleType === 'campervan' || str_contains($vehicleType, 'motorhome') || str_contains($vehicleType, 'camper')) {
            return 'motorhome';
        }

        Log::warning("InspectionFormResolver: Job #{$job->id} has vehicle with unrecognized type '{$vehicleType}'; defaulting to 'motorhome'.");
        return 'motorhome';
    }

    /**
     * Idempotently ensure the JobInspection and its checklist responses exist for the job.
     */
    public function ensureInspectionExists(Job $job): ?JobInspection
    {
        $formKey = $this->formKeyForJob($job);
        if ($formKey === null) {
            Log::warning("InspectionFormResolver: No inspection form required for Job #{$job->id}.");
            return null;
        }

        $form = InspectionForm::where('key', $formKey)->with(['sections.items'])->first();
        if (!$form) {
            $vehicleType = $job->booking?->vehicle?->vehicle_type ?? 'unknown';
            Log::error("InspectionFormResolver: Inspection form with key '{$formKey}' not found in database for Job #{$job->id} (vehicle_type={$vehicleType}). Run: php artisan db:seed --class=InspectionFormSeeder");
            return null;
        }

        $job->loadMissing(['booking.vehicle']);
        $vehicle = $job->booking?->vehicle;
        $registration = $vehicle ? ($vehicle->registration_number ?? $vehicle->registration ?? null) : null;

        $inspection = JobInspection::firstOrCreate(
            ['job_id' => $job->id],
            [
                'inspection_form_id' => $form->id,
                'status' => $job->status === 'completed' ? 'submitted' : 'draft',
                'vin' => null,
                'mileage' => null,
                'registration' => $registration,
                'job_reference' => $job->booking?->reference,
                'started_at' => $job->started_at,
                'submitted_at' => $job->completed_at,
            ]
        );

        if (!$inspection->inspection_form_id) {
            $inspection->update(['inspection_form_id' => $form->id]);
        }

        // Initialize checklist responses for each item in the form if needed
        if ($job->checklistResponses()->count() === 0) {
            foreach ($form->sections as $section) {
                foreach ($section->items as $item) {
                    JobChecklistResponse::firstOrCreate(
                        [
                            'job_id' => $job->id,
                            'inspection_item_id' => $item->id,
                        ],
                        [
                            'job_inspection_id' => $inspection->id,
                            'section' => $section->name,
                            'item_name' => $item->label,
                            'status' => 'pending',
                        ]
                    );
                }
            }
        }

        // Ensure any orphan responses on this job are linked to this inspection
        JobChecklistResponse::where('job_id', $job->id)
            ->whereNull('job_inspection_id')
            ->update(['job_inspection_id' => $inspection->id]);

        return $inspection;
    }

    /**
     * Evaluate the 10-rule submit gate per INSPECTION_BUILD_SPEC.md §9.
     *
     * @return array{passes: bool, total_problems: int, problems: array}
     */
    public function evaluateSubmitGate(Job $job, JobInspection $inspection): array
    {
        // Testing & QA validation bypass
        if (filter_var(SiteSetting::get('bypass_inspection_validation', false), FILTER_VALIDATE_BOOLEAN)) {
            return [
                'passes' => true,
                'total_problems' => 0,
                'problems' => [],
                'bypassed' => true,
            ];
        }

        $inspection->loadMissing(['form.sections.items', 'responses', 'signatures', 'job.photos']);

        $groups = [];
        $totalProblems = 0;

        // Rule 1 & 2: Checklist responses
        $responses = $inspection->responses->keyBy('inspection_item_id');
        if ($inspection->form && $inspection->form->sections) {
            foreach ($inspection->form->sections as $section) {
                $unansweredInSection = 0;
                foreach ($section->items as $item) {
                    $resp = $responses->get($item->id);
                    $status = $resp?->status;

                    if ($item->response_type === 'yes_no') {
                        if (!in_array($status, ['yes', 'no'], true)) {
                            $unansweredInSection++;
                        }
                    } else {
                        if (!in_array($status, ['pass', 'fail', 'na', 'rectified'], true)) {
                            $unansweredInSection++;
                        }
                    }
                }

                if ($unansweredInSection > 0) {
                    $groups[] = [
                        'label' => "Checklist, {$section->name}",
                        'display_label' => "Checklist, {$section->name}: {$unansweredInSection} not done",
                        'count' => $unansweredInSection,
                        'step' => 'check',
                        'sectionKey' => $section->key,
                        'groupKey' => "check_{$section->key}",
                    ];
                    $totalProblems += $unansweredInSection;
                }
            }
        }

        // Rule 3: Safety dates (smoke, co, ext)
        $safetyDates = (array) ($inspection->safety_dates ?? []);
        $missingDates = 0;
        foreach (['smoke', 'co', 'ext'] as $dateKey) {
            $val = trim((string) ($safetyDates[$dateKey] ?? ''));
            if ($val === '') {
                $missingDates++;
            }
        }
        if ($missingDates > 0) {
            $groups[] = [
                'label' => 'Safety dates',
                'display_label' => "Safety dates: {$missingDates} not done",
                'count' => $missingDates,
                'step' => 'final',
                'groupKey' => 'safety_dates',
            ];
            $totalProblems += $missingDates;
        }

        // Rule 4: Test readings (8 values)
        $testReadings = (array) ($inspection->test_readings ?? []);
        $requiredReadings = ['bat', 'rcd1', 'rcd5', 'earth', 'cont', 'chg', 'hose', 'reg'];
        $missingReadings = 0;
        foreach ($requiredReadings as $rk) {
            $val = trim((string) ($testReadings[$rk] ?? ''));
            if ($val === '') {
                $missingReadings++;
            }
        }
        if ($missingReadings > 0) {
            $groups[] = [
                'label' => 'Test readings',
                'display_label' => "Test readings: {$missingReadings} not done",
                'count' => $missingReadings,
                'step' => 'final',
                'groupKey' => 'test_readings',
            ];
            $totalProblems += $missingReadings;
        }

        // Rule 5: EICR offered (yes|no|na)
        if (!in_array($inspection->eicr, ['yes', 'no', 'na'], true)) {
            $groups[] = [
                'label' => 'EICR offered',
                'display_label' => 'EICR offered: choose Yes, No or N/A',
                'count' => 1,
                'step' => 'final',
                'groupKey' => 'eicr',
            ];
            $totalProblems += 1;
        }

        // Rule 6: Handover checks (12 checks)
        $handoverList = [
            'Gas turned off',
            'Lights turned off',
            'Roof lights latched',
            'Water pump turned off',
            'Windows locked',
            '12V/main power switch turned off',
            'All cupboards closed/latched',
            'Old parts left in vehicle (if suitable)',
            'Exterior lockers locked',
            'Service book stamped',
            'Exterior door locked',
            'Protective coverings removed',
        ];
        $handover = (array) ($inspection->handover_checks ?? []);
        $missingHandover = 0;
        foreach ($handoverList as $i => $lbl) {
            $val = $handover[$i] ?? $handover[$lbl] ?? $handover["h:{$lbl}"] ?? null;
            if ($val === true || $val === 'true' || $val === '1' || ($i === 7 && ($val === 'N/A' || $val === 'na'))) {
                continue;
            }
            $missingHandover++;
        }
        if ($missingHandover > 0) {
            $groups[] = [
                'label' => 'Hand-over checks',
                'display_label' => "Hand-over checks: {$missingHandover} not done",
                'count' => $missingHandover,
                'step' => 'final',
                'groupKey' => 'handover_checks',
            ];
            $totalProblems += $missingHandover;
        }

        // Caravan specific checks
        if ($inspection->form?->key === 'caravan') {
            // Rule 7: Wheel bolt torque
            // torque, tsig, tname must always be real non-empty values (cannot be N/A)
            // tsig2, tname2 must be non-empty strings (can be real values or "N/A")
            $torque = (array) ($inspection->torque ?? []);
            $missingTorque = 0;
            $isRealValue = function ($v): bool {
                $str = strtoupper(trim((string) $v));
                return $str !== '' && $str !== 'N/A' && $str !== 'NA';
            };
            $isProvidedOrNA = function ($v): bool {
                return trim((string) $v) !== '';
            };

            if (!$isRealValue($torque['torque'] ?? '')) $missingTorque++;
            if (!$isRealValue($torque['tsig'] ?? '')) $missingTorque++;
            if (!$isRealValue($torque['tname'] ?? '')) $missingTorque++;
            if (!$isProvidedOrNA($torque['tsig2'] ?? '')) $missingTorque++;
            if (!$isProvidedOrNA($torque['tname2'] ?? '')) $missingTorque++;

            if ($missingTorque > 0) {
                $groups[] = [
                    'label' => 'Wheel bolt torque',
                    'display_label' => "Wheel bolt torque: {$missingTorque} not done",
                    'count' => $missingTorque,
                    'step' => 'final',
                    'groupKey' => 'wheel_torque',
                ];
                $totalProblems += $missingTorque;
            }

            // Rule 8: Tyres (5 columns × 3 rows)
            $tyres = (array) ($inspection->tyres ?? []);
            $columns = ['N/S/F', 'N/S/R', 'O/S/F', 'O/S/R', 'Spare'];
            $rows = ['age', 'psi', 'mm'];
            $missingTyres = 0;
            foreach ($columns as $cIdx => $col) {
                $notFitted = !empty($tyres["notfitted:{$cIdx}"]) || !empty($tyres["not_fitted_{$cIdx}"]);
                if ($notFitted) {
                    continue;
                }
                foreach ($rows as $row) {
                    $val = trim((string) ($tyres["{$row}:{$cIdx}"] ?? $tyres["{$row}_{$cIdx}"] ?? ''));
                    if ($val === '') {
                        $missingTyres++;
                    }
                }
            }
            if ($missingTyres > 0) {
                $groups[] = [
                    'label' => 'Tyres',
                    'display_label' => "Tyres: {$missingTyres} not done",
                    'count' => $missingTyres,
                    'step' => 'final',
                    'groupKey' => 'tyres',
                ];
                $totalProblems += $missingTyres;
            }
        }

        // Rule 9: Proof media (video or photo)
        if ($job->photos()->count() === 0) {
            $groups[] = [
                'label' => 'Job proof',
                'display_label' => 'Job proof: add a video or photos',
                'count' => 1,
                'step' => 'proof',
                'groupKey' => 'proof',
            ];
            $totalProblems += 1;
        }

        // Rule 10: Signatures (both engineer and customer)
        $sigs = $inspection->signatures->keyBy('role');
        $missingSignatures = 0;
        if (!$sigs->has('engineer')) $missingSignatures++;
        if (!$sigs->has('customer')) $missingSignatures++;
        if ($missingSignatures > 0) {
            $groups[] = [
                'label' => 'Signatures',
                'display_label' => 'Engineer and customer signatures',
                'count' => $missingSignatures,
                'step' => 'sign',
                'groupKey' => 'signatures',
            ];
            $totalProblems += $missingSignatures;
        }

        return [
            'passes' => $totalProblems === 0,
            'total_problems' => $totalProblems,
            'problems' => $groups,
        ];
    }
}
