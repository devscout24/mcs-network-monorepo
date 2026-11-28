/**
 * @file src/components/dashboard/inspection/tyre-torque-panel.tsx
 * @description Dedicated Caravan road safety panel containing wheel bolt torque fields
 * and the 5-column tyre table with "Not fitted" toggles.
 * Implements INSPECTION_BUILD_SPEC.md §5.6 and Phase 4.
 */

"use client";

import React from "react";
import { AlertTriangle } from "lucide-react";
import {
  CARAVAN_RED_BANNER,
  CARAVAN_TORQUE_FIELDS,
  CARAVAN_TYRE_COLUMNS,
  CARAVAN_TYRE_ROWS,
  CARAVAN_TYRE_NOTE,
} from "@/constants/inspection";
import type { CaravanTorqueData } from "@/interface/inspection";
import { cn } from "@/lib/utils";

export interface TyreTorquePanelProps {
  torque: CaravanTorqueData;
  tyres: Record<string, string>;
  tyreNotFitted: Record<number, boolean>;
  onChangeTorque: (field: keyof CaravanTorqueData, value: string) => void;
  onToggleTorqueNA: (field: keyof CaravanTorqueData) => void;
  onChangeTyreCell: (columnIdx: number, rowKey: string, value: string) => void;
  onToggleColumnNotFitted: (columnIdx: number) => void;
}

export function TyreTorquePanel({
  torque,
  tyres,
  tyreNotFitted,
  onChangeTorque,
  onToggleTorqueNA,
  onChangeTyreCell,
  onToggleColumnNotFitted,
}: TyreTorquePanelProps) {
  return (
    <div className="space-y-6">
      {/* Caravan Red Warning Banner */}
      <div className="p-4 rounded-xl bg-[#dc2626] text-white font-extrabold text-xs sm:text-sm text-center shadow-xs flex items-center justify-center gap-2 tracking-wide uppercase">
        <AlertTriangle className="w-5 h-5 shrink-0" />
        <span>{CARAVAN_RED_BANNER}</span>
      </div>

      {/* 1. Wheel Bolt Torque Block */}
      <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
        <div>
          <h3 className="text-base font-extrabold text-[#0F172A]">
            Wheel bolt torque
          </h3>
          <p className="text-xs text-[#64748B] mt-0.5">
            Re-check after 30 miles and before every trip. Every box needs a value; the double check can be N/A.
          </p>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          {CARAVAN_TORQUE_FIELDS.map(({ key, label, na_allowed }) => {
            const rawVal = torque ? torque[key as keyof CaravanTorqueData] : "";
            const val = rawVal != null ? String(rawVal) : "";
            const isNA = val.toUpperCase() === "N/A";

            return (
              <div key={key} className="space-y-1.5">
                <label
                  htmlFor={`torque-${key}`}
                  className="block text-xs font-bold text-[#0F172A] leading-snug"
                >
                  {label}
                </label>
                <div className="flex gap-2">
                  <input
                    id={`torque-${key}`}
                    type="text"
                    value={isNA ? "N/A" : val}
                    disabled={isNA}
                    onChange={(e) => onChangeTorque(key as keyof CaravanTorqueData, e.target.value)}
                    placeholder="Enter value..."
                    className={cn(
                      "flex-1 h-11 px-3 rounded-xl border text-xs font-medium text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]",
                      isNA
                        ? "bg-[#F8FAFC] border-[#E2E8F0] text-slate-400 cursor-not-allowed italic"
                        : "bg-white border-[#CBD5E1]"
                    )}
                  />
                  {na_allowed && (
                    <button
                      type="button"
                      onClick={() => onToggleTorqueNA(key as keyof CaravanTorqueData)}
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
                  )}
                </div>
              </div>
            );
          })}
        </div>
      </div>

      {/* 2. Caravan Tyres 5-Column Table */}
      <div className="p-5 sm:p-6 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-4">
        <div>
          <h3 className="text-base font-extrabold text-[#0F172A]">
            Tyres specification
          </h3>
          <p className="text-xs text-[#64748B] mt-0.5">
            Every box needs a value. Use &quot;Not fitted&quot; for a rear wheel or spare the caravan does not have.
          </p>
        </div>

        <div className="overflow-x-auto pb-2">
          <div className="min-w-[620px] grid grid-cols-6 gap-2.5 items-center text-xs">
            <span className="font-bold text-[#64748B]" />
            {CARAVAN_TYRE_COLUMNS.map((col, cIdx) => {
              const isNotFitted = Boolean(tyreNotFitted[cIdx]);
              return (
                <div key={col} className="flex flex-col gap-1 items-start">
                  <span className="font-extrabold text-[#0F172A] text-xs">{col}</span>
                  <button
                    type="button"
                    onClick={() => onToggleColumnNotFitted(cIdx)}
                    aria-pressed={isNotFitted}
                    className={cn(
                      "px-2 py-1 rounded-md text-[10px] font-bold border transition-colors cursor-pointer",
                      isNotFitted
                        ? "bg-[#0F172A] text-white border-[#0F172A]"
                        : "bg-white border-[#CBD5E1] text-[#64748B] hover:bg-slate-50"
                    )}
                  >
                    Not fitted
                  </button>
                </div>
              );
            })}

            {CARAVAN_TYRE_ROWS.map((row) => (
              <React.Fragment key={row.key}>
                <span className="font-bold text-[#0F172A] py-2">{row.label}</span>
                {CARAVAN_TYRE_COLUMNS.map((col, cIdx) => {
                  const key = `${row.key}_${cIdx}`;
                  const isNotFitted = Boolean(tyreNotFitted[cIdx]);
                  const rawVal = tyres ? tyres[key] : "";
                  const val = isNotFitted ? "N/A" : (rawVal != null ? String(rawVal) : "");

                  return (
                    <input
                      key={key}
                      type="text"
                      value={val}
                      disabled={isNotFitted}
                      onChange={(e) => onChangeTyreCell(cIdx, row.key, e.target.value)}
                      placeholder={
                        row.key === "age"
                          ? "e.g. 2023"
                          : row.key === "psi"
                          ? "e.g. 42"
                          : "e.g. 6.5"
                      }
                      className={cn(
                        "h-10 px-2.5 rounded-lg border text-xs font-medium text-[#0F172A] focus:outline-none focus:ring-2 focus:ring-[#15803D]",
                        isNotFitted
                          ? "bg-[#F8FAFC] border-[#E2E8F0] text-slate-400 cursor-not-allowed italic"
                          : "bg-white border-[#CBD5E1]"
                      )}
                    />
                  );
                })}
              </React.Fragment>
            ))}
          </div>
        </div>

        <p className="text-xs text-[#64748B] pt-1 italic">
          {CARAVAN_TYRE_NOTE}
        </p>
      </div>
    </div>
  );
}
