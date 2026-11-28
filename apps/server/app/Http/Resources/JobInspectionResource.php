<?php

namespace App\Http\Resources;

use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin \App\Models\JobInspection
 */
class JobInspectionResource extends JsonResource
{
    /**
     * Transform the resource into an array matching INSPECTION_BUILD_SPEC §7.4.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $form = $this->form;
        $job = $this->job;
        $vehicle = $job?->booking?->vehicle;

        // Group damp readings by view
        $readingsByView = [
            'front' => [],
            'rear' => [],
            'nearside' => [],
            'offside' => [],
            'ceiling' => [],
            'floor' => [],
        ];

        foreach ($this->dampReadings ?? [] as $r) {
            $viewKey = strtolower($r->view);
            if (array_key_exists($viewKey, $readingsByView)) {
                $readingsByView[$viewKey][] = [
                    'id' => $r->id,
                    'x' => (float) $r->x,
                    'y' => (float) $r->y,
                    'value' => (int) $r->value,
                    'band' => $r->band,
                ];
            }
        }

        // Group damp icons by view
        $iconsByView = [
            'front' => [],
            'rear' => [],
            'nearside' => [],
            'offside' => [],
            'ceiling' => [],
            'floor' => [],
        ];

        foreach ($this->dampIcons ?? [] as $icon) {
            $viewKey = strtolower($icon->view);
            if (array_key_exists($viewKey, $iconsByView)) {
                $iconsByView[$viewKey][] = [
                    'id' => $icon->id,
                    'type' => $icon->type,
                    'x' => (float) $icon->x,
                    'y' => (float) $icon->y,
                    'rotation' => (int) $icon->rotation,
                    'scale' => (float) $icon->scale,
                ];
            }
        }

        // Map signatures by role
        $signatures = [
            'engineer' => null,
            'customer' => null,
            'mcs' => null,
        ];

        foreach ($this->signatures ?? [] as $sig) {
            $role = strtolower($sig->role);
            if (array_key_exists($role, $signatures)) {
                $signatures[$role] = [
                    'url' => filter_var($sig->signature_path, FILTER_VALIDATE_URL)
                        ? $sig->signature_path
                        : Storage::disk('public')->url($sig->signature_path),
                    'signed_by_name' => $sig->signed_by_name,
                    'signed_at' => $sig->signed_at?->toIso8601String(),
                ];
            }
        }

        // Map media photos
        $mediaList = [];
        foreach ($job->photos ?? [] as $photo) {
            $mediaList[] = [
                'id' => $photo->id,
                'media_type' => $photo->media_type ?? 'photo',
                'url' => filter_var($photo->photo_url, FILTER_VALIDATE_URL)
                    ? $photo->photo_url
                    : Storage::disk('public')->url($photo->photo_url),
                'caption' => $photo->caption,
                'duration_seconds' => $photo->duration_seconds,
            ];
        }

        // Checklist responses
        $responses = [];
        foreach ($this->responses ?? [] as $resp) {
            $responses[] = [
                'id' => $resp->id,
                'inspection_item_id' => $resp->inspection_item_id,
                'section' => $resp->section,
                'item_name' => $resp->item_name,
                'status' => $resp->status,
                'notes' => $resp->notes,
                'photo_url' => $resp->photo_path
                    ? (filter_var($resp->photo_path, FILTER_VALIDATE_URL) ? $resp->photo_path : Storage::disk('public')->url($resp->photo_path))
                    : null,
            ];
        }

        $makeModel = trim(($vehicle->make ?? '') . ' ' . ($vehicle->model ?? ''));

        return [
            'id' => $this->id,
            'job_id' => $this->job_id,
            'status' => $this->status,
            'form' => $form ? [
                'key' => $form->key,
                'name' => $form->name,
                'has_mileage' => (bool) $form->has_mileage,
                'has_registration' => (bool) $form->has_registration,
                'has_tyres_torque' => (bool) $form->has_tyres_torque,
                'red_banner' => $form->red_banner,
                'footer_text' => $form->footer_text,
                'technician_notice' => $form->technician_notice,
                'finalisation_disclaimer' => $form->finalisation_disclaimer,
                'fire_safety_disclaimer' => $form->fire_safety_disclaimer,
                'damp_please_note' => $form->damp_please_note,
                'sections' => $form->sections->map(function ($sec) {
                    return [
                        'key' => $sec->key,
                        'name' => $sec->name,
                        'note' => $sec->note,
                        'items' => $sec->items->map(function ($it) {
                            return [
                                'id' => $it->id,
                                'label' => $it->label,
                                'response_type' => $it->response_type,
                            ];
                        })->values(),
                    ];
                })->values(),
                'damp_bands' => [
                    ['key' => 'green', 'range' => '0 to 15%', 'guidance' => 'No cause for concern. Only readings of over 15% are recorded.'],
                    ['key' => 'amber', 'range' => '15 to 20%', 'guidance' => 'May require further investigation. Compare with average readings and consider a recheck after 3 months.'],
                    ['key' => 'orange', 'range' => '20 to 30%', 'guidance' => 'Will require further investigation to look for other possible indications of water ingress. Possible resealing required to avoid further degrading.'],
                    ['key' => 'red', 'range' => '30% and above', 'guidance' => 'May indicate that structural damage or deterioration is occurring. Possible resealing required to avoid further degrading, followed by immediate rectification action as necessary.'],
                ],
                'views' => ['front', 'rear', 'nearside', 'offside', 'ceiling', 'floor'],
                'icons' => [
                    'window' => 'Window',
                    'windowsq' => 'Window sq.',
                    'ac' => 'AC unit',
                    'acsq' => 'AC sq.',
                    'fan' => 'Fan',
                    'toilet' => 'Toilet',
                    'shower' => 'Shower',
                    'notest' => 'No test',
                ],
                'test_readings' => [
                    'bat' => 'Battery rest voltage',
                    'rcd1' => 'RCD test, 1xIΔn',
                    'rcd5' => 'RCD times, 5xIΔn',
                    'earth' => 'Earth bond, chassis Ω',
                    'cont' => 'Continuity test, gas Ω',
                    'chg' => 'Charger voltage',
                    'hose' => 'Gas hose expiry date',
                    'reg' => 'Regulator age',
                ],
                'safety_dates' => [
                    'smoke' => 'Smoke alarm expiry date (if visible)',
                    'co' => 'Carbon monoxide alarm expiry date (if visible)',
                    'ext' => 'Fire extinguisher expiry date',
                ],
                'handover_checks' => [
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
                ],
                'tyre_columns' => ['N/S/F', 'N/S/R', 'O/S/F', 'O/S/R', 'Spare'],
                'tyre_rows' => [
                    'age' => 'Tyre age',
                    'psi' => 'Pressure (PSI or BAR)',
                    'mm' => 'Tread depth (mm)',
                ],
            ] : null,
            'header' => [
                'customer_name' => $job?->booking?->customer_name,
                'customer_address' => $job?->booking?->customer_address,
                'appointment_date' => $job?->booking?->preferred_date?->format('D j M, H:i'),
                'appointment_time_slot' => $job?->booking?->preferred_time_slot,
                'make_model' => $makeModel ?: null,
                'vin' => $this->vin,
                'mileage' => $this->mileage,
                'registration' => $this->registration,
                'job_reference' => $this->job_reference ?? $job?->booking?->reference,
                'service_title' => $job?->booking?->items->first()?->service->name ?? 'Vehicle Inspection',
            ],
            'responses' => $responses,
            'eicr' => $this->eicr,
            'observations' => $this->observations ?? [],
            'handover_checks' => $this->handover_checks ?? [],
            'test_readings' => $this->test_readings ?? [],
            'safety_dates' => $this->safety_dates ?? [],
            'tyres' => $this->tyres ?? [],
            'torque' => $this->torque ?? [],
            'damp' => [
                'comments' => $this->damp_comments,
                'meter_conditions' => $this->meter_conditions ?? [],
                'readings' => $readingsByView,
                'icons' => $iconsByView,
            ],
            'media' => $mediaList,
            'signatures' => $signatures,
            'bypass_validation' => filter_var(SiteSetting::get('bypass_inspection_validation', false), FILTER_VALIDATE_BOOLEAN),
        ];
    }
}
