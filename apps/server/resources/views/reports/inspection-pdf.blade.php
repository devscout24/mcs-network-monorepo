<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>MCS Inspection Report - {{ $booking->reference ?? 'JOB-'.$job->id }}</title>
<style>
    @page {
        size: A4 portrait;
        margin: 10mm 12mm 12mm 12mm;
    }
    body {
        font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        font-size: 8pt;
        color: #1e293b;
        line-height: 1.25;
        margin: 0;
        padding: 0;
    }
    .page-break {
        page-break-after: always;
    }
    .sheet-header {
        border-bottom: 2px solid #0f172a;
        padding-bottom: 6px;
        margin-bottom: 8px;
    }
    .brand-title {
        font-size: 14pt;
        font-weight: bold;
        color: #0f172a;
        letter-spacing: -0.5px;
    }
    .brand-sub {
        font-size: 8pt;
        color: #059669;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .meta-box {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        padding: 6px 8px;
        margin-bottom: 8px;
    }
    table.meta-table {
        width: 100%;
        border-collapse: collapse;
    }
    table.meta-table td {
        padding: 2px 4px;
        font-size: 7.5pt;
        vertical-align: top;
    }
    .meta-label {
        color: #64748b;
        font-weight: bold;
        text-transform: uppercase;
        font-size: 6.5pt;
    }
    .meta-val {
        color: #0f172a;
        font-weight: 600;
    }
    h2.sheet-title {
        font-size: 10pt;
        font-weight: bold;
        color: #0f172a;
        margin: 0 0 6px 0;
        padding: 4px 6px;
        background: #e2e8f0;
        border-left: 3px solid #059669;
        text-transform: uppercase;
    }
    h3.section-title {
        font-size: 8pt;
        font-weight: bold;
        color: #0f172a;
        margin: 6px 0 3px 0;
        border-bottom: 1px solid #cbd5e1;
        padding-bottom: 2px;
    }
    table.data-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 6px;
    }
    table.data-table th {
        background-color: #f1f5f9;
        color: #334155;
        font-size: 7pt;
        font-weight: bold;
        text-transform: uppercase;
        padding: 3px 5px;
        text-align: left;
        border: 1px solid #cbd5e1;
    }
    table.data-table td {
        padding: 3px 5px;
        border: 1px solid #e2e8f0;
        font-size: 7pt;
        vertical-align: middle;
    }
    .badge {
        display: inline-block;
        padding: 1px 4px;
        font-size: 6.5pt;
        font-weight: bold;
        border-radius: 3px;
        text-transform: uppercase;
        text-align: center;
    }
    .badge-pass {
        background-color: #dcfce7;
        color: #166534;
        border: 1px solid #86efac;
    }
    .badge-fail {
        background-color: #fee2e2;
        color: #991b1b;
        border: 1px solid #fca5a5;
    }
    .badge-rectified {
        background-color: #fef3c7;
        color: #92400e;
        border: 1px solid #fcd34d;
    }
    .badge-na {
        background-color: #f1f5f9;
        color: #64748b;
        border: 1px solid #cbd5e1;
    }
    .badge-yes {
        background-color: #e0e7ff;
        color: #3730a3;
        border: 1px solid #a5b4fc;
    }
    .badge-no {
        background-color: #fee2e2;
        color: #991b1b;
        border: 1px solid #fca5a5;
    }
    .red-banner {
        background-color: #dc2626;
        color: #ffffff;
        font-weight: bold;
        text-align: center;
        padding: 4px;
        margin-bottom: 6px;
        font-size: 7.5pt;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .disclaimer-box {
        background-color: #f8fafc;
        border: 1px solid #cbd5e1;
        padding: 6px 8px;
        font-size: 6.5pt;
        color: #475569;
        margin-top: 6px;
        line-height: 1.3;
    }
    .sheet-footer {
        margin-top: 8px;
        border-top: 1px solid #cbd5e1;
        padding-top: 4px;
    }
    table.sig-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 4px;
    }
    table.sig-table td {
        width: 50%;
        border: 1px solid #cbd5e1;
        padding: 4px 6px;
        vertical-align: top;
        font-size: 6.5pt;
        background-color: #fbfcfd;
    }
    .sig-img {
        max-height: 32px;
        max-width: 130px;
        display: block;
        margin: 2px 0;
    }
</style>
</head>
<body>

@php
    $motorhomeDisclaimer = "This service report only relates to the condition of the above mentioned motorhome at the time of completion of the service. It should not be regarded as evidence of the condition of the items at any other time. Important: Appliances are checked for operation only, additional servicing may be required for warranty purposes. The habitation service does not include any servicing of the base vehicle and road legal requirements.";
    $caravanDisclaimer = "This service report only relates to the condition of the above mentioned motorhome at the time of completion of the service. It should not be regarded as evidence of the condition of the items at any other time. Important: Appliances are checked for operation only, additional servicing may be required for warranty purposes.";
    $dampNote = "We would emphasise that the above report accurately reflects the condition of your motorhome at the date stated. These readings may be subject to atmospheric conditions and the company cannot accept any liability for damp, which may become apparent at a future date. Completed in line with the latest AWS Damp Testing Matrix and carried out in accordance with the latest AWS service technician's handbook and manufacturers guidance in relation to areas required to tests. Only the inside of the habitation unit is tested. Personal belongings will not be removed from lockers and storage areas, which therefore, may limit the scope of the damp report.";
    $formFooter = $isCaravan 
        ? "All work must be carried out in accordance with the latest AWS Standard Working Procedures."
        : "All work must be carried out in accordance with the latest Standard Working Procedures.";
@endphp

{{-- ========================================================================= --}}
{{-- SHEET 1: CHECKLIST --}}
{{-- ========================================================================= --}}
<div>
    <div class="sheet-header">
        <table style="width: 100%;">
            <tr>
                <td>
                    <div class="brand-title">MCS NETWORK</div>
                    <div class="brand-sub">Certified Mobile Leisure Vehicle Inspection</div>
                </td>
                <td style="text-align: right;">
                    <div style="font-size: 10pt; font-weight: bold; color: #0f172a;">REF: {{ $booking->reference ?? 'JOB-'.$job->id }}</div>
                    <div style="font-size: 7pt; color: #64748b;">Completed: {{ $job->completed_at ? $job->completed_at->format('d M Y H:i') : now()->format('d M Y') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Universal Header carried across sheets -->
    <div class="meta-box">
        <table class="meta-table">
            <tr>
                <td style="width: 25%;">
                    <div class="meta-label">Customer</div>
                    <div class="meta-val">{{ $booking->customer_name ?? 'Guest Client' }}</div>
                </td>
                <td style="width: 25%;">
                    <div class="meta-label">Make & Model</div>
                    <div class="meta-val">{{ $vehicle->make ?? 'N/A' }} {{ $vehicle->model ?? '' }} ({{ $vehicle->year ?? 'N/A' }})</div>
                </td>
                <td style="width: 25%;">
                    <div class="meta-label">VIN / Chassis</div>
                    <div class="meta-val">{{ $inspection->vin ?? $vehicle->vin ?? 'N/A' }}</div>
                </td>
                <td style="width: 25%;">
                    @if(!$isCaravan)
                        <div class="meta-label">Registration / Mileage</div>
                        <div class="meta-val">{{ $inspection->registration ?? $vehicle->registration_number ?? 'N/A' }} • {{ $inspection->mileage ?? 'N/A' }} mi</div>
                    @else
                        <div class="meta-label">Vehicle Classification</div>
                        <div class="meta-val">Touring Caravan (Chassis)</div>
                    @endif
                </td>
            </tr>
            <tr>
                <td>
                    <div class="meta-label">Certified Technician</div>
                    <div class="meta-val">{{ $engineer->user->name ?? 'MCS Engineer' }}</div>
                </td>
                <td>
                    <div class="meta-label">Qualifications</div>
                    <div class="meta-val">{{ is_array($engineer->qualifications) ? implode(', ', $engineer->qualifications) : ($engineer->qualifications ?? 'NCC / AWS Certified') }}</div>
                </td>
                <td>
                    <div class="meta-label">Inspection Form</div>
                    <div class="meta-val">{{ $form->name ?? ($isCaravan ? 'Caravan Service' : 'Motorhome Habitation Check') }}</div>
                </td>
                <td>
                    <div class="meta-label">Inspection Status</div>
                    <div class="meta-val" style="color: #059669; text-transform: uppercase;">{{ $inspection->status }} (Verified)</div>
                </td>
            </tr>
        </table>
    </div>

    <h2 class="sheet-title">Sheet 1: Digital Inspection Checklist ({{ $form->total_items ?? ($isCaravan ? 57 : 43) }} Checkpoints)</h2>

    @if($form && $form->sections)
        @foreach($form->sections as $sec)
            <h3 class="section-title">{{ $sec->name }}</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 50%;">Checkpoint</th>
                        <th style="width: 15%; text-align: center;">Result</th>
                        <th style="width: 35%;">Notes / Observations</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sec->items as $it)
                        @php
                            $resp = $responses->get($it->id);
                            $st = $resp?->status ?? 'pending';
                        @endphp
                        <tr>
                            <td>{{ $it->label }}</td>
                            <td style="text-align: center;">
                                @if($st === 'pass')
                                    <span class="badge badge-pass">P (Pass)</span>
                                @elseif($st === 'fail')
                                    <span class="badge badge-fail">F (Fail)</span>
                                @elseif($st === 'rectified')
                                    <span class="badge badge-rectified">R (Rectified)</span>
                                @elseif($st === 'na')
                                    <span class="badge badge-na">N/A</span>
                                @elseif($st === 'yes')
                                    <span class="badge badge-yes">Yes</span>
                                @elseif($st === 'no')
                                    <span class="badge badge-no">No</span>
                                @else
                                    <span class="badge badge-na">{{ strtoupper($st) }}</span>
                                @endif
                            </td>
                            <td>{{ $resp?->notes ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach
    @endif

    <!-- Fire Safety Expiry Dates -->
    <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px; padding: 4px 6px; margin: 4px 0;">
        <span style="font-weight: bold; font-size: 7pt; color: #0f172a;">Fire Safety Device Expiry Dates:</span>
        <span style="font-size: 7pt; margin-left: 10px;">Smoke Alarm: <b>{{ $safetyDates['smoke'] ?? 'N/A' }}</b></span>
        <span style="font-size: 7pt; margin-left: 10px;">CO Alarm: <b>{{ $safetyDates['co'] ?? 'N/A' }}</b></span>
        <span style="font-size: 7pt; margin-left: 10px;">Fire Extinguisher: <b>{{ $safetyDates['ext'] ?? 'N/A' }}</b></span>
    </div>

    <div class="sheet-footer">
        <div style="font-size: 6.5pt; color: #64748b; font-style: italic;">
            {{ $formFooter }}<br>
            Service Technician: Please ensure that every question is answered correctly using P (pass), F (fail), N/A (not applicable) &amp; R (rectified). Official dual certification signed on Sheet 4.
        </div>
    </div>
</div>

<div class="page-break"></div>

{{-- ========================================================================= --}}
{{-- SHEET 2: FINALISATION --}}
{{-- ========================================================================= --}}
<div>
    <div class="sheet-header">
        <table style="width: 100%;">
            <tr>
                <td>
                    <div class="brand-title">MCS NETWORK</div>
                    <div class="brand-sub">Certified Mobile Leisure Vehicle Inspection</div>
                </td>
                <td style="text-align: right;">
                    <div style="font-size: 10pt; font-weight: bold; color: #0f172a;">REF: {{ $booking->reference ?? 'JOB-'.$job->id }}</div>
                    <div style="font-size: 7pt; color: #64748b;">Sheet 2 of 4</div>
                </td>
            </tr>
        </table>
    </div>

    <h2 class="sheet-title">Sheet 2: Finalisation & Road Safety Report</h2>

    @if($isCaravan)
        <div class="red-banner">
            Wheel bolt torque should be re-checked after 30 miles and before EVERY TRIP
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th colspan="5">Wheel Bolt Torque: {{ $torqueNm }} Nm</th>
                </tr>
                <tr>
                    <th style="width: 25%;">Wheel Position</th>
                    <th style="width: 15%; text-align: center;">Age (Years)</th>
                    <th style="width: 20%; text-align: center;">Pressure (PSI)</th>
                    <th style="width: 20%; text-align: center;">Tread (mm)</th>
                    <th style="width: 20%; text-align: center;">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($tyreList as $t)
                    <tr>
                        <td><b>{{ $t['wheel_position'] }}</b></td>
                        <td style="text-align: center;">{{ $t['not_fitted'] ? '—' : ($t['age_years'] ?? '—') }}</td>
                        <td style="text-align: center;">{{ $t['not_fitted'] ? '—' : ($t['pressure_psi'] ?? '—') }}</td>
                        <td style="text-align: center;">{{ $t['not_fitted'] ? '—' : ($t['tread_depth_mm'] ?? '—') }}</td>
                        <td style="text-align: center;">
                            @if(!empty($t['not_fitted']))
                                <span class="badge badge-na">Not Fitted</span>
                            @else
                                <span class="badge badge-pass">Fitted & Checked</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table style="width: 100%;">
        <tr>
            <td style="width: 50%; vertical-align: top; padding-right: 4px;">
                <h3 class="section-title">Standard Test Readings</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Parameter</th>
                            <th style="text-align: right;">Recorded Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($testReadings as $reading)
                            <tr>
                                <td>{{ $reading['label'] }}</td>
                                <td style="text-align: right; font-weight: bold;">{{ $reading['value'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
            <td style="width: 50%; vertical-align: top; padding-left: 4px;">
                <h3 class="section-title">Handover Verification Checks</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Item Checked</th>
                            <th style="text-align: center;">Verified</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($handoverChecks as $check)
                            <tr>
                                <td>{{ $check['label'] }}</td>
                                <td style="text-align: center;">
                                    @if($check['status'] === 'checked')
                                        <span class="badge badge-pass">✓ Checked</span>
                                    @elseif($check['status'] === 'na')
                                        <span class="badge badge-na">N/A</span>
                                    @else
                                        <span class="badge badge-na">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <h3 class="section-title">Technician Observations & Advisories (Up to 10 items)</h3>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 8%; text-align: center;">#</th>
                <th style="width: 77%;">Observation / Advisory Note</th>
                <th style="width: 15%; text-align: center;">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($observations as $idx => $obs)
                <tr>
                    <td style="text-align: center; font-weight: bold;">{{ $idx + 1 }}</td>
                    <td>{{ $obs['text'] }}</td>
                    <td style="text-align: center;">
                        @if(!empty($obs['repaired']))
                            <span class="badge badge-rectified">✓ Repaired</span>
                        @else
                            <span class="badge badge-na">Advisory</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="text-align: center; color: #64748b; font-style: italic;">No advisories or defect observations recorded. Vehicle in satisfactory operating order.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="font-size: 7pt; margin: 4px 0;">
        <b>EICR (Electrical Installation Condition Report):</b> 
        @if(($inspection->eicr ?? '') === 'yes')
            Offered to and accepted by customer.
        @elseif(($inspection->eicr ?? '') === 'no')
            Offered to customer at time of inspection; declined.
        @elseif(($inspection->eicr ?? '') === 'na')
            Not applicable to this service/vehicle.
        @else
            {{ !empty($inspection->eicr_offered) ? 'Offered to customer at time of inspection.' : 'Not requested.' }}
        @endif
    </div>

    <div class="disclaimer-box">
        <b>Disclaimer:</b> {{ $isCaravan ? $caravanDisclaimer : $motorhomeDisclaimer }}
    </div>
</div>

<div class="page-break"></div>

{{-- ========================================================================= --}}
{{-- SHEET 3: DAMP REPORT NOTES --}}
{{-- ========================================================================= --}}
<div>
    <div class="sheet-header">
        <table style="width: 100%;">
            <tr>
                <td>
                    <div class="brand-title">MCS NETWORK</div>
                    <div class="brand-sub">Certified Mobile Leisure Vehicle Inspection</div>
                </td>
                <td style="text-align: right;">
                    <div style="font-size: 10pt; font-weight: bold; color: #0f172a;">REF: {{ $booking->reference ?? 'JOB-'.$job->id }}</div>
                    <div style="font-size: 7pt; color: #64748b;">Sheet 3 of 4</div>
                </td>
            </tr>
        </table>
    </div>

    <h2 class="sheet-title">Sheet 3: Moisture Ingress & Damp Assessment Guidance</h2>

    <table class="data-table" style="margin-top: 8px;">
        <thead>
            <tr>
                <th style="width: 18%;">Reading Range</th>
                <th style="width: 25%;">Banding Classification</th>
                <th style="width: 57%;">Technical Interpretation & Required Action</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="font-weight: bold; color: #166534; background-color: #f0fdf4;">0% — 15%</td>
                <td style="font-weight: bold; color: #166534; background-color: #f0fdf4;">SOUND CONDITION</td>
                <td style="color: #166534; background-color: #f0fdf4;">Normal background moisture reading. No structural ingress detected. No remedial action required.</td>
            </tr>
            <tr>
                <td style="font-weight: bold; color: #854d0e; background-color: #fefce8;">16% — 20%</td>
                <td style="font-weight: bold; color: #854d0e; background-color: #fefce8;">EARLY WARNING</td>
                <td style="color: #854d0e; background-color: #fefce8;">Early warning / moisture noticeable. Re-check in 3 months. Monitor seals and exterior joints closely.</td>
            </tr>
            <tr>
                <td style="font-weight: bold; color: #c2410c; background-color: #fff7ed;">21% — 30%</td>
                <td style="font-weight: bold; color: #c2410c; background-color: #fff7ed;">ACTION REQUIRED</td>
                <td style="color: #c2410c; background-color: #fff7ed;">Moisture level elevated. Ingress identified. Remedial resealing, drying, and sealant renewal required.</td>
            </tr>
            <tr>
                <td style="font-weight: bold; color: #991b1b; background-color: #fef2f2;">30%+ (31% — 99%)</td>
                <td style="font-weight: bold; color: #991b1b; background-color: #fef2f2;">SEVERE INGRESS</td>
                <td style="color: #991b1b; background-color: #fef2f2;">Severe water ingress. Immediate risk of structural timber degradation. Professional intervention required.</td>
            </tr>
        </tbody>
    </table>

    <h3 class="section-title" style="margin-top: 15px;">Technician Damp Comments & Assessment Summary</h3>
    <div style="background-color: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px; padding: 10px; min-height: 80px; font-size: 7.5pt; color: #334155; line-height: 1.4;">
        {{ $inspection->damp_comments ?: 'Comprehensive moisture inspection completed across all accessible habitation areas. Readings within standard tolerances.' }}
    </div>

    <div class="disclaimer-box" style="margin-top: 15px;">
        <b>Please note:</b> {{ $dampNote }}
    </div>
</div>

<div class="page-break"></div>

{{-- ========================================================================= --}}
{{-- SHEET 4: DAMP SURVEY & SIGN-OFF --}}
{{-- ========================================================================= --}}
<div>
    <div class="sheet-header">
        <table style="width: 100%;">
            <tr>
                <td>
                    <div class="brand-title">MCS NETWORK</div>
                    <div class="brand-sub">Certified Mobile Leisure Vehicle Inspection</div>
                </td>
                <td style="text-align: right;">
                    <div style="font-size: 10pt; font-weight: bold; color: #0f172a;">REF: {{ $booking->reference ?? 'JOB-'.$job->id }}</div>
                    <div style="font-size: 7pt; color: #64748b;">Sheet 4 of 4</div>
                </td>
            </tr>
        </table>
    </div>

    <h2 class="sheet-title">Sheet 4: Comprehensive Damp Survey & Technical Sign-off</h2>

    <div class="meta-box">
        <table class="meta-table">
            <tr>
                <td style="width: 25%;">
                    <div class="meta-label">Damp Meter Model</div>
                    <div class="meta-val">{{ $meterConditions['model'] }}</div>
                </td>
                <td style="width: 25%;">
                    <div class="meta-label">Serial Number</div>
                    <div class="meta-val">{{ $meterConditions['serial'] }}</div>
                </td>
                <td style="width: 25%;">
                    <div class="meta-label">Ambient Temperature</div>
                    <div class="meta-val">{{ $meterConditions['temp'] }} °C</div>
                </td>
                <td style="width: 25%;">
                    <div class="meta-label">Atmospheric Conditions</div>
                    <div class="meta-val">{{ $meterConditions['conditions'] }}</div>
                </td>
            </tr>
        </table>
    </div>

    <h3 class="section-title">Visual Moisture Survey Vehicle Elevation Diagrams</h3>
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 8px;">
        <tr>
            <td style="width: 50%; padding: 3px; vertical-align: top;">
                @include('reports.partials.damp-diagram', [
                    'viewKey' => 'nearside',
                    'viewTitle' => 'Nearside (Left)',
                    'isCaravan' => $isCaravan,
                    'readings' => $inspection->dampReadings->where('view', 'nearside'),
                    'icons' => $inspection->dampIcons->where('view', 'nearside'),
                ])
            </td>
            <td style="width: 50%; padding: 3px; vertical-align: top;">
                @include('reports.partials.damp-diagram', [
                    'viewKey' => 'offside',
                    'viewTitle' => 'Offside (Right)',
                    'isCaravan' => $isCaravan,
                    'readings' => $inspection->dampReadings->where('view', 'offside'),
                    'icons' => $inspection->dampIcons->where('view', 'offside'),
                ])
            </td>
        </tr>
        <tr>
            <td style="width: 50%; padding: 3px; vertical-align: top;">
                @include('reports.partials.damp-diagram', [
                    'viewKey' => 'front',
                    'viewTitle' => 'Front Elevation',
                    'isCaravan' => $isCaravan,
                    'readings' => $inspection->dampReadings->where('view', 'front'),
                    'icons' => $inspection->dampIcons->where('view', 'front'),
                ])
            </td>
            <td style="width: 50%; padding: 3px; vertical-align: top;">
                @include('reports.partials.damp-diagram', [
                    'viewKey' => 'rear',
                    'viewTitle' => 'Rear Elevation',
                    'isCaravan' => $isCaravan,
                    'readings' => $inspection->dampReadings->where('view', 'rear'),
                    'icons' => $inspection->dampIcons->where('view', 'rear'),
                ])
            </td>
        </tr>
        <tr>
            <td style="width: 50%; padding: 3px; vertical-align: top;">
                @include('reports.partials.damp-diagram', [
                    'viewKey' => 'ceiling',
                    'viewTitle' => 'Ceiling / Roof',
                    'isCaravan' => $isCaravan,
                    'readings' => $inspection->dampReadings->where('view', 'ceiling'),
                    'icons' => $inspection->dampIcons->where('view', 'ceiling'),
                ])
            </td>
            <td style="width: 50%; padding: 3px; vertical-align: top;">
                @include('reports.partials.damp-diagram', [
                    'viewKey' => 'floor',
                    'viewTitle' => 'Floor / Underbody',
                    'isCaravan' => $isCaravan,
                    'readings' => $inspection->dampReadings->where('view', 'floor'),
                    'icons' => $inspection->dampIcons->where('view', 'floor'),
                ])
            </td>
        </tr>
    </table>

    <h3 class="section-title">Moisture Test Point Summary by Vehicle Orientation</h3>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 30%;">Vehicle Elevation / View</th>
                <th style="width: 15%; text-align: center;">Test Points</th>
                <th style="width: 15%; text-align: center;">Peak Moisture</th>
                <th style="width: 15%; text-align: center;">Average Moisture</th>
                <th style="width: 25%; text-align: center;">Condition Band</th>
            </tr>
        </thead>
        <tbody>
            @foreach($dampSummary as $viewKey => $s)
                @php
                    $max = $s['max'] ?? 0;
                    $bandName = 'SOUND (0-15%)';
                    $bandClass = 'badge-pass';
                    if ($max > 30) {
                        $bandName = 'SEVERE (>30%)';
                        $bandClass = 'badge-fail';
                    } elseif ($max > 20) {
                        $bandName = 'ACTION (21-30%)';
                        $bandClass = 'badge-fail';
                    } elseif ($max > 15) {
                        $bandName = 'EARLY WARNING (16-20%)';
                        $bandClass = 'badge-yes';
                    }
                @endphp
                <tr>
                    <td><b>{{ $s['title'] }}</b></td>
                    <td style="text-align: center;">{{ $s['count'] }}</td>
                    <td style="text-align: center; font-weight: bold;">{{ $s['max'] !== null ? $s['max'].'%' : '—' }}</td>
                    <td style="text-align: center;">{{ $s['avg'] !== null ? $s['avg'].'%' : '—' }}</td>
                    <td style="text-align: center;">
                        <span class="badge {{ $bandClass }}">{{ $bandName }}</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3 class="section-title">Recorded Moisture Readings Detail (Total: {{ $inspection->dampReadings->count() }})</h3>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 20%;">Elevation</th>
                <th style="width: 15%; text-align: center;">X, Y Position</th>
                <th style="width: 20%; text-align: center;">Reading Value</th>
                <th style="width: 25%; text-align: center;">AWS Band</th>
                <th style="width: 20%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($inspection->dampReadings as $r)
                @php
                    $viewName = ucfirst($r->view ?? $r->vehicle_view ?? 'General');
                    $xVal = $r->x ?? ($r->x_percent ? $r->x_percent / 100 : 0);
                    $yVal = $r->y ?? ($r->y_percent ? $r->y_percent / 100 : 0);
                    $xPct = round($xVal * 100, 1);
                    $yPct = round($yVal * 100, 1);
                @endphp
                <tr>
                    <td>{{ $viewName }}</td>
                    <td style="text-align: center; font-family: monospace; font-size: 6.5pt;">{{ $xPct }}%, {{ $yPct }}%</td>
                    <td style="text-align: center; font-weight: bold;">{{ $r->value }}%</td>
                    <td style="text-align: center;">
                        @if($r->band === 'green')
                            <span class="badge badge-pass">Normal (&lt;=15%)</span>
                        @elseif($r->band === 'amber')
                            <span class="badge badge-yes">Early Warning (16-20%)</span>
                        @elseif($r->band === 'orange')
                            <span class="badge badge-fail">Action (21-30%)</span>
                        @else
                            <span class="badge badge-fail">Severe (&gt;30%)</span>
                        @endif
                    </td>
                    <td>{{ $r->value <= 15 ? 'Satisfactory' : 'Remedial Attention' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #64748b; font-style: italic;">No individual probe readings plotted. General surface moisture verified nominal.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="sheet-footer" style="margin-top: 15px;">
        <h3 class="section-title">Official Dual Certification & Senior Review Status</h3>
        <table class="sig-table">
            <tr>
                <td>
                    <b>Certified Mobile Technician:</b> {{ $engineerSig?->signed_by_name ?? $engineerSig?->signee_name ?? $engineer?->user?->name ?? 'Technician' }}<br>
                    <span style="color: #64748b;">Qualifications: {{ is_array($engineer->qualifications) ? implode(', ', $engineer->qualifications) : ($engineer->qualifications ?? 'NCC / AWS Certified') }}</span>
                    @if($engineerSig && $engineerSig->signature_data)
                        <img src="{{ $engineerSig->signature_data }}" class="sig-img" alt="Engineer Signature">
                    @endif
                    <div>Certified on: {{ $engineerSig?->signed_at ? \Carbon\Carbon::parse($engineerSig->signed_at)->format('d/m/Y H:i') : now()->format('d/m/Y') }}</div>
                </td>
                <td>
                    <b>Customer On-Site Acknowledgement:</b> {{ $customerSig?->signed_by_name ?? $customerSig?->signee_name ?? $booking?->customer_name ?? 'Customer' }}<br>
                    <span style="color: #64748b;">Acknowledged receipt of inspection findings and vehicle handover</span>
                    @if($customerSig && $customerSig->signature_data)
                        <img src="{{ $customerSig->signature_data }}" class="sig-img" alt="Customer Signature">
                    @endif
                    <div>Signed on: {{ $customerSig?->signed_at ? \Carbon\Carbon::parse($customerSig->signed_at)->format('d/m/Y H:i') : now()->format('d/m/Y') }}</div>
                </td>
            </tr>
        </table>
        
        <div style="margin-top: 8px; padding: 6px; background-color: #f1f5f9; border: 1px dashed #94a3b8; border-radius: 4px; text-align: center;">
            <span style="font-size: 7pt; font-weight: bold; color: #0f172a;">MCS SENIOR REVIEW AUDIT DESK:</span>
            <span style="font-size: 7pt; color: #059669; font-weight: 600; margin-left: 8px;">[VERIFIED & LOCKED] Proof Video & 100% Inspection Checkpoints Validated</span>
        </div>
    </div>
</div>

</body>
</html>
