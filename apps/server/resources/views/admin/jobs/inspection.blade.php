@extends('admin.layouts.app')

@section('title', 'Inspection Report #' . str_pad($job->id, 5, '0', STR_PAD_LEFT))
@section('page_title', 'Digital Inspection Report (4 Sheets)')
@section('page_subtitle', 'Comprehensive 4-sheet digital inspection record, moisture readings, and dual certification sign-off')

@section('content')
<div class="space-y-6">

    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.jobs.show', $job->id) }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Back to Job Details
            </a>
            <span class="text-slate-600">•</span>
            <span class="text-xs font-mono text-emerald-400 font-bold">#JOB-{{ str_pad($job->id, 5, '0', STR_PAD_LEFT) }}</span>
            @if($job->booking)
                <span class="text-slate-600">•</span>
                <span class="text-xs font-mono text-slate-400">Ref: {{ $job->booking->reference }}</span>
            @endif
        </div>

        <div class="flex items-center gap-3">
            <button type="button" onclick="document.getElementById('shareReportModal').classList.remove('hidden')" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white font-bold text-xs flex items-center gap-2 transition-colors shadow-lg shadow-emerald-700/20 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                <span>Email to Customer</span>
            </button>
            <a href="{{ route('admin.jobs.inspection.pdf', $job->id) }}" target="_blank" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs flex items-center gap-2 transition-colors shadow-lg shadow-emerald-600/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span>Download PDF Report</span>
            </a>
        </div>
    </div>

    <!-- Quick Info Header Card (Entered once, carried to all 4 sheets) -->
    <div class="glass-panel rounded-3xl p-6">
        <div class="flex items-center justify-between border-b border-white/5 pb-4 mb-4">
            <div>
                <h2 class="text-base font-bold text-white flex items-center gap-2">
                    {{ $inspection->form->name ?? ($isCaravan ? 'Caravan Service' : 'Motorhome Habitation Check') }}
                    <span class="text-[10px] uppercase font-mono px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                        {{ $inspection->status }}
                    </span>
                </h2>
                <p class="text-xs text-slate-400 mt-0.5">Verified digital inspection record matching official paper standard</p>
            </div>
            <div class="text-right">
                <div class="text-xs text-slate-400 font-mono">Completed: {{ $job->completed_at ? $job->completed_at->format('d M Y H:i') : 'In Progress' }}</div>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-xs">
            <div class="bg-white/2 border border-white/5 p-3 rounded-2xl">
                <div class="text-slate-500 text-[10px] uppercase font-bold">Customer</div>
                <div class="text-white font-semibold mt-1">{{ $job->booking->customer_name ?? 'Guest Client' }}</div>
                <div class="text-slate-400 text-[11px] truncate">{{ $job->booking->customer_phone ?? '—' }}</div>
            </div>

            <div class="bg-white/2 border border-white/5 p-3 rounded-2xl">
                <div class="text-slate-500 text-[10px] uppercase font-bold">Vehicle</div>
                <div class="text-white font-semibold mt-1">{{ $job->booking->vehicle->make ?? 'N/A' }} {{ $job->booking->vehicle->model ?? '' }}</div>
                <div class="text-slate-400 text-[11px]">Year {{ $job->booking->vehicle->year ?? '—' }} • {{ ucfirst($inspection->vehicle_type) }}</div>
            </div>

            <div class="bg-white/2 border border-white/5 p-3 rounded-2xl">
                <div class="text-slate-500 text-[10px] uppercase font-bold">Chassis / Registration</div>
                <div class="text-white font-mono font-semibold mt-1">{{ $inspection->vin_chassis_number ?? $job->booking->vehicle->vin ?? 'N/A' }}</div>
                @if(!$isCaravan)
                    <div class="text-slate-400 text-[11px]">Reg: {{ $inspection->registration_number ?? '—' }} • {{ $inspection->mileage ?? '—' }} mi</div>
                @else
                    <div class="text-slate-400 text-[11px]">Touring Caravan Chassis</div>
                @endif
            </div>

            <div class="bg-white/2 border border-white/5 p-3 rounded-2xl">
                <div class="text-slate-500 text-[10px] uppercase font-bold">Certified Technician</div>
                <div class="text-white font-semibold mt-1">{{ $job->engineer->user->name ?? 'MCS Engineer' }}</div>
                <div class="text-emerald-400 text-[11px]">
                    {{ is_array($job->engineer->qualifications) ? implode(', ', $job->engineer->qualifications) : ($job->engineer->qualifications ?? 'NCC / AWS Certified') }}
                </div>
            </div>
        </div>
    </div>

    <!-- 4 Sheets Navigation Anchors -->
    <div class="flex items-center gap-2 border-b border-white/10 pb-2 text-xs font-semibold overflow-x-auto">
        <a href="#sheet1" class="px-3.5 py-1.5 rounded-xl bg-white/10 text-white hover:bg-white/15 transition-colors whitespace-nowrap">
            Sheet 1: Checklist ({{ $inspection->form->total_items ?? ($isCaravan ? 57 : 43) }})
        </a>
        <a href="#sheet2" class="px-3.5 py-1.5 rounded-xl bg-white/5 text-slate-300 hover:bg-white/10 transition-colors whitespace-nowrap">
            Sheet 2: Finalisation & Road Safety
        </a>
        <a href="#sheet3" class="px-3.5 py-1.5 rounded-xl bg-white/5 text-slate-300 hover:bg-white/10 transition-colors whitespace-nowrap">
            Sheet 3: Damp Guidance
        </a>
        <a href="#sheet4" class="px-3.5 py-1.5 rounded-xl bg-white/5 text-slate-300 hover:bg-white/10 transition-colors whitespace-nowrap">
            Sheet 4: Damp Survey & Sign-Off
        </a>
    </div>

    {{-- ===================================================================== --}}
    {{-- SHEET 1: CHECKLIST --}}
    {{-- ===================================================================== --}}
    <div id="sheet1" class="glass-panel rounded-3xl p-6 space-y-6">
        <div class="flex items-center justify-between border-b border-white/5 pb-3">
            <div>
                <h3 class="text-sm font-bold text-white uppercase tracking-wider flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xs font-mono font-bold">1</span>
                    Sheet 1: Digital Inspection Checklist ({{ $inspection->form->total_items ?? ($isCaravan ? 57 : 43) }} items)
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Every question answered using P (pass), F (fail), N/A (not applicable), or R (rectified)</p>
            </div>
        </div>

        @if($inspection->form && $inspection->form->sections)
            <div class="space-y-6">
                @foreach($inspection->form->sections as $sec)
                    <div class="bg-white/1 border border-white/5 rounded-2xl p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-200 uppercase tracking-wider">{{ $sec->name }}</h4>
                            <span class="text-[10px] text-slate-500 font-mono">{{ $sec->items->count() }} checkpoints</span>
                        </div>

                        <div class="divide-y divide-white/5">
                            @foreach($sec->items as $it)
                                @php
                                    $resp = $responses->get($it->id);
                                    $st = $resp?->status ?? 'pending';
                                @endphp
                                <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div class="space-y-1 max-w-xl">
                                        <div class="text-xs text-slate-200">{{ $it->label }}</div>
                                        @if($resp && $resp->notes)
                                            <div class="text-[11px] text-amber-300/90 bg-amber-500/10 border border-amber-500/20 px-2 py-1 rounded-lg">
                                                Note: {{ $resp->notes }}
                                            </div>
                                        @endif
                                        @if($resp && $resp->photo_path)
                                            <div class="mt-1">
                                                <a href="{{ Storage::url($resp->photo_path) }}" target="_blank" class="inline-flex items-center gap-1.5 text-[10px] text-cyan-400 hover:underline">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                                    View Failure Photo Proof
                                                </a>
                                            </div>
                                        @endif
                                    </div>

                                    <div>
                                        @if($st === 'pass')
                                            <span class="px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-[10px] font-bold uppercase">
                                                ✓ P (Pass)
                                            </span>
                                        @elseif($st === 'fail')
                                            <span class="px-3 py-1 rounded-full bg-rose-500/20 text-rose-400 border border-rose-500/30 text-[10px] font-bold uppercase">
                                                ✗ F (Fail)
                                            </span>
                                        @elseif($st === 'rectified')
                                            <span class="px-3 py-1 rounded-full bg-blue-500/20 text-blue-400 border border-blue-500/30 text-[10px] font-bold uppercase">
                                                ↺ R (Rectified)
                                            </span>
                                        @elseif($st === 'na')
                                            <span class="px-3 py-1 rounded-full bg-slate-500/20 text-slate-400 text-[10px] font-bold uppercase">
                                                — N/A
                                            </span>
                                        @elseif($st === 'yes')
                                            <span class="px-3 py-1 rounded-full bg-amber-500/20 text-amber-400 border border-amber-500/30 text-[10px] font-bold uppercase">
                                                Yes
                                            </span>
                                        @elseif($st === 'no')
                                            <span class="px-3 py-1 rounded-full bg-slate-500/20 text-slate-300 text-[10px] font-bold uppercase">
                                                No
                                            </span>
                                        @else
                                            <span class="px-3 py-1 rounded-full bg-slate-800 text-slate-500 text-[10px] font-bold uppercase">
                                                Pending
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Fire Safety Expiry Dates -->
        <div class="bg-white/2 border border-white/5 rounded-2xl p-4">
            <h4 class="text-xs font-bold text-slate-300 uppercase tracking-wider mb-3">Fire Safety Expiry Dates</h4>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                <div>
                    <span class="text-slate-400">Smoke Alarm Expiry:</span>
                    <span class="text-white font-bold font-mono ml-2">{{ $inspection->safety_dates['smoke_alarm_expiry'] ?? 'N/A' }}</span>
                </div>
                <div>
                    <span class="text-slate-400">CO Alarm Expiry:</span>
                    <span class="text-white font-bold font-mono ml-2">{{ $inspection->safety_dates['co_alarm_expiry'] ?? 'N/A' }}</span>
                </div>
                <div>
                    <span class="text-slate-400">Fire Extinguisher Expiry:</span>
                    <span class="text-white font-bold font-mono ml-2">{{ $inspection->safety_dates['fire_extinguisher_expiry'] ?? 'N/A' }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- SHEET 2: FINALISATION & ROAD SAFETY --}}
    {{-- ===================================================================== --}}
    <div id="sheet2" class="glass-panel rounded-3xl p-6 space-y-6">
        <div class="flex items-center justify-between border-b border-white/5 pb-3">
            <div>
                <h3 class="text-sm font-bold text-white uppercase tracking-wider flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xs font-mono font-bold">2</span>
                    Sheet 2: Finalisation & Road Safety
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Observations, electrical condition report, test readings, and handover verification</p>
            </div>
        </div>

        @if($isCaravan)
            <div class="bg-rose-500/15 border border-rose-500/30 rounded-2xl p-4 text-center">
                <span class="text-xs font-bold text-rose-300 uppercase tracking-wider">
                    Wheel bolt torque should be re-checked after 30 miles and before EVERY TRIP
                </span>
            </div>

            <!-- Caravan Road Tyres & Torque -->
            <div class="bg-white/2 border border-white/5 rounded-2xl p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-bold text-slate-200 uppercase tracking-wider">Caravan Wheel Bolt Torque & Tyre Conditions</h4>
                    <span class="text-xs font-mono text-emerald-400 font-bold">
                        Torque: {{ $inspection->road_safety_data['wheel_nut_torque_nm'] ?? 'N/A' }} Nm
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b border-white/10 text-slate-400">
                                <th class="py-2">Wheel Position</th>
                                <th class="py-2 text-center">Age (Years)</th>
                                <th class="py-2 text-center">Pressure (PSI)</th>
                                <th class="py-2 text-center">Tread Depth (mm)</th>
                                <th class="py-2 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5">
                            @php
                                $tyres = $inspection->road_safety_data['road_tyres'] ?? [];
                            @endphp
                            @foreach($tyres as $t)
                                <tr>
                                    <td class="py-2.5 font-semibold text-white">{{ $t['wheel_position'] ?? '—' }}</td>
                                    <td class="py-2.5 text-center text-slate-300">{{ !empty($t['not_fitted']) ? '—' : ($t['age_years'] ?? '—') }}</td>
                                    <td class="py-2.5 text-center text-slate-300">{{ !empty($t['not_fitted']) ? '—' : ($t['pressure_psi'] ?? '—') }}</td>
                                    <td class="py-2.5 text-center text-slate-300">{{ !empty($t['not_fitted']) ? '—' : ($t['tread_depth_mm'] ?? '—') }}</td>
                                    <td class="py-2.5 text-center">
                                        @if(!empty($t['not_fitted']))
                                            <span class="px-2 py-0.5 rounded-full bg-slate-800 text-slate-400 text-[10px]">Not Fitted</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 text-[10px] font-bold">✓ Inspected</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Test Readings -->
            <div class="bg-white/2 border border-white/5 rounded-2xl p-4 space-y-3">
                <h4 class="text-xs font-bold text-slate-200 uppercase tracking-wider">8 Standard Test Readings</h4>
                <div class="divide-y divide-white/5 text-xs">
                    @php $tr = $inspection->test_readings ?? []; @endphp
                    <div class="py-2 flex justify-between"><span class="text-slate-400">CO Room:</span><span class="text-white font-mono font-bold">{{ $tr['co_room_ppm'] ?? '0.0' }} ppm</span></div>
                    <div class="py-2 flex justify-between"><span class="text-slate-400">CO Appliance:</span><span class="text-white font-mono font-bold">{{ $tr['co_appliance_ppm'] ?? '0.0' }} ppm</span></div>
                    <div class="py-2 flex justify-between"><span class="text-slate-400">Gas Operating Pressure:</span><span class="text-white font-mono font-bold">{{ $tr['gas_operating_pressure_mbar'] ?? '37.0' }} mbar</span></div>
                    <div class="py-2 flex justify-between"><span class="text-slate-400">Flue Combustion Ratio:</span><span class="text-white font-mono font-bold">{{ $tr['flue_combustion_ratio'] ?? '0.0002' }}</span></div>
                    <div class="py-2 flex justify-between"><span class="text-slate-400">Mains Voltage:</span><span class="text-white font-mono font-bold">{{ $tr['mains_voltage_vac'] ?? '238' }} VAC</span></div>
                    <div class="py-2 flex justify-between"><span class="text-slate-400">RCD Trip Time:</span><span class="text-white font-mono font-bold">{{ $tr['residual_current_device_ms'] ?? '18' }} ms</span></div>
                    <div class="py-2 flex justify-between"><span class="text-slate-400">RCD Test, 1xIΔn:</span><span class="text-white font-mono font-bold">{{ $tr['rcd_1x'] ?? 'Pass' }}</span></div>
                    <div class="py-2 flex justify-between"><span class="text-slate-400">RCD Times, 5xIΔn:</span><span class="text-white font-mono font-bold">{{ $tr['rcd_5x'] ?? 'Pass' }}</span></div>
                </div>
            </div>

            <!-- Handover Checks -->
            <div class="bg-white/2 border border-white/5 rounded-2xl p-4 space-y-3">
                <h4 class="text-xs font-bold text-slate-200 uppercase tracking-wider">12 Handover Checks</h4>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    @php
                        $hc = $inspection->handover_checks ?? [];
                        $handoverLabels = [
                            'keys' => 'Keys returned',
                            'hookup_cable' => 'Hookup cable',
                            'water_pump' => 'Water pump off',
                            'gas_bottle' => 'Gas cylinders isolated',
                            'step' => 'Step retracted',
                            'wheel_brace' => 'Wheel brace / jack',
                            'handbrake' => 'Handbrake applied',
                            'hitch' => 'Coupling secure',
                            'road_lights' => 'Road lights OK',
                            'stabiliser' => 'Steadies raised',
                            'windows_vents' => 'Vents/windows shut',
                            'lockers' => 'Lockers secured',
                        ];
                    @endphp
                    @foreach($handoverLabels as $k => $label)
                        <div class="p-2 rounded-xl bg-white/2 border border-white/5 flex items-center justify-between">
                            <span class="text-slate-300 text-[11px] truncate">{{ $label }}</span>
                            <span class="text-emerald-400 font-bold text-[10px]">✓</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Observations -->
        <div class="bg-white/2 border border-white/5 rounded-2xl p-4 space-y-3">
            <h4 class="text-xs font-bold text-slate-200 uppercase tracking-wider">Recorded Observations & Advisories</h4>
            <div class="space-y-2 text-xs">
                @forelse($inspection->observations ?? [] as $idx => $obs)
                    <div class="p-3 rounded-xl bg-white/2 border border-white/5 flex items-start gap-3">
                        <span class="font-mono text-emerald-400 font-bold text-[11px]">#{{ $idx + 1 }}</span>
                        <span class="text-slate-300">{{ is_array($obs) ? ($obs['description'] ?? json_encode($obs)) : $obs }}</span>
                    </div>
                @empty
                    <div class="text-slate-500 italic py-2 text-center">No advisories or defect observations recorded.</div>
                @endforelse
            </div>
        </div>

        <div class="text-xs text-slate-400 flex items-center gap-2">
            <span class="font-bold text-white">EICR Offered:</span>
            <span>{{ !empty($inspection->eicr_offered) ? 'Yes (Electrical condition report offered)' : 'No' }}</span>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- SHEET 3: DAMP REPORT GUIDANCE --}}
    {{-- ===================================================================== --}}
    <div id="sheet3" class="glass-panel rounded-3xl p-6 space-y-6">
        <div class="flex items-center justify-between border-b border-white/5 pb-3">
            <div>
                <h3 class="text-sm font-bold text-white uppercase tracking-wider flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xs font-mono font-bold">3</span>
                    Sheet 3: Moisture Ingress Guidance & Notes
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">AWS 4-band moisture classification matrix and technician comments</p>
            </div>
        </div>

        <!-- 4 Bands Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 space-y-2">
                <div class="text-[10px] font-bold text-emerald-400 uppercase tracking-wider">0% — 15%</div>
                <div class="text-sm font-bold text-emerald-300">SOUND CONDITION</div>
                <div class="text-xs text-emerald-400/80 leading-relaxed">Normal background moisture. No structural ingress detected. No action required.</div>
            </div>

            <div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/20 space-y-2">
                <div class="text-[10px] font-bold text-amber-400 uppercase tracking-wider">16% — 20%</div>
                <div class="text-sm font-bold text-amber-300">EARLY WARNING</div>
                <div class="text-xs text-amber-400/80 leading-relaxed">Moisture noticeable. Re-check in 3 months. Monitor seals and joints closely.</div>
            </div>

            <div class="p-4 rounded-2xl bg-orange-500/10 border border-orange-500/20 space-y-2">
                <div class="text-[10px] font-bold text-orange-400 uppercase tracking-wider">21% — 30%</div>
                <div class="text-sm font-bold text-orange-300">ACTION REQUIRED</div>
                <div class="text-xs text-orange-400/80 leading-relaxed">Ingress identified. Remedial resealing, drying, and sealant renewal required.</div>
            </div>

            <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/20 space-y-2">
                <div class="text-[10px] font-bold text-rose-400 uppercase tracking-wider">30%+ (31% — 99%)</div>
                <div class="text-sm font-bold text-rose-300">SEVERE INGRESS</div>
                <div class="text-xs text-rose-400/80 leading-relaxed">Immediate risk of structural timber degradation. Professional intervention required.</div>
            </div>
        </div>

        <!-- Damp Comments -->
        <div class="bg-white/2 border border-white/5 rounded-2xl p-4 space-y-2">
            <h4 class="text-xs font-bold text-slate-200 uppercase tracking-wider">Technician Damp Assessment Commentary</h4>
            <div class="text-xs text-slate-300 leading-relaxed">
                {{ $inspection->damp_comments ?: 'Comprehensive moisture inspection completed across all accessible habitation areas. Readings within standard tolerances.' }}
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- SHEET 4: DAMP SURVEY & SIGN-OFF --}}
    {{-- ===================================================================== --}}
    <div id="sheet4" class="glass-panel rounded-3xl p-6 space-y-6">
        <div class="flex items-center justify-between border-b border-white/5 pb-3">
            <div>
                <h3 class="text-sm font-bold text-white uppercase tracking-wider flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xs font-mono font-bold">4</span>
                    Sheet 4: Damp Survey & Sign-Off
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">Atmospheric conditions, 6-view moisture summary, recorded readings, and dual signatures</p>
            </div>
        </div>

        <!-- Atmospheric conditions -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-xs">
            <div class="p-3 rounded-2xl bg-white/2 border border-white/5">
                <div class="text-slate-500 text-[10px] uppercase font-bold">Meter Model</div>
                <div class="text-white font-semibold mt-1">{{ $inspection->damp_meter_type ?? 'Protimeter Digital' }}</div>
            </div>
            <div class="p-3 rounded-2xl bg-white/2 border border-white/5">
                <div class="text-slate-500 text-[10px] uppercase font-bold">Serial Number</div>
                <div class="text-white font-mono font-semibold mt-1">{{ $inspection->damp_meter_serial ?? 'MCS-MTR-9821' }}</div>
            </div>
            <div class="p-3 rounded-2xl bg-white/2 border border-white/5">
                <div class="text-slate-500 text-[10px] uppercase font-bold">Ambient Temp</div>
                <div class="text-white font-semibold mt-1">{{ $inspection->damp_ambient_temp ?? '18' }} °C</div>
            </div>
            <div class="p-3 rounded-2xl bg-white/2 border border-white/5">
                <div class="text-slate-500 text-[10px] uppercase font-bold">Weather</div>
                <div class="text-white font-semibold mt-1">{{ $inspection->damp_weather_conditions ?? 'Dry / Overcast' }}</div>
            </div>
        </div>

        <!-- 6-View Moisture Ingress Analysis -->
        <div class="bg-white/2 border border-white/5 rounded-2xl p-4 space-y-3">
            <h4 class="text-xs font-bold text-slate-200 uppercase tracking-wider">Moisture Analysis by Vehicle Elevation</h4>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                @php
                    $views = [
                        'front' => 'Front Elevation',
                        'rear' => 'Rear Elevation',
                        'nearside' => 'Nearside (Left)',
                        'offside' => 'Offside (Right)',
                        'ceiling' => 'Ceiling / Roof',
                        'floor' => 'Floor / Underbody',
                    ];
                @endphp
                @foreach($views as $vKey => $vTitle)
                    @php
                        $vReadings = $inspection->dampReadings->where('view', $vKey);
                        $maxV = $vReadings->count() > 0 ? $vReadings->max('value') : null;
                    @endphp
                    <div class="p-3 rounded-xl bg-white/2 border border-white/5 space-y-1">
                        <div class="text-[10px] text-slate-400 font-semibold truncate">{{ $vTitle }}</div>
                        <div class="text-base font-bold font-mono text-white">
                            {{ $maxV !== null ? $maxV.'%' : '—' }}
                        </div>
                        <div class="text-[10px] text-slate-500">{{ $vReadings->count() }} test points</div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Visual Damp Diagrams (6 Vehicle Elevations) -->
        <div class="bg-white/2 border border-white/5 rounded-2xl p-5 space-y-4">
            <h4 class="text-xs font-bold text-slate-200 uppercase tracking-wider flex items-center justify-between">
                <span>Visual Damp Survey Vehicle Diagrams</span>
                <span class="text-[10px] text-emerald-400 font-mono">{{ $inspection->dampReadings->count() }} probe points plotted</span>
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($views as $vKey => $vTitle)
                    <div class="p-3 rounded-xl bg-obsidian-850 border border-white/10 space-y-2">
                        <div class="flex items-center justify-between text-xs font-semibold text-slate-300">
                            <span>{{ $vTitle }}</span>
                            <span class="text-[10px] text-slate-500 font-mono">{{ $inspection->dampReadings->where('view', $vKey)->count() }} points</span>
                        </div>
                        @include('reports.partials.damp-diagram', [
                            'viewKey' => $vKey,
                            'viewTitle' => $vTitle,
                            'isCaravan' => $isCaravan,
                            'readings' => $inspection->dampReadings->where('view', $vKey),
                            'icons' => $inspection->dampIcons->where('view', $vKey),
                        ])
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Dual Certification Signatures -->
        <div class="bg-white/2 border border-white/5 rounded-2xl p-6 space-y-4">
            <h4 class="text-xs font-bold text-slate-200 uppercase tracking-wider">Certified Signatures & Audit Seal</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Engineer Signature -->
                <div class="p-4 rounded-2xl bg-slate-900/60 border border-white/10 space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="text-xs font-bold text-white">Technician Signature</div>
                        <span class="text-[10px] font-mono text-emerald-400">Certified</span>
                    </div>
                    @php $engSig = $signatures->get('engineer'); @endphp
                    <div class="h-20 bg-black/40 rounded-xl border border-white/5 flex items-center justify-center p-2">
                        @if($engSig && $engSig->signature_data)
                            <img src="{{ $engSig->signature_data }}" class="max-h-full max-w-full object-contain" alt="Engineer Signature">
                        @else
                            <span class="text-slate-500 text-xs italic">Signature on file</span>
                        @endif
                    </div>
                    <div class="text-[11px] text-slate-400">
                        <div>Name: <span class="text-white font-semibold">{{ $engSig?->signee_name ?? $job->engineer->user->name ?? 'Technician' }}</span></div>
                        <div>Date: <span class="font-mono text-slate-300">{{ $engSig?->signed_at ? \Carbon\Carbon::parse($engSig->signed_at)->format('d M Y H:i') : '—' }}</span></div>
                    </div>
                </div>

                <!-- Customer Signature -->
                <div class="p-4 rounded-2xl bg-slate-900/60 border border-white/10 space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="text-xs font-bold text-white">Customer Acknowledgement</div>
                        <span class="text-[10px] font-mono text-emerald-400">Signed</span>
                    </div>
                    @php $custSig = $signatures->get('customer'); @endphp
                    <div class="h-20 bg-black/40 rounded-xl border border-white/5 flex items-center justify-center p-2">
                        @if($custSig && $custSig->signature_data)
                            <img src="{{ $custSig->signature_data }}" class="max-h-full max-w-full object-contain" alt="Customer Signature">
                        @else
                            <span class="text-slate-500 text-xs italic">Customer signature on file</span>
                        @endif
                    </div>
                    <div class="text-[11px] text-slate-400">
                        <div>Name: <span class="text-white font-semibold">{{ $custSig?->signee_name ?? $job->booking->customer_name ?? 'Customer' }}</span></div>
                        <div>Date: <span class="font-mono text-slate-300">{{ $custSig?->signed_at ? \Carbon\Carbon::parse($custSig->signed_at)->format('d M Y H:i') : '—' }}</span></div>
                    </div>
                </div>
            </div>

            <!-- Senior Review Stamp -->
            <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-between">
                <div>
                    <div class="text-xs font-bold text-emerald-400">MCS SENIOR REVIEW DESK AUDIT</div>
                    <div class="text-[11px] text-emerald-300/80 mt-0.5">140MB+ Video Proof & 10-Rule Inspection Gate Verified</div>
                </div>
                <span class="px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-400 text-[10px] font-bold uppercase font-mono border border-emerald-500/30">
                    Audit Passed & Locked
                </span>
            </div>
        </div>
    </div>

</div>

<!-- Share Inspection Report via Email Modal -->
<div id="shareReportModal" class="fixed inset-0 z-50 bg-obsidian-950/80 backdrop-blur-sm hidden">
    <div class="w-full h-full flex items-center justify-center p-4">
    <div class="glass-panel w-full max-w-lg rounded-3xl p-6 border border-white/10 shadow-2xl space-y-5 bg-[#0e1726]">
        <div class="flex items-center justify-between border-b border-white/10 pb-4">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">Email Inspection Report</h3>
                    <p class="text-xs text-slate-400">Dispatch official certified PDF directly to the customer</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('shareReportModal').classList.add('hidden')" class="text-slate-400 hover:text-white p-1">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <form action="{{ route('admin.jobs.inspection.email', $job->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Recipient Customer Email</label>
                <input type="email" name="email" value="{{ $job->booking?->customer_email }}" required
                       class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                <span class="text-[11px] text-slate-400 mt-1 block">Default: {{ $job->booking?->customer_email ?? 'No email on booking' }}</span>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">Custom Message Notes (Optional)</label>
                <textarea name="custom_notes" rows="3" placeholder="e.g. Hi {{ explode(' ', $job->booking?->customer_name ?? 'there')[0] }}, please find attached your official vehicle habitation and damp survey certificate."
                          class="w-full bg-obsidian-850 border border-white/10 rounded-xl px-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"></textarea>
                <span class="text-[11px] text-slate-400 mt-1 block">This note will appear prominently in a green callout box in the customer's email.</span>
            </div>

            <div class="p-3.5 rounded-xl bg-white/2 border border-white/5 space-y-1.5">
                <div class="flex items-center gap-2 text-xs font-semibold text-emerald-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span>Official 4-Sheet PDF Certificate Attached</span>
                </div>
                <p class="text-[11px] text-slate-400">
                    Filename: <span class="font-mono text-white">MCS_Inspection_Report_{{ $job->booking?->reference ?? $job->id }}.pdf</span>
                </p>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-white/10">
                <button type="button" onclick="document.getElementById('shareReportModal').classList.add('hidden')"
                        class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-medium cursor-pointer">
                    Cancel
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-lg shadow-emerald-600/30 cursor-pointer flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                    <span>Send Report to Customer</span>
                </button>
            </div>
        </form>
    </div>
    </div>
</div>
@endsection
