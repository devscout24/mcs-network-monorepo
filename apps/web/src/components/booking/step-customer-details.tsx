/**
 * @file src/components/booking/step-customer-details.tsx
 * @description Step 5 of Booking Wizard matching Figma node-id=186-281 (Customer Contact Details).
 */

"use client";

import type {
  BookingCustomer,
  BookingLocation,
  BookingVehicle,
  BookingServiceOption,
  BookingDateOption,
  BookingTimeSlotOption,
} from "@/interface/booking";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { cn } from "@/lib/utils";

export interface StepCustomerDetailsProps {
  customer: BookingCustomer;
  location: BookingLocation;
  selectedServices: readonly BookingServiceOption[];
  selectedDate?: BookingDateOption;
  selectedTimeSlot?: BookingTimeSlotOption;
  vehicle: BookingVehicle;
  onUpdateCustomer: (fields: Partial<BookingCustomer>) => void;
  onContinue: () => void;
  onBack: () => void;
  onEditBookingSoFar: () => void;
  privacyHelperText?: string;
  className?: string;
}

/**
 * Step 5 component: Captures customer's full name, email, phone number,
 * and optional engineer instructions before final review & payment authorization.
 * Matches Figma node-id=186-281.
 */
export function StepCustomerDetails({
  customer,
  location,
  selectedServices,
  selectedDate,
  selectedTimeSlot,
  vehicle,
  onUpdateCustomer,
  onContinue,
  onBack,
  onEditBookingSoFar,
  privacyHelperText = "We'll send your booking confirmation, engineer arrival tracking, and digital service paperwork to these details. We never share your data.",
  className,
}: StepCustomerDetailsProps) {
  const isEmailValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(customer.email.trim());
  const isPhoneValid = customer.phone.trim().length >= 6;
  const isNameValid = customer.fullName.trim().length > 1;

  const isFormValid = isNameValid && isEmailValid && isPhoneValid;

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

  const vehicleSummary = vehicle.makeModel
    ? `${vehicle.makeModel}${vehicle.registration ? ` · ${vehicle.registration}` : ""}`
    : "Vehicle details entered";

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
            <p className="text-muted-foreground">{vehicleSummary}</p>
          </div>
        </div>

        {/* Customer Form */}
        <form onSubmit={handleSubmit} className="mt-8 space-y-5">
          <div>
            <h2 className="text-lg font-bold text-foreground tracking-tight">
              Your contact details
            </h2>
            <p className="text-xs text-muted-foreground mt-0.5">
              Who should our certified engineer contact upon arrival?
            </p>
          </div>

          <div className="space-y-4">
            <div className="space-y-1.5">
              <Label htmlFor="fullName" className="text-xs font-semibold text-foreground">
                Full name *
              </Label>
              <Input
                id="fullName"
                type="text"
                required
                placeholder="e.g. Alex Morgan"
                value={customer.fullName}
                onChange={(e) => onUpdateCustomer({ fullName: e.target.value })}
                className="h-11 rounded-lg border-border"
              />
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div className="space-y-1.5">
                <Label htmlFor="email" className="text-xs font-semibold text-foreground">
                  Email address *
                </Label>
                <Input
                  id="email"
                  type="email"
                  required
                  placeholder="e.g. alex.morgan@example.com"
                  value={customer.email}
                  onChange={(e) => onUpdateCustomer({ email: e.target.value })}
                  className="h-11 rounded-lg border-border"
                />
                {customer.email.trim().length > 0 && !isEmailValid && (
                  <p className="text-[11px] text-destructive">
                    Please enter a valid email address.
                  </p>
                )}
              </div>

              <div className="space-y-1.5">
                <Label htmlFor="phone" className="text-xs font-semibold text-foreground">
                  Mobile phone number *
                </Label>
                <Input
                  id="phone"
                  type="tel"
                  required
                  placeholder="e.g. 07123 456789"
                  value={customer.phone}
                  onChange={(e) => onUpdateCustomer({ phone: e.target.value })}
                  className="h-11 rounded-lg border-border"
                />
                {customer.phone.trim().length > 0 && !isPhoneValid && (
                  <p className="text-[11px] text-destructive">
                    Please enter a valid phone number (at least 6 digits).
                  </p>
                )}
              </div>
            </div>

            <div className="space-y-1.5">
              <Label htmlFor="customerNotes" className="text-xs font-semibold text-muted-foreground">
                Special instructions for the engineer (optional)
              </Label>
              <Input
                id="customerNotes"
                type="text"
                placeholder="e.g. Gate code #4521, dog on property, ring mobile on arrival"
                value={customer.notes || ""}
                onChange={(e) => onUpdateCustomer({ notes: e.target.value })}
                className="h-11 rounded-lg border-border"
              />
            </div>
          </div>

          <p className="text-xs text-muted-foreground leading-relaxed pt-1">
            {privacyHelperText}
          </p>

          <div className="pt-3">
            {!isFormValid && (customer.fullName.trim() || customer.email.trim() || customer.phone.trim()) && (
              <p className="text-xs text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 p-2.5 rounded-lg border border-amber-200 dark:border-amber-900 text-center mb-3">
                {!isNameValid
                  ? "Please enter your full name."
                  : !isEmailValid
                  ? "Please enter a valid email address."
                  : !isPhoneValid
                  ? "Please enter a valid mobile phone number."
                  : ""}
              </p>
            )}

            <Button
              type="submit"
              disabled={!isFormValid}
              className="w-full h-12 rounded-full bg-primary hover:bg-primary/90 text-white font-semibold text-base shadow-sm cursor-pointer"
            >
              Continue to Review
            </Button>

            <div className="text-center pt-3">
              <button
                type="button"
                onClick={onBack}
                className="text-sm font-medium text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
              >
                ← Back to vehicle details
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  );
}
