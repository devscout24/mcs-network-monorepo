/**
 * @file src/components/dashboard/inspection/steps/damp-survey-step.tsx
 * @description Screen 12–17: Interactive Damp Survey (Sheet 4 of 4) matching Figma node 1366-137.
 * Implements 6 vehicle views, tap-to-place readings with keypad loop, icon toolbox,
 * wholesale damp view synchronization via inspectionService, and damp meter conditions.
 * Implements INSPECTION_BUILD_SPEC.md §5.7, §5.8 and Phase 5.
 */

"use client";

import React, { useState, useRef, useCallback } from "react";
import { useFormContext } from "react-hook-form";
import {
  DAMP_VIEWS,
  DAMP_BANDS,
  calculateDampBand,
} from "@/constants/inspection";
import { DampCanvas } from "../damp-canvas";
import { DampKeypad } from "../damp-keypad";
import { DampIconPalette, SelectedIconToolbar } from "../damp-icon-palette";
import { DampViewTabs } from "../damp-view-tabs";
import { DampMeterConditionsCard } from "../damp-meter-conditions-card";
import { useAutosave } from "../autosave-provider";
import { inspectionService } from "@/lib/api/services/inspection.service";
import { logger } from "@/lib/logger";
import type {
  InspectionFormData,
  DampViewKey,
  DampIconType,
  DampReadingPin,
  DampPlacedIcon,
  DampBandKey,
  VehicleInspectionType,
} from "@/interface/inspection";

interface PendingPoint {
  x: number; // 0..1 normalised
  y: number; // 0..1 normalised
  val: string;
  pinIndex: number | null; // null if new, number if editing
}

let pinCounter = 0;
function generatePinId(): string {
  pinCounter += 1;
  return `pin_${Date.now()}_${pinCounter}`;
}

export interface DampSurveyStepProps {
  jobId?: string | number;
  vehicleType?: VehicleInspectionType;
}

export function DampSurveyStep({ jobId, vehicleType: propVehicleType }: DampSurveyStepProps) {
  const { watch, setValue, register, getValues } = useFormContext<InspectionFormData>();
  const autosave = useAutosave();

  const formVehicleType = watch("vehicleType");
  const vehicleType = propVehicleType || formVehicleType || "motorhome";

  const [activeView, setActiveView] = useState<DampViewKey>("nearside");
  const [selectedTool, setSelectedTool] = useState<DampIconType | null>(null);
  const [selectedIconId, setSelectedIconId] = useState<number | null>(null);
  const [pendingPoint, setPendingPoint] = useState<PendingPoint | null>(null);
  const [statusMessage, setStatusMessage] = useState<string>(
    "Step 1: Tap the drawing where you took the reading. Step 2: Type the number on the keypad. Step 3: Press Next."
  );

  const dampData = watch("dampData") || {
    nearside: { pins: [], icons: [] },
    offside: { pins: [], icons: [] },
    front: { pins: [], icons: [] },
    rear: { pins: [], icons: [] },
    ceiling: { pins: [], icons: [] },
    floor: { pins: [], icons: [] },
  };

  const currentViewData = dampData[activeView] || { pins: [], icons: [] };
  const nextIconIdRef = useRef<number>(1);

  // Count pins across all views
  const allPins = DAMP_VIEWS.flatMap((v) => dampData[v]?.pins || []);
  const getBandCount = (band: DampBandKey) =>
    allPins.filter((p) => p.band === band).length;

  // Wholesale replacement sync to Laravel backend
  const syncViewData = useCallback(
    async (view: DampViewKey, pins: DampReadingPin[], icons: DampPlacedIcon[]) => {
      const isMock = !jobId || String(jobId).startsWith("job-") || String(jobId) === "demo";
      if (isMock) return;

      try {
        await inspectionService.saveDampView(jobId, view, {
          readings: pins.map((p) => ({
            x: p.x,
            y: p.y,
            value: p.value,
          })),
          icons: icons.map((ic) => ({
            type: ic.type,
            x: ic.x,
            y: ic.y,
            rotation: ic.rotation,
            scale: ic.scale,
          })),
        });
      } catch (err) {
        logger.warn(`Failed to sync damp view ${view}:`, err);
      }
    },
    [jobId]
  );

  // Handle clicking the SVG canvas
  const handleCanvasClick = (normX: number, normY: number) => {
    // If an icon tool is active, place the icon at this position
    if (selectedTool) {
      const newIcon: DampPlacedIcon = {
        id: nextIconIdRef.current++,
        type: selectedTool,
        x: normX,
        y: normY,
        rotation: 0,
        scale: 1.0,
      };

      const updatedIcons = [...currentViewData.icons, newIcon];
      const updated = {
        ...dampData,
        [activeView]: {
          ...currentViewData,
          icons: updatedIcons,
        },
      };

      setValue("dampData", updated, { shouldDirty: true });
      syncViewData(activeView, currentViewData.pins, updatedIcons);

      setSelectedIconId(newIcon.id);
      setSelectedTool(null);
      setStatusMessage("Icon placed. Use the control buttons below to rotate or scale.");
      return;
    }

    // Otherwise, start a new pending reading pin
    setSelectedIconId(null);
    setPendingPoint({
      x: normX,
      y: normY,
      val: "",
      pinIndex: null,
    });
    setStatusMessage("Tap the number on the keypad, then press Next.");
  };

  // Handle clicking an existing pin
  const handlePinClick = (idx: number) => {
    const pin = currentViewData.pins[idx];
    if (!pin) return;

    setSelectedIconId(null);
    setSelectedTool(null);
    setPendingPoint({
      x: pin.x,
      y: pin.y,
      val: String(pin.value),
      pinIndex: idx,
    });
    setStatusMessage("Editing reading. Change number and press Next, or remove it.");
  };

  // Handle clicking a placed icon
  const handleIconClick = (iconId: number) => {
    setSelectedIconId(iconId);
    setPendingPoint(null);
    setSelectedTool(null);
  };

  // Keypad actions
  const handleKeyPress = (num: string) => {
    if (!pendingPoint) return;
    if (pendingPoint.val.length < 2) {
      setPendingPoint({
        ...pendingPoint,
        val: pendingPoint.val + num,
      });
    }
  };

  const handleDeleteKey = () => {
    if (!pendingPoint) return;
    setPendingPoint({
      ...pendingPoint,
      val: pendingPoint.val.slice(0, -1),
    });
  };

  // Commit reading (Next)
  const handleNextCommit = () => {
    if (!pendingPoint || pendingPoint.val === "") return;
    const numVal = Math.min(99, Math.max(0, parseInt(pendingPoint.val, 10)));
    const band = calculateDampBand(numVal);

    const updatedPins = [...currentViewData.pins];

    if (pendingPoint.pinIndex !== null) {
      // Update existing
      updatedPins[pendingPoint.pinIndex] = {
        ...updatedPins[pendingPoint.pinIndex],
        value: numVal,
        band,
      };
    } else {
      // Add new pin
      updatedPins.push({
        id: generatePinId(),
        x: pendingPoint.x,
        y: pendingPoint.y,
        value: numVal,
        band,
      });
    }

    const updated = {
      ...dampData,
      [activeView]: {
        ...currentViewData,
        pins: updatedPins,
      },
    };

    setValue("dampData", updated, { shouldDirty: true });
    syncViewData(activeView, updatedPins, currentViewData.icons);

    setPendingPoint(null);
    setStatusMessage(`Saved ${numVal}% reading. Tap the next point on the vehicle.`);
  };

  const handleRemovePin = () => {
    if (!pendingPoint || pendingPoint.pinIndex === null) return;
    const updatedPins = currentViewData.pins.filter((_, i) => i !== pendingPoint.pinIndex);
    const updated = {
      ...dampData,
      [activeView]: {
        ...currentViewData,
        pins: updatedPins,
      },
    };

    setValue("dampData", updated, { shouldDirty: true });
    syncViewData(activeView, updatedPins, currentViewData.icons);

    setPendingPoint(null);
    setStatusMessage("Reading removed. Tap the drawing for the next point.");
  };

  // Icon manipulations
  const selectedIcon = currentViewData.icons.find((ic) => ic.id === selectedIconId) || null;

  const handleRotateIcon = (delta: number) => {
    if (!selectedIcon) return;
    const newRot = (selectedIcon.rotation + delta + 360) % 360;
    const updatedIcons = currentViewData.icons.map((ic) =>
      ic.id === selectedIconId ? { ...ic, rotation: newRot } : ic
    );
    setValue(`dampData.${activeView}.icons`, updatedIcons, { shouldDirty: true });
    syncViewData(activeView, currentViewData.pins, updatedIcons);
  };

  const handleScaleIcon = (delta: number) => {
    if (!selectedIcon) return;
    const newScale = Math.min(2.4, Math.max(0.6, +(selectedIcon.scale + delta).toFixed(1)));
    const updatedIcons = currentViewData.icons.map((ic) =>
      ic.id === selectedIconId ? { ...ic, scale: newScale } : ic
    );
    setValue(`dampData.${activeView}.icons`, updatedIcons, { shouldDirty: true });
    syncViewData(activeView, currentViewData.pins, updatedIcons);
  };

  const handleRemoveIcon = () => {
    if (!selectedIcon) return;
    const updatedIcons = currentViewData.icons.filter((ic) => ic.id !== selectedIconId);
    setValue(`dampData.${activeView}.icons`, updatedIcons, { shouldDirty: true });
    syncViewData(activeView, currentViewData.pins, updatedIcons);
    setSelectedIconId(null);
  };

  const handleSelectTool = (tool: DampIconType) => {
    const isSame = selectedTool === tool;
    setSelectedTool(isSame ? null : tool);
    setPendingPoint(null);
    setSelectedIconId(null);
    if (!isSame) {
      setStatusMessage(`Selected ${tool}. Tap the drawing where you want to place it.`);
    }
  };

  // Helper for meter conditions autosave
  const handleMeterConditionChange = (field: string, value: string) => {
    const current = getValues("meterConditions") || {};
    autosave.saveNow({
      meter_conditions: {
        ...current,
        [field]: value,
      },
    });
  };

  const handleSelectView = (view: DampViewKey) => {
    setActiveView(view);
    setPendingPoint(null);
    setSelectedIconId(null);
    setSelectedTool(null);
  };

  return (
    <div className="space-y-6 animate-in fade-in duration-200">
      <div>
        <h2 className="text-xl sm:text-2xl font-extrabold text-[#0F172A]">
          Damp survey
        </h2>
        <p className="text-xs sm:text-sm text-[#64748B] mt-1">
          Sheet 4 of 4: tap the drawing where you took the reading, type the number, press Next.
        </p>
      </div>

      {/* 6 View Tabs */}
      <DampViewTabs
        activeView={activeView}
        dampData={dampData}
        onSelectView={handleSelectView}
      />

      {/* Main Survey Workspace: Diagram on left, Toolbox & Keypad on right */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {/* Left Column: Interactive SVG Diagram + Legend + Selected Icon Toolbar */}
        <div className="lg:col-span-8 p-4 sm:p-5 rounded-2xl bg-white border border-[#E2E8F0] shadow-xs space-y-3.5">
          <DampCanvas
            view={activeView}
            vehicleType={vehicleType}
            pins={currentViewData.pins}
            icons={currentViewData.icons}
            selectedIconId={selectedIconId}
            pendingPoint={pendingPoint}
            onCanvasClick={handleCanvasClick}
            onPinClick={handlePinClick}
            onIconClick={handleIconClick}
          />

          {/* Color Band Legend matching Figma */}
          <div className="flex flex-wrap gap-3 sm:gap-5 pt-1 text-xs text-[#0F172A] items-center">
            {DAMP_BANDS.map((b) => (
              <span key={b.key} className="inline-flex items-center gap-1.5">
                <span
                  className="w-3 h-3 rounded-xs shrink-0"
                  style={{ backgroundColor: b.colorHex }}
                />
                <span className="font-medium text-[#0F172A]">
                  {b.range} ({getBandCount(b.key)})
                </span>
              </span>
            ))}
          </div>

          {/* Selected Icon Toolbar (in Left Column matching Figma) */}
          <SelectedIconToolbar
            selectedIcon={selectedIcon}
            onRotateIcon={handleRotateIcon}
            onScaleIcon={handleScaleIcon}
            onRemoveIcon={handleRemoveIcon}
          />

          {/* Step 1-3 Instruction Text */}
          <p className="text-xs text-[#64748B] leading-relaxed select-none">
            {statusMessage}
          </p>
        </div>

        {/* Right Column: Icon Toolbox + Rapid Entry Keypad */}
        <div className="lg:col-span-4 space-y-4">
          <DampIconPalette
            selectedTool={selectedTool}
            onSelectTool={handleSelectTool}
          />

          <DampKeypad
            pendingPoint={pendingPoint}
            onKeyPress={handleKeyPress}
            onDeleteKey={handleDeleteKey}
            onNextCommit={handleNextCommit}
            onRemovePin={handleRemovePin}
          />
        </div>
      </div>

      {/* Damp Meter Conditions Panel */}
      <DampMeterConditionsCard
        register={register}
        onFieldChange={handleMeterConditionChange}
      />
    </div>
  );
}
