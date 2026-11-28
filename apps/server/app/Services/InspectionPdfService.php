<?php

namespace App\Services;

use App\Models\JobInspection;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Illuminate\Support\Facades\Storage;

class InspectionPdfService
{
    /**
     * Standard 12 handover checklist items per AWS/MCS specifications.
     */
    public const HANDOVER_ITEMS = [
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

    /**
     * Build the DomPDF instance for a given JobInspection.
     */
    public function buildPdf(JobInspection $inspection): DomPdfInstance
    {
        $inspection->loadMissing([
            'job.booking.vehicle',
            'job.engineer.user',
            'form.sections.items',
            'responses',
            'signatures',
            'dampReadings',
            'dampIcons',
        ]);

        $job = $inspection->job;
        $booking = $job?->booking;
        $vehicle = $booking?->vehicle;
        $engineer = $job?->engineer;
        $form = $inspection->form;

        $isCaravan = ($inspection->vehicle_type === 'caravan' || ($form && $form->key === 'caravan'));

        // Signatures map
        $signatures = $inspection->signatures->keyBy('role');
        $engineerSig = $signatures->get('engineer');
        $customerSig = $signatures->get('customer');

        // Group responses by section
        $responses = $inspection->responses->keyBy('inspection_item_id');

        // Damp readings summary by view
        $views = [
            'front' => 'Front Exterior',
            'rear' => 'Rear Exterior',
            'nearside' => 'Nearside (Left)',
            'offside' => 'Offside (Right)',
            'ceiling' => 'Ceiling / Roof',
            'floor' => 'Floor / Underbody',
        ];
        $dampSummary = [];
        foreach ($views as $viewKey => $viewTitle) {
            $readings = $inspection->dampReadings->where('view', $viewKey);
            $count = $readings->count();
            $maxVal = $count > 0 ? $readings->max('value') : null;
            $avgVal = $count > 0 ? round($readings->avg('value'), 1) : null;
            
            $dampSummary[$viewKey] = [
                'title' => $viewTitle,
                'count' => $count,
                'max' => $maxVal,
                'avg' => $avgVal,
                'readings' => $readings,
            ];
        }

        // 1. Structured Test Readings (8 standard parameters)
        $rawTestReadings = $inspection->test_readings ?? [];
        $standardTestReadings = [
            ['label' => 'Battery rest voltage', 'value' => $rawTestReadings['bat'] ?? ($rawTestReadings['battery_rest_voltage'] ?? 'N/A')],
            ['label' => 'RCD test, 1xIΔn', 'value' => $rawTestReadings['rcd1'] ?? ($rawTestReadings['rcd_1x'] ?? 'N/A')],
            ['label' => 'RCD times, 5xIΔn', 'value' => $rawTestReadings['rcd5'] ?? ($rawTestReadings['rcd_5x'] ?? 'N/A')],
            ['label' => 'Earth bond, chassis Ω', 'value' => $rawTestReadings['earth'] ?? ($rawTestReadings['earth_bond_chassis'] ?? 'N/A')],
            ['label' => 'Continuity test, gas Ω', 'value' => $rawTestReadings['cont'] ?? ($rawTestReadings['continuity_gas'] ?? 'N/A')],
            ['label' => 'Charger voltage', 'value' => $rawTestReadings['chg'] ?? ($rawTestReadings['charger_voltage'] ?? 'N/A')],
            ['label' => 'Gas hose expiry date', 'value' => $rawTestReadings['hose'] ?? ($rawTestReadings['gas_hose_expiry'] ?? 'N/A')],
            ['label' => 'Regulator age', 'value' => $rawTestReadings['reg'] ?? ($rawTestReadings['regulator_age'] ?? 'N/A')],
        ];

        // 2. Structured Handover Checks (12 checks)
        $rawHandover = $inspection->handover_checks ?? [];
        $formattedHandover = [];
        foreach (self::HANDOVER_ITEMS as $idx => $label) {
            $val = $rawHandover["h:{$label}"] ?? $rawHandover[$label] ?? $rawHandover[$idx] ?? null;
            $status = 'unmarked';
            if ($val === true || $val === 'true' || $val === 'pass' || $val === 1 || $val === '1') {
                $status = 'checked';
            } elseif ($val === 'N/A' || $val === 'na') {
                $status = 'na';
            }
            $formattedHandover[] = [
                'label' => $label,
                'status' => $status,
            ];
        }

        // 3. Safety Dates
        $rawSafety = $inspection->safety_dates ?? [];
        $safetyDates = [
            'smoke' => $rawSafety['smoke'] ?? $rawSafety['smoke_alarm_expiry'] ?? 'N/A',
            'co' => $rawSafety['co'] ?? $rawSafety['co_alarm_expiry'] ?? 'N/A',
            'ext' => $rawSafety['ext'] ?? $rawSafety['fire_extinguisher_expiry'] ?? 'N/A',
        ];

        // 4. Caravan Tyres & Torque
        $rawTyres = $inspection->tyres ?? [];
        $rawTorque = $inspection->torque ?? [];
        $tyrePositions = [
            0 => 'Nearside 1',
            1 => 'Offside 1',
            2 => 'Nearside 2',
            3 => 'Offside 2',
            4 => 'Spare',
        ];
        $tyreList = [];
        foreach ($tyrePositions as $idx => $pos) {
            $notFitted = !empty($rawTyres["not_fitted_{$idx}"]) || !empty($rawTyres["notfitted:{$idx}"]);
            $tyreList[] = [
                'wheel_position' => $pos,
                'age_years' => $rawTyres["age_{$idx}"] ?? $rawTyres["age:{$idx}"] ?? null,
                'pressure_psi' => $rawTyres["psi_{$idx}"] ?? $rawTyres["psi:{$idx}"] ?? null,
                'tread_depth_mm' => $rawTyres["mm_{$idx}"] ?? $rawTyres["mm:{$idx}"] ?? null,
                'not_fitted' => $notFitted,
            ];
        }
        $torqueNm = $rawTorque['torque'] ?? ($inspection->road_safety_data['wheel_nut_torque_nm'] ?? 'N/A');

        // 5. Damp Meter Metadata
        $rawMeter = $inspection->meter_conditions ?? [];
        $meterConditions = [
            'model' => $rawMeter['model'] ?? $rawMeter['meter_model'] ?? ($inspection->damp_meter_type ?? 'Protimeter Digital SurveyMaster'),
            'serial' => $rawMeter['serial'] ?? ($inspection->damp_meter_serial ?? 'MCS-MTR-9821'),
            'temp' => $rawMeter['temp'] ?? $rawMeter['temperature'] ?? ($inspection->damp_ambient_temp ?? '18'),
            'conditions' => $rawMeter['conditions'] ?? $rawMeter['weather'] ?? ($inspection->damp_weather_conditions ?? 'Dry / Overcast'),
        ];

        // 6. Observations (with Repaired flags)
        $rawObs = $inspection->observations ?? [];
        $formattedObservations = [];
        foreach ($rawObs as $obs) {
            if (is_array($obs)) {
                $text = $obs['text'] ?? $obs['description'] ?? '';
                $repaired = !empty($obs['repaired']);
            } else {
                $text = (string) $obs;
                $repaired = false;
            }
            if (trim($text) !== '') {
                $formattedObservations[] = [
                    'text' => $text,
                    'repaired' => $repaired,
                ];
            }
        }

        $data = [
            'inspection' => $inspection,
            'job' => $job,
            'booking' => $booking,
            'vehicle' => $vehicle,
            'engineer' => $engineer,
            'form' => $form,
            'isCaravan' => $isCaravan,
            'engineerSig' => $engineerSig,
            'customerSig' => $customerSig,
            'responses' => $responses,
            'safetyDates' => $safetyDates,
            'observations' => $formattedObservations,
            'testReadings' => $standardTestReadings,
            'handoverChecks' => $formattedHandover,
            'tyreList' => $tyreList,
            'torqueNm' => $torqueNm,
            'meterConditions' => $meterConditions,
            'roadSafetyData' => $inspection->road_safety_data ?? [],
            'dampSummary' => $dampSummary,
        ];

        /** @var DomPdfInstance $pdf */
        $pdf = Pdf::loadView('reports.inspection-pdf', $data);
        $pdf->setPaper('a4', 'portrait');
        $pdf->setOptions([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'Helvetica',
            'dpi' => 120,
        ]);

        return $pdf;
    }

    /**
     * Generate raw binary PDF stream.
     */
    public function outputPdf(JobInspection $inspection): string
    {
        return $this->buildPdf($inspection)->output();
    }

    /**
     * Save PDF to storage, populate pdf_path on JobInspection, and return relative path.
     */
    public function saveToDisk(JobInspection $inspection): string
    {
        $ref = $inspection->job?->booking->reference ?? 'JOB-' . str_pad((string) $inspection->job_id, 5, '0', STR_PAD_LEFT);
        $filename = "inspection_reports/MCS_Report_{$ref}_{$inspection->id}.pdf";
        
        $binary = $this->outputPdf($inspection);
        Storage::disk('public')->put($filename, $binary);

        $inspection->update(['pdf_path' => $filename]);

        return $filename;
    }
}
