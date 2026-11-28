/**
 * @file src/lib/validations/inspection.schema.ts
 * @description Zod validation schemas and grouped problems evaluator for MCS Network Motorhome & Caravan Inspections.
 * Implements the 10-rule submit gate from INSPECTION_BUILD_SPEC.md §9.
 */

import { z } from "zod";
import {
  MOTORHOME_SECTIONS,
  CARAVAN_SECTIONS,
  FIRE_SAFETY_DATES,
  TEST_READINGS,
  HANDOVER_CHECKS,
  OLDPARTS_CHECK,
  CARAVAN_TYRE_COLUMNS,
  CARAVAN_TYRE_ROWS,
  CARAVAN_TORQUE_FIELDS,
} from "@/constants/inspection";
import type {
  InspectionFormData,
  InspectionSectionDef,
  GroupedProblem,
  InspectionWizardStep,
  DampViewKey,
} from "@/interface/inspection";

/**
 * Base Zod Schema for Vehicle Details
 */
export const vehicleDetailsSchema = z.object({
  vin: z.string().min(1, "VIN is required"),
  registration: z.string().optional(),
  mileage: z.string().optional(),
  jobReference: z.string().min(1, "Job reference is required"),
});

/**
 * Single observation line
 */
export const observationLineSchema = z.object({
  text: z.string(),
  repaired: z.boolean(),
});

export const caravanTorqueSchema = z.object({
  torque: z.string(),
  tsig: z.string(),
  tname: z.string(),
  tsig2: z.string(),
  tname2: z.string(),
});

export const checklistResponseStatusSchema = z.enum([
  "pending",
  "pass",
  "fail",
  "na",
  "rectified",
  "yes",
  "no",
  "advisory",
]);

export const dampReadingPinSchema = z.object({
  id: z.string(),
  x: z.number(),
  y: z.number(),
  value: z.number(),
  band: z.enum(["green", "amber", "orange", "red"]),
});

export const dampPlacedIconSchema = z.object({
  id: z.number(),
  type: z.enum([
    "window",
    "windowsq",
    "ac",
    "acsq",
    "fan",
    "toilet",
    "shower",
    "notest",
  ]),
  x: z.number(),
  y: z.number(),
  rotation: z.number(),
  scale: z.number(),
});

export const dampViewDataSchema = z.object({
  pins: z.array(dampReadingPinSchema),
  icons: z.array(dampPlacedIconSchema),
});

export const inspectionMediaItemSchema = z.object({
  id: z.string(),
  type: z.enum(["video", "photo"]),
  name: z.string(),
  url: z.string(),
  size: z.string().optional(),
});

/**
 * Zod Schema for full inspection state
 */
export const inspectionFormSchema = z.object({
  vehicleType: z.enum(["motorhome", "caravan"]),
  vin: z.string().min(1, "VIN number is required"),
  registration: z.string(),
  mileage: z.string(),
  jobReference: z.string().min(1, "Job reference is required"),
  checklistResponses: z.record(z.string(), checklistResponseStatusSchema),
  checklistNotes: z.record(z.string(), z.string()),
  checklistPhotos: z.record(z.string(), z.string()),
  safetyDates: z.object({
    smoke: z.string(),
    co: z.string(),
    ext: z.string(),
  }),
  observations: z.array(observationLineSchema),
  eicr: z.enum(["Yes", "No", "N/A", ""]),
  handoverChecks: z.record(z.string(), z.union([z.boolean(), z.literal("N/A")])),
  testReadings: z.object({
    bat: z.string(),
    rcd1: z.string(),
    rcd5: z.string(),
    earth: z.string(),
    cont: z.string(),
    chg: z.string(),
    hose: z.string(),
    reg: z.string(),
  }),
  torque: caravanTorqueSchema,
  tyres: z.record(z.string(), z.string()),
  tyreNotFitted: z.record(z.coerce.number(), z.boolean()),
  dampComments: z.string(),
  dampData: z.record(
    z.enum(["front", "rear", "nearside", "offside", "ceiling", "floor"]),
    dampViewDataSchema
  ) as z.ZodType<Record<DampViewKey, z.infer<typeof dampViewDataSchema>>>,
  meterConditions: z.object({
    calibration: z.string(),
    weather: z.string(),
    temperature: z.string(),
    meterModel: z.string(),
  }),
  videoProof: inspectionMediaItemSchema.nullable().optional(),
  photoProof: z.array(inspectionMediaItemSchema),
  signatures: z.object({
    engineerSignature: z.string().optional(),
    engineerSignedAt: z.string().optional(),
    customerSignature: z.string().optional(),
    customerSignedAt: z.string().optional(),
    mcsSignature: z.string().optional(),
  }),
});

export type InspectionFormSchemaType = z.infer<typeof inspectionFormSchema>;

export interface RawProblemItem {
  title: string;
  step: InspectionWizardStep;
  sectionKey?: string;
  targetField?: string;
}

/**
 * Evaluates the inspection form against the 10 submit gate rules
 * and returns raw problem items.
 */
export function evaluateProblems(
  data: InspectionFormData,
  customSections?: readonly InspectionSectionDef[],
): RawProblemItem[] {
  const problems: RawProblemItem[] = [];
  const isCaravan = data.vehicleType === "caravan";
  const defaultSections = isCaravan ? CARAVAN_SECTIONS : MOTORHOME_SECTIONS;
  const sections = customSections && customSections.length > 0 ? customSections : defaultSections;

  // Rule 1 & 2: All checklist lines must be answered (43 for motorhome, 57 for caravan)
  sections.forEach((section) => {
    section.items.forEach((item) => {
      const resp = data.checklistResponses[item.id];
      if (item.responseType === "yes_no") {
        if (resp !== "yes" && resp !== "no") {
          problems.push({
            title: `${section.name}: ${item.label}`,
            step: "check",
            sectionKey: section.key,
            targetField: item.id,
          });
        }
      } else {
        if (!resp || (resp !== "pass" && resp !== "fail" && resp !== "na" && resp !== "rectified")) {
          problems.push({
            title: `${section.name}: ${item.label}`,
            step: "check",
            sectionKey: section.key,
            targetField: item.id,
          });
        }
      }
    });
  });

  // Rule 3: Fire safety dates (smoke, co, ext)
  FIRE_SAFETY_DATES.forEach(({ key, label }) => {
    const val = data.safetyDates[key];
    if (!val || !val.trim()) {
      problems.push({
        title: `Fire safety: ${label}`,
        step: "check",
        sectionKey: "fire",
        targetField: `safetyDates.${key}`,
      });
    }
  });

  // Rule 4: Test readings (8 items)
  TEST_READINGS.forEach(({ key, label }) => {
    const val = data.testReadings[key];
    if (!val || !val.trim()) {
      problems.push({
        title: `Test reading: ${label}`,
        step: "final",
        targetField: `testReadings.${key}`,
      });
    }
  });

  // Rule 5: EICR offered
  if (!data.eicr || (data.eicr !== "Yes" && data.eicr !== "No" && data.eicr !== "N/A")) {
    problems.push({
      title: "EICR offered: choose Yes, No or N/A",
      step: "final",
      targetField: "eicr",
    });
  }

  // Caravan specific rules (Rule 7 & 8)
  if (isCaravan) {
    // Rule 7: Wheel bolt torque
    CARAVAN_TORQUE_FIELDS.forEach(({ key, label }) => {
      const val = ((data.torque || {}) as unknown as Record<string, string>)[key];
      const trimmed = val ? val.trim() : "";
      const isNA = trimmed.toUpperCase() === "N/A" || trimmed.toUpperCase() === "NA";
      let isSatisfied = false;
      if (key === "tsig2" || key === "tname2") {
        isSatisfied = Boolean(trimmed);
      } else {
        isSatisfied = Boolean(trimmed && !isNA);
      }
      if (!isSatisfied) {
        problems.push({
          title: `Wheel bolt torque: ${label}`,
          step: "final",
          targetField: `torque.${key}`,
        });
      }
    });

    // Rule 8: Caravan tyres (5 columns)
    CARAVAN_TYRE_COLUMNS.forEach((colName, colIdx) => {
      const isNotFitted = Boolean(data.tyreNotFitted[colIdx]);
      if (!isNotFitted) {
        CARAVAN_TYRE_ROWS.forEach((row) => {
          const key = `${row.key}_${colIdx}`;
          const val = data.tyres[key];
          if (!val || !val.trim()) {
            problems.push({
              title: `Tyres: ${colName} ${row.label}`,
              step: "final",
              targetField: `tyres.${key}`,
            });
          }
        });
      }
    });
  }

  // Rule 6: Hand-over checks (all 12 ticked, Old parts can be N/A)
  HANDOVER_CHECKS.forEach((checkText) => {
    const key = `h:${checkText}`;
    const val = data.handoverChecks[key];
    const isOldParts = checkText === OLDPARTS_CHECK;
    const isSatisfied = val === true || (isOldParts && val === "N/A");
    if (!isSatisfied) {
      problems.push({
        title: `Hand-over: ${checkText}`,
        step: "final",
        targetField: key,
      });
    }
  });

  // Rule 9: Job proof (video or at least one photo)
  const hasProof = Boolean(data.videoProof) || (Array.isArray(data.photoProof) && data.photoProof.length > 0);
  if (!hasProof) {
    problems.push({
      title: "Job proof: add a video or photos",
      step: "proof",
      targetField: "videoProof",
    });
  }

  // Rule 10: Engineer and customer signatures
  if (!data.signatures.engineerSignature || !data.signatures.customerSignature) {
    problems.push({
      title: "Engineer and customer signatures",
      step: "sign",
      targetField: "signatures",
    });
  }

  return problems;
}

/**
 * Groups raw problems according to INSPECTION_BUILD_SPEC.md §9:
 * "Checklist, Electrical system: 3 not done", "Test readings: 2 not done", "Wheel bolt torque: 2 not done", etc.
 */
export function groupProblems(rawProblems: RawProblemItem[]): GroupedProblem[] {
  const map: Record<string, GroupedProblem> = {};
  const order: string[] = [];

  rawProblems.forEach((p) => {
    let groupKey: string;
    let label: string;

    if (p.step === "check" && p.sectionKey && p.sectionKey !== "fire_dates") {
      const allSecs = [...MOTORHOME_SECTIONS, ...CARAVAN_SECTIONS];
      const secDef = allSecs.find((s) => s.key === p.sectionKey);
      const secName = secDef ? secDef.name : p.sectionKey;
      groupKey = `check_${p.sectionKey}`;
      label = `Checklist, ${secName}`;
    } else if (p.title.startsWith("Fire safety: ")) {
      groupKey = "safety_dates";
      label = "Alarm and extinguisher dates";
    } else if (p.title.startsWith("Test reading: ")) {
      groupKey = "test_readings";
      label = "Test readings";
    } else if (p.title.startsWith("Wheel bolt torque: ")) {
      groupKey = "wheel_torque";
      label = "Wheel bolt torque";
    } else if (p.title.startsWith("Tyres: ")) {
      groupKey = "tyres";
      label = "Tyres";
    } else if (p.title.startsWith("Hand-over: ")) {
      groupKey = "handover_checks";
      label = "Hand-over checks";
    } else if (p.title.startsWith("EICR offered")) {
      groupKey = "eicr";
      label = "EICR offered: choose Yes, No or N/A";
    } else if (p.title.startsWith("Job proof")) {
      groupKey = "proof";
      label = "Job proof: add a video or photos";
    } else if (p.title.startsWith("Engineer and customer signatures")) {
      groupKey = "signatures";
      label = "Engineer and customer signatures";
    } else {
      groupKey = `other_${p.title}`;
      label = p.title;
    }

    if (!map[groupKey]) {
      map[groupKey] = {
        groupKey,
        label,
        count: 0,
        step: p.step,
        sectionKey: p.sectionKey,
        targetField: p.targetField,
      };
      order.push(groupKey);
    }

    map[groupKey].count += 1;
  });

  return order.map((key) => {
    const item = map[key];
    if (
      item.groupKey.startsWith("check_") ||
      item.groupKey === "safety_dates" ||
      item.groupKey === "test_readings" ||
      item.groupKey === "wheel_torque" ||
      item.groupKey === "tyres" ||
      item.groupKey === "handover_checks"
    ) {
      return {
        ...item,
        label: `${item.label}: ${item.count} not done`,
      };
    }
    return item;
  });
}
