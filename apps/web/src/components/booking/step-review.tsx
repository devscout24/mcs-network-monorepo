/**
 * @file src/components/booking/step-review.tsx
 * @description Final Step of Booking Wizard (Step 6) displaying full overview before confirmation.
 */

"use client";

import type {
  BookingLocation,
  BookingVehicle,
  BookingCustomer,
  BookingServiceOption,
  BookingDateOption,
  BookingTimeSlotOption,
  BookingAssignedEngineer,
} from "@/interface/booking";
import { Button } from "@/components/ui/button";
import { Separator } from "@/components/ui/separator";
import { Plus, Loader2, ShieldCheck, Lock, ExternalLink, CreditCard } from "lucide-react";
import { cn } from "@/lib/utils";

export interface StepReviewProps {
  selectedServices: readonly BookingServiceOption[];
  location: BookingLocation;
  selectedDate?: BookingDateOption;
  selectedTimeSlot?: BookingTimeSlotOption;
  vehicle: BookingVehicle;
  customer: BookingCustomer;
  isLoggedIn?: boolean;
  assignedEngineer?: BookingAssignedEngineer | null;
  nearbyFallbackMessage?: string | null;
  onUpdateCustomer?: (fields: Partial<BookingCustomer>) => void;
  onConfirmBooking: () => void;
  onJumpToStep: (stepNumber: number) => void;
  onBack: () => void;
  isSubmitting?: boolean;
  className?: string;
}

/**
 * Step 6 component: Complete review summary of services, location, schedule,
 * vehicle, customer contact details, and Stripe pre-authorization confirmation.
 */
export function StepReview({
  selectedServices,
  location,
  selectedDate,
  selectedTimeSlot,
  vehicle,
  customer,
  isLoggedIn: _isLoggedIn = true,
  assignedEngineer,
  nearbyFallbackMessage,
  onConfirmBooking,
  onJumpToStep,
  onBack,
  isSubmitting = false,
  className,
}: StepReviewProps) {
  // Calculate total starting price
  const estimatedTotal = selectedServices.reduce((sum, s) => sum + (s.priceValue || 0), 0);
  const hasTbc = selectedServices.some((s) => s.isTbc);

  const isCustomerValid =
    customer.fullName.trim().length > 0 &&
    customer.phone.trim().length > 0 &&
    customer.email.trim().length > 0;

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (isCustomerValid && !isSubmitting) {
      onConfirmBooking();
    }
  };

  const addressSummary = `${location.addressLine1}, ${location.townCity}, ${location.postcode}`;
  const dateTimeSummary =
    selectedDate && selectedTimeSlot
      ? `${selectedDate.fullDateString}, ${selectedTimeSlot.title} (${selectedTimeSlot.timeRange})`
      : "Selected date & time";

  const vehicleSummary = vehicle.makeModel
    ? `${vehicle.makeModel}${vehicle.registration ? ` · ${vehicle.registration}` : ""}`
    : "Vehicle details entered";

  return (
    <div className={cn("max-w-2xl mx-auto w-full px-4 sm:px-6 pb-20", className)}>
      <div className="bg-card border border-border rounded-2xl p-6 sm:p-8 shadow-sm">
        <form onSubmit={handleSubmit} className="space-y-6">
          {/* QR-Assigned Engineer Section (shown when booking via QR link) */}
          {assignedEngineer && (
            <>
              <div className="flex items-start justify-between">
                <div>
                  <p className="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
                    ASSIGNED ENGINEER
                  </p>
                  <p className="text-sm font-semibold text-foreground mt-1">
                    {nearbyFallbackMessage ? "Nearest available MCS engineer" : assignedEngineer.name}
                    {!nearbyFallbackMessage && assignedEngineer.badgeText && (
                      <span className="font-normal text-muted-foreground">
                        {" "}· {assignedEngineer.badgeText}
                      </span>
                    )}
                  </p>
                  {nearbyFallbackMessage && (
                    <p className="text-xs text-muted-foreground mt-1">{nearbyFallbackMessage}</p>
                  )}
                </div>
              </div>
              <Separator />
            </>
          )}

          {/* Customer Details Summary (Step 5) */}
          <div className="flex items-start justify-between">
            <div className="pr-2">
              <p className="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
                YOUR DETAILS
              </p>
              <p className="text-sm font-bold text-foreground mt-1">
                {customer.fullName || "Name not provided"}
              </p>
              <p className="text-sm text-muted-foreground mt-0.5">
                {customer.email} {customer.phone ? `· ${customer.phone}` : ""}
              </p>
              {customer.notes && (
                <p className="text-xs text-muted-foreground mt-1 italic">
                  Note: &ldquo;{customer.notes}&rdquo;
                </p>
              )}
            </div>
            <button
              type="button"
              onClick={() => onJumpToStep(5)}
              className="text-primary hover:text-primary/80 text-sm font-semibold hover:underline shrink-0 cursor-pointer"
            >
              Edit
            </button>
          </div>

          <Separator />

          {/* Service Section */}
          <div className="flex items-start justify-between">
            <div className="space-y-1 pr-2">
              <p className="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
                SERVICE
              </p>
              {selectedServices.map((service) => (
                <p key={service.id} className="text-sm font-bold text-foreground">
                  {service.title} — {service.priceLabel}
                </p>
              ))}
              <div>
                <button
                  type="button"
                  onClick={() => onJumpToStep(1)}
                  className="inline-flex items-center gap-1 text-primary hover:text-primary/80 text-sm font-semibold pt-1 hover:underline cursor-pointer"
                >
                  <Plus className="w-3.5 h-3.5" />
                  Add Another Service
                </button>
              </div>
            </div>
            <button
              type="button"
              onClick={() => onJumpToStep(1)}
              className="text-primary hover:text-primary/80 text-sm font-semibold hover:underline shrink-0 cursor-pointer"
            >
              Change
            </button>
          </div>

          <Separator />

          {/* Address Section */}
          <div className="flex items-start justify-between">
            <div className="pr-2">
              <p className="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
                ADDRESS
              </p>
              <p className="text-sm font-medium text-foreground mt-1">
                {addressSummary}
              </p>
            </div>
            <button
              type="button"
              onClick={() => onJumpToStep(2)}
              className="text-primary hover:text-primary/80 text-sm font-semibold hover:underline shrink-0 cursor-pointer"
            >
              Change
            </button>
          </div>

          <Separator />

          {/* Date & Time Section */}
          <div className="flex items-start justify-between">
            <div className="pr-2">
              <p className="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
                DATE &amp; TIME
              </p>
              <p className="text-sm font-medium text-foreground mt-1">
                {dateTimeSummary}
              </p>
            </div>
            <button
              type="button"
              onClick={() => onJumpToStep(3)}
              className="text-primary hover:text-primary/80 text-sm font-semibold hover:underline shrink-0 cursor-pointer"
            >
              Change
            </button>
          </div>

          <Separator />

          {/* Vehicle Section */}
          <div className="flex items-start justify-between">
            <div className="pr-2">
              <p className="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
                VEHICLE
              </p>
              <p className="text-sm font-medium text-foreground mt-1">
                {vehicleSummary}
              </p>
            </div>
            <button
              type="button"
              onClick={() => onJumpToStep(4)}
              className="text-primary hover:text-primary/80 text-sm font-semibold hover:underline shrink-0 cursor-pointer"
            >
              Edit
            </button>
          </div>

          {/* Payment Callout Box & Pre-Authorization */}
          <div className="bg-[#f0f9f1] dark:bg-primary/[0.08] border border-[#dcf0de] dark:border-primary/20 rounded-xl p-5 mt-6">
            <div className="flex items-center gap-2">
              <ShieldCheck className="w-5 h-5 text-[#1c7d2e]" />
              <h3 className="text-sm font-bold text-foreground">Pre-Authorization Payment Hold</h3>
            </div>
            <p className="text-xs text-muted-foreground mt-2 leading-relaxed">
              You won&apos;t be charged today. Clicking <strong>Authorize Booking with Stripe</strong> will redirect you to Stripe&apos;s secure checkout. Your card is verified and held on pre-authorization hold. Funds are captured only after your certified engineer completes the work.
            </p>

            <div className="flex items-center justify-between mt-4 pt-3 border-t border-primary/10">
              <span className="text-sm font-semibold text-foreground">
                Total Pre-Auth Amount
              </span>
              <span className="text-2xl font-extrabold text-[#1c7d2e]">
                £{estimatedTotal.toFixed(2)}
                {hasTbc ? "+" : ""}
              </span>
            </div>

            {/* Trust and Payment Badges */}
            <div className="mt-4 pt-3 border-t border-primary/10 flex flex-wrap items-center justify-between gap-2 text-[11px] text-muted-foreground">
              <div className="flex items-center gap-1.5 font-medium">
                <Lock className="w-3.5 h-3.5 text-[#1c7d2e]" />
                <span>256-bit SSL Encrypted Checkout</span>
              </div>
              <div className="flex items-center gap-2 font-medium">
                <CreditCard className="w-3.5 h-3.5 text-muted-foreground" />
                <span>Visa · Mastercard · Amex · Apple Pay · Google Pay</span>
              </div>
            </div>
          </div>

          {/* Primary Redirect to Stripe Checkout Button */}
          <div className="pt-2">
            <Button
              type="submit"
              disabled={!isCustomerValid || isSubmitting}
              className="w-full h-12 rounded-full bg-[#1c7d2e] hover:bg-[#1c7d2e]/90 text-white font-semibold text-base shadow-sm cursor-pointer flex items-center justify-center gap-2"
            >
              {isSubmitting ? (
                <>
                  <Loader2 className="mr-2 h-4 w-4 animate-spin shrink-0" />
                  Redirecting to Stripe Checkout...
                </>
              ) : (
                <>
                  <span>Authorize Booking with Stripe</span>
                  <ExternalLink className="w-4 h-4 ml-1 shrink-0" />
                </>
              )}
            </Button>
            <p className="text-[11px] text-center text-muted-foreground mt-2">
              🔒 No immediate charge. You will be redirected back here once authorized.
            </p>
          </div>

          <div className="text-center pt-2">
            <button
              type="button"
              onClick={onBack}
              className="text-sm font-medium text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
            >
              ← Back to your details
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}
