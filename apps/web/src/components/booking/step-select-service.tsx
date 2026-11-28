/**
 * @file src/components/booking/step-select-service.tsx
 * @description Step 1 of Booking Wizard matching Figma node-id=169-188 and node-id=284-437.
 * Supports both immediate single-service selection and multi-service selection with sticky summary bar.
 */

"use client";

import { useMemo } from "react";
import type { BookingServiceOption, BookingAssignedEngineer } from "@/interface/booking";
import { Button } from "@/components/ui/button";
import { ArrowRight } from "lucide-react";
import { BookingEngineerCard } from "./booking-engineer-card";
import { cn } from "@/lib/utils";

export interface StepSelectServiceProps {
  services: readonly BookingServiceOption[];
  selectedServiceIds: string[];
  assignedEngineer?: BookingAssignedEngineer | null;
  isQrBooking?: boolean;
  onToggleService: (serviceId: string) => void;
  onSelectSingleAndContinue: (serviceId: string) => void;
  onContinue: () => void;
  className?: string;
}

/**
 * Step 1 component: Displays available services with pricing, description,
 * optional QR-assigned engineer highlight, and allows customers to add single
 * or multiple services before continuing.
 */
export function StepSelectService({
  services,
  selectedServiceIds,
  assignedEngineer,
  onToggleService,
  onContinue,
  className,
}: StepSelectServiceProps) {
  // Calculate total estimated starting price
  const estimatedTotal = useMemo(() => {
    return selectedServiceIds.reduce((sum, id) => {
      const s = services.find((srv) => srv.id === id);
      return sum + (s?.priceValue || 0);
    }, 0);
  }, [selectedServiceIds, services]);

  const hasTbc = useMemo(() => {
    return selectedServiceIds.some((id) => {
      const s = services.find((srv) => srv.id === id);
      return s?.isTbc;
    });
  }, [selectedServiceIds, services]);

  return (
    <div className={cn("max-w-4xl mx-auto w-full px-4 sm:px-6 pb-36 sm:pb-32", className)}>
      {/* QR Code Assigned Engineer Card */}
      {assignedEngineer && (
        <BookingEngineerCard engineer={assignedEngineer} />
      )}

      <div className="space-y-4">
        {services.map((service) => {
          const isSelected = selectedServiceIds.includes(service.id);

          return (
            <div
              key={service.id}
              className={cn(
                "bg-card border rounded-2xl p-5 sm:p-6 transition-all duration-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-sm",
                isSelected
                  ? "border-[#1c7d2e] ring-1 ring-[#1c7d2e]/30 bg-primary/[0.015]"
                  : "border-border hover:border-slate-300 dark:hover:border-slate-600"
              )}
            >
              {/* Left description */}
              <div className="flex-1 pr-2">
                <h2 className="text-lg font-bold text-foreground">
                  {service.title}
                </h2>
                <p className="text-sm text-muted-foreground mt-1 leading-relaxed">
                  {service.description}
                </p>
              </div>

              {/* Right pricing and action */}
              <div className="flex items-center justify-between sm:justify-end gap-4 sm:gap-6 pt-3 sm:pt-0 border-t sm:border-t-0 border-border/50 shrink-0">
                <div className="text-left sm:text-right">
                  <p className="text-base font-bold text-foreground">
                    {service.priceLabel}
                  </p>
                  {service.clientDisclaimer && (
                    <p className="text-[11px] text-amber-600 dark:text-amber-400 font-medium">
                      {service.clientDisclaimer}
                    </p>
                  )}
                </div>

                <div className="flex items-center gap-2">
                  {/* Toggle button for multi-select */}
                  <Button
                    type="button"
                    onClick={() => onToggleService(service.id)}
                    className={cn(
                      "rounded-full px-6 py-2.5 h-10 font-semibold text-sm transition-all cursor-pointer shadow-xs",
                      isSelected
                        ? "bg-[#1c7d2e] text-white hover:bg-[#1c7d2e]/90"
                        : "bg-[#1c7d2e] text-white hover:bg-[#1c7d2e]/90"
                    )}
                  >
                    {isSelected ? "Added" : "+ Add"}
                  </Button>
                </div>
              </div>
            </div>
          );
        })}
      </div>

      {/* Sticky Bottom Floating Bar (shown when at least 1 service is selected) */}
      {selectedServiceIds.length > 0 && (
        <div className="fixed bottom-4 sm:bottom-6 inset-x-3 sm:inset-x-4 max-w-4xl mx-auto z-40 animate-in fade-in slide-in-from-bottom-4 duration-300 pb-[env(safe-area-inset-bottom,0px)]">
          <div className="bg-secondary text-white rounded-2xl p-3.5 sm:px-6 sm:py-4 shadow-2xl border border-white/10 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 sm:gap-4">
            <div className="text-xs sm:text-sm font-medium text-left">
              <span className="font-bold text-white text-sm sm:text-base">
                {selectedServiceIds.length}{" "}
                {selectedServiceIds.length === 1 ? "service" : "services"} selected
              </span>
              <span className="text-slate-300 block sm:inline sm:ml-2 text-xs">
                · Estimated total: £{estimatedTotal}
                {hasTbc ? "+" : ""}{" "}
                {hasTbc
                  ? "(final price after remaining service pricing confirmed)"
                  : "(final price confirmed on booking)"}
              </span>
            </div>

            <Button
              type="button"
              onClick={onContinue}
              className="bg-primary hover:bg-primary/90 text-white rounded-full px-7 py-2.5 h-11 font-semibold text-sm w-full sm:w-auto shadow-md shrink-0 flex items-center justify-center gap-2 cursor-pointer"
            >
              Continue
              <ArrowRight className="w-4 h-4" />
            </Button>
          </div>
        </div>
      )}
    </div>
  );
}
