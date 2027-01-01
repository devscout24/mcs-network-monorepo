/**
 * @file src/components/booking/step-schedule.tsx
 * @description Step 3 of Booking Wizard matching Figma node-id=177-227 (Date & Time).
 */

"use client";

import type {
  BookingDateOption,
  BookingTimeSlotOption,
  BookingLocation,
  BookingServiceOption,
} from "@/interface/booking";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";

export interface StepScheduleProps {
  dates: readonly BookingDateOption[];
  /** Days the chosen engineer is off or fully booked; shown greyed out. */
  unavailableDates?: readonly BookingDateOption[];
  timeSlots: readonly BookingTimeSlotOption[];
  selectedDateId: string;
  selectedTimeSlotId: string;
  location: BookingLocation;
  selectedServices: readonly BookingServiceOption[];
  assignedEngineerName?: string;
  /** Explains that dates belong to a nearby engineer because the requested one is unavailable. */
  nearbyFallbackMessage?: string | null;
  onSelectDate: (dateId: string) => void;
  onSelectTimeSlot: (slotId: string) => void;
  onContinue: () => void;
  onBack: () => void;
  onChangePrevious: () => void;
  className?: string;
}

function extractMonth(d: BookingDateOption): string {
  if (d.id && /^\d{4}-\d{2}-\d{2}$/.test(d.id)) {
    const parts = d.id.split("-");
    const dateObj = new Date(
      parseInt(parts[0], 10),
      parseInt(parts[1], 10) - 1,
      parseInt(parts[2], 10)
    );
    return dateObj.toLocaleDateString("en-GB", { month: "short" });
  }
  if (d.fullDateString) {
    const tokens = d.fullDateString.trim().split(/\s+/);
    if (tokens.length >= 3) {
      return tokens[2]; // e.g. "Oct" from "Fri 30 Oct"
    }
  }
  return "";
}

/**
 * Step 3 component: Allows customer to pick an available date and time window
 * for their engineer appointment.
 */
export function StepSchedule({
  dates,
  unavailableDates = [],
  timeSlots,
  selectedDateId,
  selectedTimeSlotId,
  location,
  selectedServices,
  assignedEngineerName,
  nearbyFallbackMessage,
  onSelectDate,
  onSelectTimeSlot,
  onContinue,
  onBack,
  onChangePrevious,
  className,
}: StepScheduleProps) {
  const isFormValid = Boolean(
    selectedDateId &&
    selectedTimeSlotId &&
    dates.length > 0 &&
    timeSlots.length > 0
  );
  const selectedDateOption = dates.find((d) => d.id === selectedDateId);

  const unavailableIds = new Set(unavailableDates.map((d) => d.id));
  const calendarDates = [...dates, ...unavailableDates].sort((a, b) => a.id.localeCompare(b.id));

  const primaryService = selectedServices[0];
  const serviceSummary =
    selectedServices.length > 1
      ? `${primaryService?.title || "Service"} + ${selectedServices.length - 1} more`
      : `${primaryService?.title || "Service"} — ${primaryService?.priceLabel || "From £TBC"}`;

  const addressSummary = `${location.addressLine1}, ${location.townCity}, ${location.postcode}`;

  return (
    <div className={cn("max-w-2xl mx-auto w-full px-4 sm:px-6 pb-16", className)}>
      <div className="bg-card border border-border rounded-2xl p-6 sm:p-8 shadow-sm">
        {/* Top Summary Card */}
        <div className="bg-slate-50 dark:bg-slate-900/50 border border-border rounded-xl p-4 flex items-start justify-between gap-4">
          <div className="space-y-2 text-left min-w-0">
            <div>
              <p className="text-[10px] font-bold tracking-wider text-muted-foreground uppercase">
                SERVICE
              </p>
              <p className="text-sm font-bold text-foreground truncate">
                {serviceSummary}
              </p>
            </div>
            <div>
              <p className="text-[10px] font-bold tracking-wider text-muted-foreground uppercase">
                ADDRESS
              </p>
              <p className="text-sm font-medium text-foreground truncate">
                {addressSummary}
              </p>
            </div>
          </div>
          <button
            type="button"
            onClick={onChangePrevious}
            className="text-primary hover:text-primary/80 text-sm font-semibold hover:underline shrink-0"
          >
            Change
          </button>
        </div>

        {nearbyFallbackMessage && (
          <p
            role="status"
            className="mt-6 text-xs text-amber-800 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 p-3 rounded-lg border border-amber-200 dark:border-amber-900"
          >
            {nearbyFallbackMessage}
          </p>
        )}

        {/* Date Selection */}
        <div className="mt-8">
          <div className="flex items-center justify-between mb-3">
            <h2 className="text-sm font-bold text-foreground tracking-tight">
              Choose a date
            </h2>
            {selectedDateOption && (
              <span className="text-xs font-semibold text-primary">
                {selectedDateOption.fullDateString}
              </span>
            )}
          </div>

          {dates.length === 0 ? (
            <div className="p-6 text-center border border-dashed rounded-xl border-border bg-slate-50/50 dark:bg-slate-900/30">
              <p className="text-sm font-medium text-foreground">
                {assignedEngineerName
                  ? `No available diary slots for ${assignedEngineerName} in the upcoming booking window.`
                  : "No available diary slots returned for this area."}
              </p>
              <p className="text-xs text-muted-foreground mt-1">
                {assignedEngineerName
                  ? "This engineer's diary is currently full or unavailable. Please try again later or contact our support team."
                  : "Please verify your postcode or choose a different location."}
              </p>
            </div>
          ) : (
            <div className="grid grid-cols-4 sm:grid-cols-7 gap-2">
              {calendarDates.map((d) => {
                const isSelected = d.id === selectedDateId;
                const monthLabel = extractMonth(d);

                if (unavailableIds.has(d.id)) {
                  return (
                    <button
                      key={d.id}
                      type="button"
                      disabled
                      aria-label={`${d.dayOfWeek} ${d.dayNumber} ${monthLabel} unavailable`}
                      className="flex flex-col items-center justify-center p-2.5 sm:p-3 rounded-xl border border-dashed border-border bg-slate-100 dark:bg-slate-900/40 text-slate-500 dark:text-slate-400 cursor-not-allowed"
                    >
                      <span className="text-[10px] font-semibold uppercase tracking-wider">{d.dayOfWeek}</span>
                      <span className="text-lg sm:text-xl font-bold mt-0.5 leading-tight line-through">{d.dayNumber}</span>
                      <span className="text-[10px] font-medium tracking-tight mt-0.5">{monthLabel}</span>
                      <span className="text-[9px] font-semibold tracking-tight mt-0.5">Unavailable</span>
                    </button>
                  );
                }

                return (
                  <button
                    key={d.id}
                    type="button"
                    onClick={() => onSelectDate(d.id)}
                    aria-label={`Select date ${d.dayOfWeek} ${d.dayNumber} ${monthLabel || ""}`}
                    aria-pressed={isSelected}
                    className={cn(
                      "flex flex-col items-center justify-center p-2.5 sm:p-3 rounded-xl border transition-all cursor-pointer",
                      isSelected
                        ? "bg-primary text-white border-primary shadow-sm"
                        : "bg-card border-border hover:border-slate-300 dark:hover:border-slate-700 text-foreground"
                    )}
                  >
                    <span
                      className={cn(
                        "text-[10px] font-semibold uppercase tracking-wider",
                        isSelected ? "text-white/90" : "text-muted-foreground"
                      )}
                    >
                      {d.dayOfWeek}
                    </span>
                    <span className="text-lg sm:text-xl font-bold mt-0.5 leading-tight">{d.dayNumber}</span>
                    {monthLabel && (
                      <span
                        className={cn(
                          "text-[10px] font-medium tracking-tight mt-0.5",
                          isSelected ? "text-white/80" : "text-muted-foreground/80"
                        )}
                      >
                        {monthLabel}
                      </span>
                    )}
                  </button>
                );
              })}
            </div>
          )}
        </div>

        {/* Time Selection */}
        <div className="mt-8">
          <h2 className="text-sm font-bold text-foreground tracking-tight mb-3">
            Choose a time
          </h2>
          {timeSlots.length === 0 ? (
            <div className="p-4 text-center border border-dashed rounded-xl border-border bg-slate-50/50 dark:bg-slate-900/30">
              <p className="text-xs text-muted-foreground">
                No arrival time slots available for this date.
              </p>
            </div>
          ) : (
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
              {timeSlots.map((slot) => {
                const isSelected = slot.id === selectedTimeSlotId;

                return (
                  <button
                    key={slot.id}
                    type="button"
                    onClick={() => onSelectTimeSlot(slot.id)}
                    aria-label={`Select ${slot.title} time slot: ${slot.timeRange}`}
                    aria-pressed={isSelected}
                    className={cn(
                      "p-4 rounded-xl border text-left transition-all cursor-pointer",
                      isSelected
                        ? "bg-primary/[0.05] border-2 border-primary ring-1 ring-primary/20"
                        : "bg-card border-border hover:border-slate-300 dark:hover:border-slate-700"
                    )}
                  >
                    <p className="text-sm font-bold text-foreground">{slot.title}</p>
                    <p className="text-xs text-muted-foreground mt-1">
                      {slot.timeRange}
                    </p>
                  </button>
                );
              })}
            </div>
          )}
        </div>

        {/* Submit & Navigation */}
        <div className="mt-8 pt-4">
          {!isFormValid && (
            <p className="text-xs text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 p-2.5 rounded-lg border border-amber-200 dark:border-amber-900 text-center mb-3">
              {!selectedDateId
                ? "Please select a preferred appointment date."
                : !selectedTimeSlotId
                ? "Please select a preferred arrival time slot."
                : ""}
            </p>
          )}

          <Button
            type="button"
            disabled={!isFormValid}
            onClick={onContinue}
            className="w-full h-12 rounded-full bg-primary hover:bg-primary/90 text-white font-semibold text-base shadow-sm"
          >
            Continue
          </Button>

          <div className="text-center pt-3">
            <button
              type="button"
              onClick={onBack}
              className="text-sm font-medium text-muted-foreground hover:text-foreground transition-colors"
            >
              Back to address
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
