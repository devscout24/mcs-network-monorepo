import { describe, it, expect } from "bun:test";
import { evaluateProblems } from "@/lib/validations/inspection.schema";
import {
  INITIAL_INSPECTION_VALUES,
  MOTORHOME_SECTIONS,
  calculateDampBand,
} from "@/constants/inspection";
import type { InspectionFormData, ChecklistResponseStatus } from "@/interface/inspection";

describe("calculateDampBand utility", () => {
  it("classifies readings 0..15% as green", () => {
    expect(calculateDampBand(0)).toBe("green");
    expect(calculateDampBand(15)).toBe("green");
  });

  it("classifies readings 16..20% as amber", () => {
    expect(calculateDampBand(16)).toBe("amber");
    expect(calculateDampBand(20)).toBe("amber");
  });

  it("classifies readings 21..29% as orange", () => {
    expect(calculateDampBand(21)).toBe("orange");
    expect(calculateDampBand(29)).toBe("orange");
  });

  it("classifies readings >=30% as red", () => {
    expect(calculateDampBand(30)).toBe("red");
    expect(calculateDampBand(99)).toBe("red");
  });
});

describe("evaluateProblems submit gate", () => {
  it("flags all unanswered checklist items when starting with fresh values", () => {
    const rawData: InspectionFormData = {
      ...INITIAL_INSPECTION_VALUES,
      vehicleType: "motorhome",
    };

    const problems = evaluateProblems(rawData);
    expect(problems.length).toBeGreaterThan(0);

    // Motorhome has 43 checklist items; verify checklist problems are flagged
    const checklistProblems = problems.filter((p) => p.step === "check");
    expect(checklistProblems.length).toBeGreaterThan(0);

    // Signatures missing should also be flagged
    const signProblems = problems.filter((p) => p.step === "sign");
    expect(signProblems.length).toBeGreaterThan(0);
  });

  it("passes checklist rule when all motorhome items and fire dates are provided", () => {
    const responses: Record<string, ChecklistResponseStatus> = {};
    MOTORHOME_SECTIONS.forEach((section) => {
      section.items.forEach((item) => {
        responses[item.id] = (item.responseType === "yes_no" ? "no" : "pass") as ChecklistResponseStatus;
      });
    });

    const populatedData: InspectionFormData = {
      ...INITIAL_INSPECTION_VALUES,
      vehicleType: "motorhome",
      checklistResponses: responses,
      safetyDates: {
        smoke: "01/26",
        co: "01/26",
        ext: "01/26",
      },
    };

    const problems = evaluateProblems(populatedData);
    const checklistProblems = problems.filter((p) => p.step === "check");

    // All items answered and fire dates filled -> 0 check step problems
    expect(checklistProblems.length).toBe(0);
  });

  it("requires torque and tyre checks when vehicleType is caravan", () => {
    const caravanData: InspectionFormData = {
      ...INITIAL_INSPECTION_VALUES,
      vehicleType: "caravan",
    };

    const problems = evaluateProblems(caravanData);
    const finalStepProblems = problems.filter((p) => p.step === "final");

    expect(finalStepProblems.some((p) => p.title.toLowerCase().includes("torque"))).toBe(true);
    expect(finalStepProblems.some((p) => p.title.toLowerCase().includes("tyre"))).toBe(true);
  });
});
