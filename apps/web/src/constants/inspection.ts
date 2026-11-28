/**
 * @file src/constants/inspection.ts
 * @description Verbatim motorhome inspection constants, checklist seed data, disclaimers, and damp matrix.
 * Accurately transcribed from INSPECTION_BUILD_SPEC.md §5.
 */

import type {
  InspectionSectionDef,
  DampBandDef,
  DampViewKey,
  DampIconType,
  InspectionFormData,
} from "@/interface/inspection";

/**
 * 5.1 Motorhome checklist (43 lines, 7 sections)
 * Verbatim transcription from legal inspection paperwork.
 */
export const MOTORHOME_SECTIONS: readonly InspectionSectionDef[] = [
  {
    key: "under",
    name: "Underbody",
    items: [
      { id: "under0", label: "Corner steadies (where applicable)", responseType: "pf_nar" },
      { id: "under1", label: "Folding steps (where applicable)", responseType: "pf_nar" },
      { id: "under2", label: "Under slung tanks and pipes", responseType: "pf_nar" },
    ],
  },
  {
    key: "elec",
    name: "Electrical system",
    items: [
      { id: "elec0", label: "230V and 12V fridge operation", responseType: "pf_nar" },
      { id: "elec1", label: "Leisure battery (if fitted)", responseType: "pf_nar" },
      { id: "elec2", label: "Interior lighting and equipment", responseType: "pf_nar" },
      { id: "elec3", label: "Check fuse box and rating", responseType: "pf_nar" },
      { id: "elec4", label: "Awning light", responseType: "pf_nar" },
      { id: "elec5", label: "Wiring on ELV circuits (visual)", responseType: "pf_nar" },
      { id: "elec6", label: "LV inlet plug and extension", responseType: "pf_nar" },
      { id: "elec7", label: "Earth bonding continuity test", responseType: "pf_nar" },
      { id: "elec8", label: "230V consumer unit load test RCD", responseType: "pf_nar" },
      { id: "elec9", label: "230V sockets", responseType: "pf_nar" },
      { id: "elec10", label: "Electric awning (if fitted)", responseType: "pf_nar" },
      { id: "elec11", label: "Check operation of 230V appliances, fans and luminaires", responseType: "pf_nar" },
      { id: "elec12", label: "Check any aftermarket items", responseType: "pf_nar" },
      { id: "elec13", label: "Charge voltage", responseType: "pf_nar" },
    ],
  },
  {
    key: "gas",
    name: "LPG gas systems",
    items: [
      { id: "gas0", label: "Regulator, gas hose, pipework and manifold", responseType: "pf_nar" },
      { id: "gas1", label: "Carry out gas tightness check", responseType: "pf_nar" },
      { id: "gas2", label: "Check security of LPG tank (if fitted)", responseType: "pf_nar" },
      { id: "gas3", label: "Security of gas cylinder(s)", responseType: "pf_nar" },
      { id: "gas4", label: "Ensure all gas dispersal vents are clear", responseType: "pf_nar" },
      { id: "gas5", label: "Appliances: check operation of all gas appliances fitted including FFDs", responseType: "pf_nar" },
    ],
  },
  {
    key: "water",
    name: "Water system",
    items: [
      { id: "water0", label: "Water pump and pressure switch/microswitches", responseType: "pf_nar" },
      { id: "water1", label: "Taps, valves, pipes and tank (if fitted)", responseType: "pf_nar" },
      { id: "water2", label: "Water inlets", responseType: "pf_nar" },
      { id: "water3", label: "Waste system", responseType: "pf_nar" },
      { id: "water4", label: "Toilet", responseType: "pf_nar" },
      { id: "water5", label: "No test due to frost", responseType: "yes_no" },
    ],
  },
  {
    key: "body",
    name: "Bodywork",
    items: [
      { id: "body0", label: "Doors and windows", responseType: "pf_nar" },
      { id: "body1", label: "General condition of bodywork including roof", responseType: "pf_nar" },
      { id: "body2", label: "External seals and bonded joints condition", responseType: "pf_nar" },
      { id: "body3", label: "Body attachments: check security (including ladders, cycle racks, lockers, aerials, satellite dishes etc)", responseType: "pf_nar" },
      { id: "body4", label: "Floor", responseType: "pf_nar" },
      { id: "body5", label: "Furniture", responseType: "pf_nar" },
      { id: "body6", label: "Blinds and fly screens", responseType: "pf_nar" },
      { id: "body7", label: "Damp test: carry out and note reading on the separate damp report sheet", responseType: "pf_nar" },
    ],
  },
  {
    key: "vent",
    name: "Ventilation",
    items: [
      { id: "vent0", label: "Fixed ventilation (low and high levels)", responseType: "pf_nar" },
      { id: "vent1", label: "Roof lights", responseType: "pf_nar" },
    ],
  },
  {
    key: "fire",
    name: "Fire safety",
    items: [
      { id: "fire0", label: "Press test button on smoke alarm to test electrical circuitry and sound alarm (if fitted)", responseType: "pf_nar" },
      { id: "fire1", label: "Press test button on CO alarm to test electrical circuitry and sound alarm (if fitted)", responseType: "pf_nar" },
      { id: "fire2", label: "If a fire extinguisher is fitted, check security of its housing (see below)", responseType: "pf_nar" },
      { id: "fire3", label: "Smoke and/or carbon monoxide alarm(s) if fitted", responseType: "pf_nar" },
    ],
  },
];

/**
 * 5.2 Caravan checklist (57 lines, 7 sections)
 * Verbatim transcription from official tourer caravan paperwork.
 */
export const CARAVAN_SECTIONS: readonly InspectionSectionDef[] = [
  {
    key: "chas",
    name: "Chassis and running gear",
    items: [
      { id: "chas0", label: "Coupling head", responseType: "pf_nar" },
      { id: "chas1", label: "Ball acting stabiliser", responseType: "pf_nar" },
      { id: "chas2", label: "Coupling head gaiter", responseType: "pf_nar" },
      { id: "chas3", label: "Breakaway cable and slip", responseType: "pf_nar" },
      { id: "chas4", label: "Drawbar", responseType: "pf_nar" },
      { id: "chas5", label: "Corner steadies", responseType: "pf_nar" },
      { id: "chas6", label: "Spare wheel carrier (if fitted)", responseType: "pf_nar" },
      { id: "chas7", label: "Jockey wheel", responseType: "pf_nar" },
      { id: "chas8", label: "Chassis", responseType: "pf_nar" },
      { id: "chas9", label: "Braking system", responseType: "pf_nar" },
      { id: "chas10", label: "Wheels and tyres", responseType: "pf_nar" },
      { id: "chas11", label: "Suspension and axle", responseType: "pf_nar" },
      { id: "chas12", label: "Handbrake mechanism", responseType: "pf_nar" },
    ],
  },
  {
    key: "elec",
    name: "Electrical system",
    items: [
      { id: "elec0", label: "13pin/7pin plugs, cables and storage position", responseType: "pf_nar" },
      { id: "elec1", label: "Road lights and reflectors", responseType: "pf_nar" },
      { id: "elec2", label: "Leisure battery (if fitted)", responseType: "pf_nar" },
      { id: "elec3", label: "Battery compartment", responseType: "pf_nar" },
      { id: "elec4", label: "230V and 12V fridge operation", responseType: "pf_nar" },
      { id: "elec5", label: "Interior lighting and equipment", responseType: "pf_nar" },
      { id: "elec6", label: "Awning light", responseType: "pf_nar" },
      { id: "elec7", label: "Wiring on ELV circuits (visual)", responseType: "pf_nar" },
      { id: "elec8", label: "LV inlet plug and extension lead", responseType: "pf_nar" },
      { id: "elec9", label: "Earth bonding continuity test", responseType: "pf_nar" },
      { id: "elec10", label: "230V consumer unit load test RCD", responseType: "pf_nar" },
      { id: "elec11", label: "230V sockets", responseType: "pf_nar" },
      { id: "elec12", label: "Charge voltage", responseType: "pf_nar" },
      { id: "elec13", label: "Check operation of all 230V appliances, fans and luminaires", responseType: "pf_nar" },
      { id: "elec14", label: "Check all aftermarket items", responseType: "pf_nar" },
    ],
  },
  {
    key: "gas",
    name: "LPG gas system",
    items: [
      { id: "gas0", label: "Regulator, gas hose, pipework and manifold", responseType: "pf_nar" },
      { id: "gas1", label: "Carry out gas tightness check", responseType: "pf_nar" },
      { id: "gas2", label: "Appliances: check operation of all gas appliances fitted including FFDs", responseType: "pf_nar" },
      { id: "gas3", label: "Security of gas cylinder(s)", responseType: "pf_nar" },
      { id: "gas4", label: "Ensure all gas dispersal vents are clear", responseType: "pf_nar" },
    ],
  },
  {
    key: "water",
    name: "Water system",
    items: [
      { id: "water0", label: "Water pump and pressure switch/microswitches", responseType: "pf_nar" },
      { id: "water1", label: "Taps, valves, pipes and tank (if fitted)", responseType: "pf_nar" },
      { id: "water2", label: "Water inlets", responseType: "pf_nar" },
      { id: "water3", label: "Waste system", responseType: "pf_nar" },
      { id: "water4", label: "Toilet", responseType: "pf_nar" },
      { id: "water5", label: "No test due to frost", responseType: "yes_no" },
    ],
  },
  {
    key: "body",
    name: "Bodywork",
    items: [
      { id: "body0", label: "Doors and windows", responseType: "pf_nar" },
      { id: "body1", label: "General condition of bodywork including roof", responseType: "pf_nar" },
      { id: "body2", label: "External seals and bonded joints condition", responseType: "pf_nar" },
      { id: "body3", label: "Roof straps (if applicable)", responseType: "pf_nar" },
      { id: "body4", label: "Grab handles", responseType: "pf_nar" },
      { id: "body5", label: "Number plate: check it is marked BS AU 145d or BS Au 145 (mandatory since 1973) and check security and legibility", responseType: "pf_nar" },
      { id: "body6", label: "Floor", responseType: "pf_nar" },
      { id: "body7", label: "Furniture", responseType: "pf_nar" },
      { id: "body8", label: "Blinds and fly screens", responseType: "pf_nar" },
      { id: "body9", label: "Rising roof (if applicable)", responseType: "pf_nar" },
      { id: "body10", label: "Charge voltage", responseType: "pf_nar" },
      { id: "body11", label: "Damp test: carry out and note reading on the separate damp report sheet", responseType: "pf_nar" },
    ],
  },
  {
    key: "vent",
    name: "Ventilation",
    items: [
      { id: "vent0", label: "Fixed ventilation (low and high levels)", responseType: "pf_nar" },
      { id: "vent1", label: "Roof lights", responseType: "pf_nar" },
    ],
  },
  {
    key: "fire",
    name: "Fire safety",
    items: [
      { id: "fire0", label: "Press test button on smoke alarm to test electrical circuitry and sound alarm (if fitted)", responseType: "pf_nar" },
      { id: "fire1", label: "Press test button on CO alarm to test electrical circuitry and sound alarm (if fitted)", responseType: "pf_nar" },
      { id: "fire2", label: "If a fire extinguisher is fitted, check security of its housing (see below)", responseType: "pf_nar" },
      { id: "fire3", label: "Smoke and/or carbon monoxide alarm(s) if fitted", responseType: "pf_nar" },
    ],
  },
];

/**
 * 5.3 Fire safety dates (both forms, on checklist sheet inside Fire safety section)
 */
export const FIRE_SAFETY_DATES = [
  { key: "smoke" as const, label: "Smoke alarm expiry date (if visible)" },
  { key: "co" as const, label: "Carbon monoxide alarm expiry date (if visible)" },
  { key: "ext" as const, label: "Fire extinguisher expiry date" },
];

/**
 * 5.4 Test readings (both forms, on Finalisation)
 * Exact IΔn glyphs preserved.
 */
export const TEST_READINGS = [
  { key: "bat" as const, label: "Battery rest voltage" },
  { key: "rcd1" as const, label: "RCD test, 1xIΔn" },
  { key: "rcd5" as const, label: "RCD times, 5xIΔn" },
  { key: "earth" as const, label: "Earth bond, chassis Ω" },
  { key: "cont" as const, label: "Continuity test, gas Ω" },
  { key: "chg" as const, label: "Charger voltage" },
  { key: "hose" as const, label: "Gas hose expiry date" },
  { key: "reg" as const, label: "Regulator age" },
];

/**
 * 5.5 Handover checks (12 checks, two columns)
 */
export const HANDOVER_CHECKS: readonly string[] = [
  "Gas turned off",
  "Lights turned off",
  "Roof lights latched",
  "Water pump turned off",
  "Windows locked",
  "12V/main power switch turned off",
  "All cupboards closed/latched",
  "Old parts left in vehicle (if suitable)", // N/A allowed
  "Exterior lockers locked",
  "Service book stamped",
  "Exterior door locked",
  "Protective coverings removed",
];

export const OLDPARTS_CHECK = "Old parts left in vehicle (if suitable)";

/**
 * 5.7 Damp bands and guidelines
 */
export const DAMP_BANDS: readonly DampBandDef[] = [
  {
    key: "green",
    range: "0 to 15%",
    guidance: "No cause for concern. Only readings of over 15% are recorded.",
    colorHex: "#22c55e",
    badgeBg: "bg-[#22c55e]",
    textColor: "text-[#0F172A]",
  },
  {
    key: "amber",
    range: "15 to 20%",
    guidance: "May require further investigation. Compare with average readings and consider a recheck after 3 months.",
    colorHex: "#eab308",
    badgeBg: "bg-[#eab308]",
    textColor: "text-[#0F172A]",
  },
  {
    key: "orange",
    range: "20 to 30%",
    guidance: "Will require further investigation to look for other possible indications of water ingress. Possible resealing required to avoid further degrading.",
    colorHex: "#f97316",
    badgeBg: "bg-[#f97316]",
    textColor: "text-[#0F172A]",
  },
  {
    key: "red",
    range: "30% and over",
    guidance: "May indicate that structural damage or deterioration is occurring. Possible resealing required to avoid further degrading, followed by immediate rectification action as necessary.",
    colorHex: "#ef4444",
    badgeBg: "bg-[#ef4444]",
    textColor: "text-white",
  },
];

/**
 * Approved prototype banding rule (§5.7):
 * 15 -> green, 20 -> amber, 30 -> red
 */
export function calculateDampBand(value: number): "green" | "amber" | "orange" | "red" {
  if (value >= 30) return "red";
  if (value > 20) return "orange";
  if (value > 15) return "amber";
  return "green";
}

/**
 * 5.8 Damp survey views and icon toolbox
 */
export const DAMP_VIEWS: readonly DampViewKey[] = [
  "nearside",
  "offside",
  "front",
  "rear",
  "ceiling",
  "floor",
];

export const DAMP_TOOLS: readonly { type: DampIconType; label: string }[] = [
  { type: "window", label: "Window" },
  { type: "windowsq", label: "Window sq." },
  { type: "ac", label: "AC unit" },
  { type: "acsq", label: "AC sq." },
  { type: "fan", label: "Fan" },
  { type: "toilet", label: "Toilet" },
  { type: "shower", label: "Shower" },
  { type: "notest", label: "No test" },
];

/**
 * 5.10 Disclaimers verbatim
 */
export const DISCLAIMER_FIRE_SAFETY =
  "IMPORTANT: All appliances are tested for operation only. This does not confirm that they are working to the prescribed standard. Additional servicing may be required for warranty purposes/products (e.g. fridge).";

export const DISCLAIMER_MOTORHOME_FINAL =
  "This service report only relates to the condition of the above mentioned motorhome at the time of completion of the service. It should not be regarded as evidence of the condition of the items at any other time. Important: Appliances are checked for operation only, additional servicing may be required for warranty purposes. The habitation service does not include any servicing of the base vehicle and road legal requirements.";

export const DAMP_PLEASE_NOTE =
  "We would emphasise that the above report accurately reflects the condition of your motorhome at the date stated. These readings may be subject to atmospheric conditions and the company cannot accept any liability for damp, which may become apparent at a future date. Completed in line with the latest AWS Damp Testing Matrix and carried out in accordance with the latest AWS service technician's handbook and manufacturers guidance in relation to areas required to tests. Only the inside of the habitation unit is tested. Personal belongings will not be removed from lockers and storage areas, which therefore, may limit the scope of the damp report.";

export const MOTORHOME_FOOTER =
  "All work must be carried out in accordance with the latest Standard Working Procedures.";

export const CARAVAN_TYRE_COLUMNS = ["N/S/F", "N/S/R", "O/S/F", "O/S/R", "Spare"] as const;

export const CARAVAN_TYRE_ROWS = [
  { key: "age" as const, label: "Tyre age" },
  { key: "psi" as const, label: "Pressure (PSI or BAR)" },
  { key: "mm" as const, label: "Tread depth (mm)" },
] as const;

export const CARAVAN_TORQUE_FIELDS = [
  { key: "torque" as const, label: "Torque setting (Nm)", required: true, na_allowed: false },
  { key: "tsig" as const, label: "Signature", required: true, na_allowed: false },
  { key: "tname" as const, label: "Name", required: true, na_allowed: false },
  { key: "tsig2" as const, label: "Double check signature (if possible)", required: true, na_allowed: true },
  { key: "tname2" as const, label: "Double check name", required: true, na_allowed: true },
] as const;

export const CARAVAN_RED_BANNER =
  "Wheel bolt torque should be re-checked after 30 miles and before EVERY TRIP";

export const CARAVAN_TYRE_NOTE =
  "Recommended replacement if over 5 years old and never use beyond 7 years old. Rear columns apply to twin-axle tourers.";

export const DISCLAIMER_CARAVAN_FINAL =
  "This service report only relates to the condition of the above mentioned motorhome at the time of completion of the service. It should not be regarded as evidence of the condition of the items at any other time. Important: Appliances are checked for operation only, additional servicing may be required for warranty purposes.";

export const CARAVAN_FOOTER =
  "All work must be carried out in accordance with the latest AWS Standard Working Procedures.";

/**
 * Initial empty form values for react-hook-form
 */
export const INITIAL_INSPECTION_VALUES: InspectionFormData = {
  vehicleType: "motorhome",
  vin: "",
  registration: "",
  mileage: "",
  jobReference: "",
  checklistResponses: {},
  checklistNotes: {},
  checklistPhotos: {},
  safetyDates: {
    smoke: "",
    co: "",
    ext: "",
  },
  observations: [{ text: "", repaired: false }],
  eicr: "",
  handoverChecks: {},
  testReadings: {
    bat: "",
    rcd1: "",
    rcd5: "",
    earth: "",
    cont: "",
    chg: "",
    hose: "",
    reg: "",
  },
  torque: {
    torque: "",
    tsig: "",
    tname: "",
    tsig2: "",
    tname2: "",
  },
  tyres: {},
  tyreNotFitted: {},
  dampComments: "",
  dampData: {
    nearside: { pins: [], icons: [] },
    offside: { pins: [], icons: [] },
    front: { pins: [], icons: [] },
    rear: { pins: [], icons: [] },
    ceiling: { pins: [], icons: [] },
    floor: { pins: [], icons: [] },
  },
  meterConditions: {
    calibration: "",
    weather: "",
    temperature: "",
    meterModel: "",
  },
  videoProof: null,
  photoProof: [],
  signatures: {
    engineerSignature: "",
    engineerSignedAt: "",
    customerSignature: "",
    customerSignedAt: "",
  },
};

