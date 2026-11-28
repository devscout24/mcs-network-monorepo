/**
 * @file src/interface/inspection.ts
 * @description Comprehensive TypeScript interfaces for MCS Network Motorhome & Caravan Digital Inspection forms.
 * Follows INSPECTION_BUILD_SPEC.md exactly.
 */

export type VehicleInspectionType = "motorhome" | "caravan";

export type ChecklistResponseStatus =
  | "pending"
  | "pass"
  | "fail"
  | "na"
  | "rectified"
  | "yes"
  | "no"
  | "advisory"; // advisory is legacy read-only

export interface InspectionItemDef {
  id: string;
  label: string;
  responseType: "pf_nar" | "yes_no";
}

export interface InspectionSectionDef {
  key: string;
  name: string;
  items: InspectionItemDef[];
}

export type DampBandKey = "green" | "amber" | "orange" | "red";

export interface DampBandDef {
  key: DampBandKey;
  range: string;
  guidance: string;
  colorHex: string;
  badgeBg: string;
  textColor: string;
}

export type DampViewKey =
  | "front"
  | "rear"
  | "nearside"
  | "offside"
  | "ceiling"
  | "floor";

export type DampIconType =
  | "window"
  | "windowsq"
  | "ac"
  | "acsq"
  | "fan"
  | "toilet"
  | "shower"
  | "notest";

export interface DampReadingPin {
  id: string;
  x: number; // 0..1 normalised against SVG viewBox
  y: number; // 0..1 normalised against SVG viewBox
  value: number; // 0..99
  band: DampBandKey;
}

export interface DampPlacedIcon {
  id: number;
  type: DampIconType;
  x: number; // 0..1 normalised against SVG viewBox
  y: number; // 0..1 normalised against SVG viewBox
  rotation: number; // 0..359 degrees
  scale: number; // 0.6..2.4
}

export interface DampViewData {
  pins: DampReadingPin[];
  icons: DampPlacedIcon[];
}

export interface ObservationLine {
  text: string;
  repaired: boolean;
}

export interface DampMeterConditions {
  calibration: string;
  weather: string;
  temperature: string;
  meterModel: string;
}

export interface InspectionHeaderData {
  customerName: string;
  customerAddress?: string;
  appointmentDate?: string;
  makeModel: string;
  vin: string;
  registration?: string;
  mileage?: string;
  jobReference: string;
  serviceTitle: string;
}

export interface InspectionMediaItem {
  id: string;
  type: "video" | "photo";
  name: string;
  url: string;
  size?: string;
}

export interface InspectionSignatures {
  engineerSignature?: string; // Base64 data URL
  engineerSignedAt?: string;
  customerSignature?: string; // Base64 data URL
  customerSignedAt?: string;
  mcsSignature?: string; // Reserved locked slot
}

export interface CaravanTorqueData {
  torque: string;
  tsig: string;
  tname: string;
  tsig2: string;
  tname2: string;
}

/**
 * Full inspection form state managed by react-hook-form
 */
export interface InspectionFormData {
  vehicleType: VehicleInspectionType;

  // Vehicle details
  vin: string;
  registration: string;
  mileage: string;
  jobReference: string;

  // Checklist responses: key is section.id + index, e.g. "chas0", "under0", "elec1"
  checklistResponses: Record<string, ChecklistResponseStatus>;
  checklistNotes: Record<string, string>;
  checklistPhotos: Record<string, string>; // base64 or photo URL

  // Fire safety date fields
  safetyDates: {
    smoke: string; // date or "N/A"
    co: string; // date or "N/A"
    ext: string; // date or "N/A"
  };

  // Finalisation (Sheet 2)
  observations: ObservationLine[];
  eicr: "Yes" | "No" | "N/A" | "";
  handoverChecks: Record<string, boolean | "N/A">; // keys: "h:Gas turned off", etc.
  testReadings: {
    bat: string;
    rcd1: string;
    rcd5: string;
    earth: string;
    cont: string;
    chg: string;
    hose: string;
    reg: string;
  };

  // Caravan specific finalisation fields
  torque: CaravanTorqueData;
  tyres: Record<string, string>; // e.g. "age_0", "psi_0", "mm_0"
  tyreNotFitted: Record<number, boolean>; // column index 0..4

  // Damp notes (Sheet 3)
  dampComments: string;

  // Damp survey (Sheet 4)
  dampData: Record<DampViewKey, DampViewData>;
  meterConditions: DampMeterConditions;

  // Job proof
  videoProof?: InspectionMediaItem | null;
  photoProof: InspectionMediaItem[];

  // Signatures
  signatures: InspectionSignatures;

  // Testing & QA validation bypass
  bypassValidation?: boolean;
}

/**
 * Grouped validation failure for missing items banner
 */
export interface GroupedProblem {
  groupKey: string;
  label: string;
  count: number;
  step: InspectionWizardStep;
  sectionKey?: string;
  targetField?: string;
}

export type InspectionWizardStep =
  | "job"
  | "details"
  | "check"
  | "final"
  | "dampnotes"
  | "damp"
  | "proof"
  | "sign"
  | "done";
