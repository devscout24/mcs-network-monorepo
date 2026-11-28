/**
 * @file src/components/dashboard/inspection/steps/finalisation-step.tsx
 * @description Screen 10: Finalisation (Sheet 2 of 4) matching Figma node 1366-137 (Motorhome) and 1366-180 (Caravan).
 * Includes observations (up to 10 lines with Repaired ticks), EICR offered selector,
 * 12 handover checks (two columns, Old parts N/A allowed), 8 test readings (with IΔn glyphs),
 * and Caravan-specific red banner, torque settings, and 5-column tyre table.
 * Implements INSPECTION_BUILD_SPEC.md Phase 4.
 */

import React from "react";
import { useFormContext } from "react-hook-form";
import { Info, Check } from "lucide-react";
import { ObservationRows } from "../observation-rows";
import { TyreTorquePanel } from "../tyre-torque-panel";
import { useAutosave } from "../autosave-provider";
import {
  HANDOVER_CHECKS,
  OLDPARTS_CHECK,
  TEST_READINGS,
  DISCLAIMER_MOTORHOME_FINAL,
  DISCLAIMER_CARAVAN_FINAL,
  CARAVAN_FOOTER,
  MOTORHOME_FOOTER,
  CARAVAN_TYRE_ROWS,
} from "@/constants/inspection";
import type {
  InspectionFormData,
  ObservationLine,
  CaravanTorqueData,
} from "@/interface/inspection";
import { cn } from "@/lib/utils";

export function FinalisationStep() {
  const { watch, setValue } = useFormContext<InspectionFormData>();
  const autosave = useAutosave();

  const vehicleType = watch("vehicleType") || "motorhome";
  const isCaravan = vehicleType === "caravan";

  const observations = watch("observations") || [{ text: "", repaired: false }];
  const eicr = watch("eicr") || "";
  const handoverChecks = watch("handoverChecks") || {};
  const testReadings = watch("testReadings") || {
    bat: "",
    rcd1: "",
    rcd5: "",
    earth: "",
    cont: "",
    chg: "",
    hose: "",
    reg: "",
  };
  const torque = watch("torque") || { torque: "", tsig: "", tname: "", tsig2: "", tname2: "" };
  const tyres = watch("tyres") || {};
  const tyreNotFitted = watch("tyreNotFitted") || {};

  // 1. Observations handlers
  const handleObservationsChange = (updated: ObservationLine[]) => {
    setValue("observations", updated, { shouldDirty: true });
    autosave.saveNow({ observations: updated });
  };

  // 2. EICR handler
  const handleSetEICR = (option: "Yes" | "No" | "N/A") => {
    setValue("eicr", option, { shouldValidate: true, shouldDirty: true });
    autosave.saveNow({ eicr: option.toLowerCase() });
  };

  // 3. Handover checks handlers
  const handleToggleHandoverCheck = (checkText: string) => {
    const key = `h:${checkText}`;
    const current = handoverChecks[key];
    const newVal = !current;
    setValue(`handoverChecks.${key}`, newVal, { shouldValidate: true, shouldDirty: true });

    const updatedMap = { ...handoverChecks, [key]: newVal };
    autosave.saveNow({ handover_checks: updatedMap });
  };

  const handleToggleHandoverNA = (checkText: string) => {
    const key = `h:${checkText}`;
    const current = handoverChecks[key];
    const newVal = current === "N/A" ? false : "N/A";
    setValue(`handoverChecks.${key}`, newVal, { shouldValidate: true, shouldDirty: true });

    const updatedMap = { ...handoverChecks, [key]: newVal };
    autosave.saveNow({ handover_checks: updatedMap });
  };

  // 4. Test readings handlers
  const handleChangeTestReading = (key: string, val: string) => {
    setValue(`testReadings.${key as keyof InspectionFormData["testReadings"]}`, val, {
      shouldValidate: true,
      shouldDirty: true,
    });
    const updated = { ...testReadings, [key]: val };
    autosave.saveNow({ test_readings: updated });
  };

  const handleToggleReadingNA = (readingKey: string) => {
    const current = (testReadings as Record<string, string>)[readingKey];
    const newVal = current === "N/A" ? "" : "N/A";
    handleChangeTestReading(readingKey, newVal);
  };

  // 5. Caravan Torque & Tyres handlers
  const handleChangeTorque = (field: keyof CaravanTorqueData, val: string) => {
    setValue(`torque.${field}`, val, { shouldValidate: true, shouldDirty: true });
    const updated = { ...torque, [field]: val };
    autosave.saveNow({ torque: updated });
  };

  const handleToggleTorqueNA = (field: keyof CaravanTorqueData) => {
    const current = torque[field];
    const newVal = current === "N/A" ? "" : "N/A";
    handleChangeTorque(field, newVal);
  };

  const handleChangeTyreCell = (colIdx: number, rowKey: string, val: string) => {
    const key = `${rowKey}_${colIdx}`;
    setValue(`tyres.${key}`, val, { shouldValidate: true, shouldDirty: true });
    const updated = { ...tyres, [key]: val };
    autosave.saveNow({ tyres: updated });
  };

  const handleToggleColumnNotFitted = (colIdx: number) => {
    const current = Boolean(tyreNotFitted[colIdx]);
    const newVal = !current;
    setValue("tyreNotFitted", { ...tyreNotFitted, [colIdx]: newVal }, { shouldValidate: true, shouldDirty: true });

    const updatedTyres = { ...tyres, [`not_fitted_${colIdx}`]: newVal ? "1" : "" };
    CARAVAN_TYRE_ROWS.forEach((row) => {
      const key = `${row.key}_${colIdx}`;
      const cellVal = newVal ? "N/A" : "";
      setValue(`tyres.${key}`, cellVal, { shouldValidate: true, shouldDirty: true });
      updatedTyres[key] = cellVal;
    });

    autosave.saveNow({ tyres: updatedTyres });
  };

  return (
    <div className="space-y-6 animate-in fade-in duration-200">
      <div>
        <h2 className="text-xl sm:text-2xl font-extrabold text-[#0F172A]">
          Finalisation
        </h2>
        <p className="text-xs sm:text-sm text-[#64748B] mt-1">
          Sheet 2 of 4: service information, observations, hand-over checks, and test readings.
        </p>
      </div>

      {/* 1. Observations Block (Max 10 rows with counter and Repaired ticks) */}
      <ObservationRows
        observations={observations}
        onChange={handleObservationsChange}
      />

      {/* 2. EICR Offered Block (Mandatory) */}
      <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs">
        <h3 className="text-base font-extrabold text-[#0F172A] mb-1">
          EICR offered <span className="text-red-500">*</span>
        </h3>
        <p className="text-xs text-[#64748B] mb-3">
          Has an Electrical Installation Condition Report been offered to the customer?
        </p>

        <div className="inline-flex rounded-xl p-1 bg-[#F1F5F9] border border-[#E2E8F0]">
          {(["Yes", "No", "N/A"] as const).map((option) => (
            <button
              key={option}
              type="button"
              onClick={() => handleSetEICR(option)}
              className={cn(
                "min-h-[40px] px-5 rounded-lg text-xs font-bold transition-all cursor-pointer",
                eicr === option
                  ? "bg-[#0F172A] text-white shadow-xs"
                  : "text-[#64748B] hover:text-[#0F172A]"
              )}
            >
              {option}
            </button>
          ))}
        </div>
      </div>

      {/* 3. Caravan Torque & Tyres Panel (Caravan Only) */}
      {isCaravan && (
        <TyreTorquePanel
          torque={torque}
          tyres={tyres}
          tyreNotFitted={tyreNotFitted}
          onChangeTorque={handleChangeTorque}
          onToggleTorqueNA={handleToggleTorqueNA}
          onChangeTyreCell={handleChangeTyreCell}
          onToggleColumnNotFitted={handleToggleColumnNotFitted}
        />
      )}

      {/* 4. Hand-over Checks (12 checks in alternating 2-column layout) */}
      <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
        <div>
          <h3 className="text-base font-extrabold text-[#0F172A]">
            Hand-over checks <span className="text-red-500">*</span>
          </h3>
          <p className="text-xs text-[#64748B] mt-0.5">
            Every checklist item must be verified before completing vehicle handover.
          </p>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
          {HANDOVER_CHECKS.map((checkText) => {
            const key = `h:${checkText}`;
            const val = handoverChecks[key];
            const isOldParts = checkText === OLDPARTS_CHECK;
            const isChecked = val === true;
            const isNA = val === "N/A";

            return (
              <div
                key={checkText}
                className={cn(
                  "flex items-center justify-between gap-3 p-3 rounded-xl border transition-colors select-none",
                  isChecked
                    ? "bg-[#DCFCE7] border-[#86EFAC]"
                    : isNA
                    ? "bg-[#F8FAFC] border-[#E2E8F0]"
                    : "bg-white border-[#E2E8F0]"
                )}
              >
                <label
                  onClick={() => handleToggleHandoverCheck(checkText)}
                  className="flex items-center gap-3 cursor-pointer flex-1"
                >
                  <div
                    className={cn(
                      "w-5 h-5 rounded-md border flex items-center justify-center transition-all shrink-0",
                      isChecked
                        ? "bg-[#15803D] border-[#15803D] text-white"
                        : "border-slate-300 bg-white"
                    )}
                  >
                    {isChecked && <Check className="w-3.5 h-3.5 stroke-[3]" />}
                  </div>
                  <span
                    className={cn(
                      "text-xs font-semibold leading-snug",
                      isChecked ? "text-[#0F172A] font-bold" : "text-[#0F172A]",
                      isNA && "text-slate-400 line-through"
                    )}
                  >
                    {checkText}
                  </span>
                </label>

                {isOldParts && (
                  <button
                    type="button"
                    onClick={() => handleToggleHandoverNA(checkText)}
                    aria-pressed={isNA}
                    className={cn(
                      "px-2.5 py-1 rounded-md text-[11px] font-bold border transition-colors shrink-0 cursor-pointer",
                      isNA
                        ? "bg-[#0F172A] border-[#0F172A] text-white"
                        : "bg-white border-[#CBD5E1] text-[#64748B] hover:bg-slate-50"
                    )}
                  >
                    N/A
                  </button>
                )}
              </div>
            );
          })}
        </div>
      </div>

      {/* 5. Verbatim Disclaimer Box */}
      <div className="p-4 sm:p-5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-start gap-3">
        <Info className="w-5 h-5 text-[#15803D] shrink-0 mt-0.5" />
        <p className="text-xs text-[#64748B] leading-relaxed">
          <strong className="text-[#0F172A] block mb-0.5">Disclaimer Notice</strong>
          {isCaravan ? DISCLAIMER_CARAVAN_FINAL : DISCLAIMER_MOTORHOME_FINAL}
        </p>
      </div>

      {/* 6. Test Readings (8 items with IΔn glyphs & N/A buttons) */}
      <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
        <div>
          <h3 className="text-base font-extrabold text-[#0F172A]">
            Test readings <span className="text-red-500">*</span>
          </h3>
          <p className="text-xs text-[#64748B] mt-0.5">
            Every test reading box requires a measured value or toggle N/A if not fitted.
          </p>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          {TEST_READINGS.map(({ key, label }) => {
            const rawVal = testReadings ? (testReadings as Record<string, string>)[key] : "";
            const val = rawVal != null ? String(rawVal) : "";
            const isNA = val.toUpperCase() === "N/A";

            return (
              <div key={key} className="space-y-1.5">
                <label
                  htmlFor={`reading-${key}`}
                  className="block text-xs font-bold text-[#0F172A] leading-snug"
                >
                  {label}
                </label>
                <div className="flex gap-2">
                  <input
                    id={`reading-${key}`}
                    type="text"
                    value={isNA ? "N/A" : val}
                    disabled={isNA}
                    onChange={(e) => handleChangeTestReading(key, e.target.value)}
                    placeholder="Enter reading..."
                    className={cn(
                      "flex-1 h-11 px-3 rounded-xl border text-xs font-medium text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]",
                      isNA
                        ? "bg-[#F8FAFC] border-[#E2E8F0] text-slate-400 cursor-not-allowed italic"
                        : "bg-white border-[#CBD5E1]"
                    )}
                  />
                  <button
                    type="button"
                    onClick={() => handleToggleReadingNA(key)}
                    aria-pressed={isNA}
                    className={cn(
                      "px-3 h-11 rounded-xl text-xs font-bold border transition-colors shrink-0 cursor-pointer",
                      isNA
                        ? "bg-[#0F172A] border-[#0F172A] text-white"
                        : "bg-white border-[#CBD5E1] text-[#64748B] hover:bg-slate-50"
                    )}
                  >
                    N/A
                  </button>
                </div>
              </div>
            );
          })}
        </div>

        {/* Verbatim Form Footer Note */}
        <div className="pt-3 border-t border-[#E2E8F0]">
          <p className="text-xs text-[#64748B]">
            Service technician standard: <strong className="text-[#0F172A]">{isCaravan ? CARAVAN_FOOTER : MOTORHOME_FOOTER}</strong>
          </p>
        </div>
      </div>
    </div>
  );
}
