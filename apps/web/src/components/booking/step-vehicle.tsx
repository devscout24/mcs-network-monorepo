/**
 * @file src/components/booking/step-vehicle.tsx
 * @description Step 4 of Booking Wizard matching Figma node-id=181-238 (Vehicle Details).
 * Enforces vehicle_type selection and compatibility checks with booked services (INSPECTION_BUILD_SPEC §10 Phase 1).
 */

"use client";

import { useEffect, useMemo } from "react";
import type {
  BookingVehicle,
  BookingLocation,
  BookingServiceOption,
  BookingDateOption,
  BookingTimeSlotOption,
} from "@/interface/booking";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { cn } from "@/lib/utils";

export interface StepVehicleProps {
  vehicle: BookingVehicle;
  location: BookingLocation;
  selectedServices: readonly BookingServiceOption[];
  selectedDate?: BookingDateOption;
  selectedTimeSlot?: BookingTimeSlotOption;
  onUpdateVehicle: (fields: Partial<BookingVehicle>) => void;
  onContinue: () => void;
  onBack: () => void;
  onEditBookingSoFar: () => void;
  className?: string;
}

/**
 * Step 4 component: Captures vehicle type (Motorhome, Caravan, Campervan),
 * make & model, registration, and optional engineer notes.
 * Strictly blocks incompatible pairings:
 * - Caravan Servicing on non-caravan vehicle
 * - Motorhome Habitation Check on caravan vehicle
 */
export function StepVehicle({
  vehicle,
  location,
  selectedServices,
  selectedDate,
  selectedTimeSlot,
  onUpdateVehicle,
  onContinue,
  onBack,
  onEditBookingSoFar,
  className,
}: StepVehicleProps) {
  // Compatibility validation (INSPECTION_BUILD_SPEC Phase 1 Task 8)
  const hasCaravanService = selectedServices.some(
    (s) =>
      s.id === "caravan-servicing" ||
      s.title?.toLowerCase().includes("caravan")
  );

  const hasMotorhomeHabitation = selectedServices.some(
    (s) =>
      s.id === "motorhome-habitation-check" ||
      s.title?.toLowerCase().includes("motorhome")
  );

  // Determine default vehicle type if not explicitly set
  const defaultVehicleType = useMemo(() => {
    return hasCaravanService ? "caravan" : "motorhome";
  }, [hasCaravanService]);

  const currentVehicleType = vehicle.vehicle_type || defaultVehicleType;

  // Auto-sync vehicle type when services mandate a specific type
  useEffect(() => {
    if (hasCaravanService && !hasMotorhomeHabitation && vehicle.vehicle_type !== "caravan") {
      onUpdateVehicle({ vehicle_type: "caravan" });
    } else if (hasMotorhomeHabitation && !hasCaravanService && vehicle.vehicle_type === "caravan") {
      onUpdateVehicle({ vehicle_type: "motorhome" });
    } else if (!vehicle.vehicle_type) {
      onUpdateVehicle({ vehicle_type: defaultVehicleType });
    }
  }, [hasCaravanService, hasMotorhomeHabitation, vehicle.vehicle_type, defaultVehicleType, onUpdateVehicle]);

  let compatibilityError: string | null = null;
  if (hasCaravanService && currentVehicleType !== "caravan") {
    compatibilityError =
      "Caravan Servicing can only be booked for caravans. Please select Caravan as your vehicle type, or change your service selection.";
  } else if (hasMotorhomeHabitation && currentVehicleType === "caravan") {
    compatibilityError =
      "Motorhome Habitation Check cannot be booked for a caravan. For a caravan, please select Caravan Servicing.";
  }

  const isRegistrationRequired = currentVehicleType !== "caravan";
  const isFormValid =
    !compatibilityError &&
    vehicle.makeModel.trim().length > 0 &&
    (!isRegistrationRequired || vehicle.registration.trim().length > 0);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (isFormValid) {
      onContinue();
    }
  };

  const primaryService = selectedServices[0];
  const serviceSummary =
    selectedServices.length > 1
      ? `${primaryService?.title || "Service"} + ${selectedServices.length - 1} more`
      : `${primaryService?.title || "Service"} — ${primaryService?.priceLabel || "From £TBC"}`;

  const addressSummary = `${location.addressLine1}, ${location.townCity}, ${location.postcode}`;

  const dateTimeSummary =
    selectedDate && selectedTimeSlot
      ? `${selectedDate.fullDateString}, ${selectedTimeSlot.title} (${selectedTimeSlot.timeRange})`
      : "Date & Time selected";

  return (
    <div className={cn("max-w-2xl mx-auto w-full px-4 sm:px-6 pb-16", className)}>
      <div className="bg-card border border-border rounded-2xl p-6 sm:p-8 shadow-sm">
        {/* Top Summary: YOUR BOOKING SO FAR */}
        <div className="bg-slate-50 dark:bg-slate-900/50 border border-border rounded-xl p-4">
          <div className="flex items-center justify-between">
            <p className="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
              YOUR BOOKING SO FAR
            </p>
            <button
              type="button"
              onClick={onEditBookingSoFar}
              className="text-primary hover:text-primary/80 text-sm font-semibold hover:underline cursor-pointer"
            >
              Edit
            </button>
          </div>

          <div className="mt-2 space-y-1 text-sm text-foreground">
            <p className="font-semibold">{serviceSummary}</p>
            <p className="text-muted-foreground">{addressSummary}</p>
            <p className="text-muted-foreground">{dateTimeSummary}</p>
          </div>
        </div>

        {/* Vehicle Form */}
        <form onSubmit={handleSubmit} className="mt-8 space-y-5">
          <div>
            <h2 className="text-lg font-bold text-foreground tracking-tight">
              Vehicle details
            </h2>
            <p className="text-xs text-muted-foreground mt-0.5">
              Select your vehicle category and tell us make, model, and registration.
            </p>
          </div>

          {/* Vehicle type is auto-determined from selected services */}

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div className="space-y-1.5">
              <Label htmlFor="makeModel" className="text-xs font-semibold text-foreground">
                Make & model *
              </Label>
              <Input
                id="makeModel"
                type="text"
                required
                placeholder="e.g. Swift Bolero 684"
                value={vehicle.makeModel}
                onChange={(e) => onUpdateVehicle({ makeModel: e.target.value })}
                className="h-11 rounded-lg border-border"
              />
            </div>

            <div className="space-y-1.5">
              <Label htmlFor="registration" className="text-xs font-semibold text-foreground">
                {isRegistrationRequired
                  ? "Registration / Plate *"
                  : "Tow Plate / CRiS No. (optional)"}
              </Label>
              <Input
                id="registration"
                type="text"
                required={isRegistrationRequired}
                placeholder={
                  isRegistrationRequired
                    ? "e.g. LS21 ABC"
                    : "e.g. CRiS or towing car reg"
                }
                value={vehicle.registration}
                onChange={(e) => onUpdateVehicle({ registration: e.target.value.toUpperCase() })}
                className="h-11 rounded-lg border-border uppercase"
              />
            </div>
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="notes" className="text-xs font-semibold text-muted-foreground">
              Anything else the engineer should know? (optional)
            </Label>
            <Input
              id="notes"
              type="text"
              placeholder="e.g. gate code, pitch number, parking instructions"
              value={vehicle.notes || ""}
              onChange={(e) => onUpdateVehicle({ notes: e.target.value })}
              className="h-11 rounded-lg border-border"
            />
          </div>

          <div className="pt-3">
            {!isFormValid && (
              <p className="text-xs text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 p-2.5 rounded-lg border border-amber-200 dark:border-amber-900 text-center mb-3">
                {compatibilityError
                  ? compatibilityError
                  : !vehicle.makeModel.trim()
                  ? "Please enter your vehicle make and model."
                  : isRegistrationRequired && !vehicle.registration.trim()
                  ? "Please enter your vehicle registration number."
                  : ""}
              </p>
            )}

            <Button
              type="submit"
              disabled={!isFormValid}
              className={cn(
                "w-full h-12 rounded-full font-semibold text-base shadow-sm transition-all",
                isFormValid
                  ? "bg-primary hover:bg-primary/90 text-white cursor-pointer"
                  : "bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 cursor-not-allowed opacity-90"
              )}
            >
              Continue to Your Details
            </Button>

            <div className="text-center pt-3">
              <button
                type="button"
                onClick={onBack}
                className="text-sm font-medium text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
              >
                Back to date & time
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  );
}
