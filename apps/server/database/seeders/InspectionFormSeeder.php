<?php

namespace Database\Seeders;

use App\Models\InspectionForm;
use App\Models\InspectionItem;
use App\Models\InspectionSection;
use Illuminate\Database\Seeder;

class InspectionFormSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Seed verbatim inspection forms matching INSPECTION_BUILD_SPEC §5.
     */
    public function run(): void
    {
        $techNotice = "Service Technician: Please ensure that every question is answered correctly using P (pass), F (fail), N/A (not applicable) & R (rectified).\nRefer to manufacturers guidance for all components including torque settings and tyre pressures.";
        $fireDisclaimer = "IMPORTANT: All appliances are tested for operation only. This does not confirm that they are working to the prescribed standard. Additional servicing may be required for warranty purposes/products (e.g. fridge).";
        $dampPleaseNote = "We would emphasise that the above report accurately reflects the condition of your motorhome at the date stated. These readings may be subject to atmospheric conditions and the company cannot accept any liability for damp, which may become apparent at a future date. Completed in line with the latest AWS Damp Testing Matrix and carried out in accordance with the latest AWS service technician's handbook and manufacturers guidance in relation to areas required to tests. Only the inside of the habitation unit is tested. Personal belongings will not be removed from lockers and storage areas, which therefore, may limit the scope of the damp report.";

        $forms = [
            [
                'key' => 'motorhome',
                'name' => 'Habitation Service & Damp Report',
                'footer_text' => 'All work must be carried out in accordance with the latest Standard Working Procedures.',
                'technician_notice' => $techNotice,
                'finalisation_disclaimer' => "This service report only relates to the condition of the above mentioned motorhome at the time of completion of the service. It should not be regarded as evidence of the condition of the items at any other time. Important: Appliances are checked for operation only, additional servicing may be required for warranty purposes. The habitation service does not include any servicing of the base vehicle and road legal requirements.",
                'fire_safety_disclaimer' => $fireDisclaimer,
                'damp_please_note' => $dampPleaseNote,
                'red_banner' => null,
                'has_mileage' => true,
                'has_registration' => true,
                'has_tyres_torque' => false,
                'sections' => [
                    [
                        'key' => 'under',
                        'name' => 'Underbody',
                        'note' => null,
                        'items' => [
                            ['label' => 'Corner steadies (where applicable)', 'response_type' => 'pf_nar'],
                            ['label' => 'Folding steps (where applicable)', 'response_type' => 'pf_nar'],
                            ['label' => 'Under slung tanks and pipes', 'response_type' => 'pf_nar'],
                        ],
                    ],
                    [
                        'key' => 'elec',
                        'name' => 'Electrical system',
                        'note' => null,
                        'items' => [
                            ['label' => '230V and 12V fridge operation', 'response_type' => 'pf_nar'],
                            ['label' => 'Leisure battery (if fitted)', 'response_type' => 'pf_nar'],
                            ['label' => 'Interior lighting and equipment', 'response_type' => 'pf_nar'],
                            ['label' => 'Check fuse box and rating', 'response_type' => 'pf_nar'],
                            ['label' => 'Awning light', 'response_type' => 'pf_nar'],
                            ['label' => 'Wiring on ELV circuits (visual)', 'response_type' => 'pf_nar'],
                            ['label' => 'LV inlet plug and extension', 'response_type' => 'pf_nar'],
                            ['label' => 'Earth bonding continuity test', 'response_type' => 'pf_nar'],
                            ['label' => '230V consumer unit load test RCD', 'response_type' => 'pf_nar'],
                            ['label' => '230V sockets', 'response_type' => 'pf_nar'],
                            ['label' => 'Electric awning (if fitted)', 'response_type' => 'pf_nar'],
                            ['label' => 'Check operation of 230V appliances, fans and luminaires', 'response_type' => 'pf_nar'],
                            ['label' => 'Check any aftermarket items', 'response_type' => 'pf_nar'],
                            ['label' => 'Charge voltage', 'response_type' => 'pf_nar'],
                        ],
                    ],
                    [
                        'key' => 'gas',
                        'name' => 'LPG gas systems',
                        'note' => null,
                        'items' => [
                            ['label' => 'Regulator, gas hose, pipework and manifold', 'response_type' => 'pf_nar'],
                            ['label' => 'Carry out gas tightness check', 'response_type' => 'pf_nar'],
                            ['label' => 'Check security of LPG tank (if fitted)', 'response_type' => 'pf_nar'],
                            ['label' => 'Security of gas cylinder(s)', 'response_type' => 'pf_nar'],
                            ['label' => 'Ensure all gas dispersal vents are clear', 'response_type' => 'pf_nar'],
                            ['label' => 'Appliances: check operation of all gas appliances fitted including FFDs', 'response_type' => 'pf_nar'],
                        ],
                    ],
                    [
                        'key' => 'water',
                        'name' => 'Water system',
                        'note' => null,
                        'items' => [
                            ['label' => 'Water pump and pressure switch/microswitches', 'response_type' => 'pf_nar'],
                            ['label' => 'Taps, valves, pipes and tank (if fitted)', 'response_type' => 'pf_nar'],
                            ['label' => 'Water inlets', 'response_type' => 'pf_nar'],
                            ['label' => 'Waste system', 'response_type' => 'pf_nar'],
                            ['label' => 'Toilet', 'response_type' => 'pf_nar'],
                            ['label' => 'No test due to frost', 'response_type' => 'yes_no'],
                        ],
                    ],
                    [
                        'key' => 'body',
                        'name' => 'Bodywork',
                        'note' => null,
                        'items' => [
                            ['label' => 'Doors and windows', 'response_type' => 'pf_nar'],
                            ['label' => 'General condition of bodywork including roof', 'response_type' => 'pf_nar'],
                            ['label' => 'External seals and bonded joints condition', 'response_type' => 'pf_nar'],
                            ['label' => 'Body attachments: check security (including ladders, cycle racks, lockers, aerials, satellite dishes etc)', 'response_type' => 'pf_nar'],
                            ['label' => 'Floor', 'response_type' => 'pf_nar'],
                            ['label' => 'Furniture', 'response_type' => 'pf_nar'],
                            ['label' => 'Blinds and fly screens', 'response_type' => 'pf_nar'],
                            ['label' => 'Damp test: carry out and note reading on the separate damp report sheet', 'response_type' => 'pf_nar'],
                        ],
                    ],
                    [
                        'key' => 'vent',
                        'name' => 'Ventilation',
                        'note' => null,
                        'items' => [
                            ['label' => 'Fixed ventilation (low and high levels)', 'response_type' => 'pf_nar'],
                            ['label' => 'Roof lights', 'response_type' => 'pf_nar'],
                        ],
                    ],
                    [
                        'key' => 'fire',
                        'name' => 'Fire safety',
                        'note' => null,
                        'items' => [
                            ['label' => 'Press test button on smoke alarm to test electrical circuitry and sound alarm (if fitted)', 'response_type' => 'pf_nar'],
                            ['label' => 'Press test button on CO alarm to test electrical circuitry and sound alarm (if fitted)', 'response_type' => 'pf_nar'],
                            ['label' => 'If a fire extinguisher is fitted, check security of its housing (see below)', 'response_type' => 'pf_nar'],
                            ['label' => 'Smoke and/or carbon monoxide alarm(s) if fitted', 'response_type' => 'pf_nar'],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'caravan',
                'name' => 'Caravan Service & Damp Report',
                'footer_text' => 'All work must be carried out in accordance with the latest AWS Standard Working Procedures.',
                'technician_notice' => $techNotice,
                'finalisation_disclaimer' => "This service report only relates to the condition of the above mentioned motorhome at the time of completion of the service. It should not be regarded as evidence of the condition of the items at any other time. Important: Appliances are checked for operation only, additional servicing may be required for warranty purposes.",
                'fire_safety_disclaimer' => $fireDisclaimer,
                'damp_please_note' => $dampPleaseNote,
                'red_banner' => 'Wheel bolt torque should be re-checked after 30 miles and before EVERY TRIP',
                'has_mileage' => false,
                'has_registration' => false,
                'has_tyres_torque' => true,
                'sections' => [
                    [
                        'key' => 'chas',
                        'name' => 'Chassis and running gear',
                        'note' => null,
                        'items' => [
                            ['label' => 'Coupling head', 'response_type' => 'pf_nar'],
                            ['label' => 'Ball acting stabiliser', 'response_type' => 'pf_nar'],
                            ['label' => 'Coupling head gaiter', 'response_type' => 'pf_nar'],
                            ['label' => 'Breakaway cable and slip', 'response_type' => 'pf_nar'],
                            ['label' => 'Drawbar', 'response_type' => 'pf_nar'],
                            ['label' => 'Corner steadies', 'response_type' => 'pf_nar'],
                            ['label' => 'Spare wheel carrier (if fitted)', 'response_type' => 'pf_nar'],
                            ['label' => 'Jockey wheel', 'response_type' => 'pf_nar'],
                            ['label' => 'Chassis', 'response_type' => 'pf_nar'],
                            ['label' => 'Braking system', 'response_type' => 'pf_nar'],
                            ['label' => 'Wheels and tyres', 'response_type' => 'pf_nar'],
                            ['label' => 'Suspension and axle', 'response_type' => 'pf_nar'],
                            ['label' => 'Handbrake mechanism', 'response_type' => 'pf_nar'],
                        ],
                    ],
                    [
                        'key' => 'elec',
                        'name' => 'Electrical system',
                        'note' => null,
                        'items' => [
                            ['label' => '13pin/7pin plugs, cables and storage position', 'response_type' => 'pf_nar'],
                            ['label' => 'Road lights and reflectors', 'response_type' => 'pf_nar'],
                            ['label' => 'Leisure battery (if fitted)', 'response_type' => 'pf_nar'],
                            ['label' => 'Battery compartment', 'response_type' => 'pf_nar'],
                            ['label' => '230V and 12V fridge operation', 'response_type' => 'pf_nar'],
                            ['label' => 'Interior lighting and equipment', 'response_type' => 'pf_nar'],
                            ['label' => 'Awning light', 'response_type' => 'pf_nar'],
                            ['label' => 'Wiring on ELV circuits (visual)', 'response_type' => 'pf_nar'],
                            ['label' => 'LV inlet plug and extension lead', 'response_type' => 'pf_nar'],
                            ['label' => 'Earth bonding continuity test', 'response_type' => 'pf_nar'],
                            ['label' => '230V consumer unit load test RCD', 'response_type' => 'pf_nar'],
                            ['label' => '230V sockets', 'response_type' => 'pf_nar'],
                            ['label' => 'Charge voltage', 'response_type' => 'pf_nar'],
                            ['label' => 'Check operation of all 230V appliances, fans and luminaires', 'response_type' => 'pf_nar'],
                            ['label' => 'Check all aftermarket items', 'response_type' => 'pf_nar'],
                        ],
                    ],
                    [
                        'key' => 'gas',
                        'name' => 'LPG gas system',
                        'note' => '(Gas appliances not serviced unless requested)',
                        'items' => [
                            ['label' => 'Regulator, gas hose, pipework and manifold', 'response_type' => 'pf_nar'],
                            ['label' => 'Carry out gas tightness check', 'response_type' => 'pf_nar'],
                            ['label' => 'Appliances: check operation of all gas appliances fitted including FFDs', 'response_type' => 'pf_nar'],
                            ['label' => 'Security of gas cylinder(s)', 'response_type' => 'pf_nar'],
                            ['label' => 'Ensure all gas dispersal vents are clear', 'response_type' => 'pf_nar'],
                        ],
                    ],
                    [
                        'key' => 'water',
                        'name' => 'Water system',
                        'note' => null,
                        'items' => [
                            ['label' => 'Water pump and pressure switch/microswitches', 'response_type' => 'pf_nar'],
                            ['label' => 'Taps, valves, pipes and tank (if fitted)', 'response_type' => 'pf_nar'],
                            ['label' => 'Water inlets', 'response_type' => 'pf_nar'],
                            ['label' => 'Waste system', 'response_type' => 'pf_nar'],
                            ['label' => 'Toilet', 'response_type' => 'pf_nar'],
                            ['label' => 'No test due to frost', 'response_type' => 'yes_no'],
                        ],
                    ],
                    [
                        'key' => 'body',
                        'name' => 'Bodywork',
                        'note' => null,
                        'items' => [
                            ['label' => 'Doors and windows', 'response_type' => 'pf_nar'],
                            ['label' => 'General condition of bodywork including roof', 'response_type' => 'pf_nar'],
                            ['label' => 'External seals and bonded joints condition', 'response_type' => 'pf_nar'],
                            ['label' => 'Roof straps (if applicable)', 'response_type' => 'pf_nar'],
                            ['label' => 'Grab handles', 'response_type' => 'pf_nar'],
                            ['label' => 'Number plate: check it is marked BS AU 145d or BS Au 145 (mandatory since 1973) and check security and legibility', 'response_type' => 'pf_nar'],
                            ['label' => 'Floor', 'response_type' => 'pf_nar'],
                            ['label' => 'Furniture', 'response_type' => 'pf_nar'],
                            ['label' => 'Blinds and fly screens', 'response_type' => 'pf_nar'],
                            ['label' => 'Rising roof (if applicable)', 'response_type' => 'pf_nar'],
                            ['label' => 'Charge voltage', 'response_type' => 'pf_nar'], // Intentionally repeated in bodywork
                            ['label' => 'Damp test: carry out and note reading on the separate damp report sheet', 'response_type' => 'pf_nar'],
                        ],
                    ],
                    [
                        'key' => 'vent',
                        'name' => 'Ventilation',
                        'note' => null,
                        'items' => [
                            ['label' => 'Fixed ventilation (low and high levels)', 'response_type' => 'pf_nar'],
                            ['label' => 'Roof lights', 'response_type' => 'pf_nar'],
                        ],
                    ],
                    [
                        'key' => 'fire',
                        'name' => 'Fire safety',
                        'note' => null,
                        'items' => [
                            ['label' => 'Press test button on smoke alarm to test electrical circuitry and sound alarm (if fitted)', 'response_type' => 'pf_nar'],
                            ['label' => 'Press test button on CO alarm to test electrical circuitry and sound alarm (if fitted)', 'response_type' => 'pf_nar'],
                            ['label' => 'If a fire extinguisher is fitted, check security of its housing (see below)', 'response_type' => 'pf_nar'],
                            ['label' => 'Smoke and/or carbon monoxide alarm(s) if fitted', 'response_type' => 'pf_nar'],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($forms as $formData) {
            $sections = $formData['sections'];
            unset($formData['sections']);

            $form = InspectionForm::updateOrCreate(
                ['key' => $formData['key']],
                $formData
            );

            foreach ($sections as $secIdx => $secData) {
                $items = $secData['items'];
                unset($secData['items']);
                $secData['sort_order'] = $secIdx;
                $secData['inspection_form_id'] = $form->id;

                $section = InspectionSection::updateOrCreate(
                    [
                        'inspection_form_id' => $form->id,
                        'key' => $secData['key'],
                    ],
                    $secData
                );

                foreach ($items as $itemIdx => $itemData) {
                    $itemData['sort_order'] = $itemIdx;
                    $itemData['inspection_section_id'] = $section->id;

                    InspectionItem::updateOrCreate(
                        [
                            'inspection_section_id' => $section->id,
                            'label' => $itemData['label'],
                            'sort_order' => $itemIdx,
                        ],
                        $itemData
                    );
                }
            }
        }
    }
}
