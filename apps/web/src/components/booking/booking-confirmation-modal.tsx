/**
 * @file src/components/booking/booking-confirmation-modal.tsx
 * @description Dialog displayed upon successful booking confirmation.
 */

"use client";

import Link from "next/link";
import { CheckCircle2, Calendar, MapPin, Wrench, UserCheck } from "lucide-react";
import { Button } from "@/components/ui/button";
import type { BookingFormData, BookingServiceOption, BookingDateOption, BookingTimeSlotOption } from "@/interface/booking";

export interface BookingConfirmationModalProps {
  bookingReference: string;
  formData: BookingFormData;
  selectedServices: readonly BookingServiceOption[];
  selectedDate?: BookingDateOption;
  selectedTimeSlot?: BookingTimeSlotOption;
  onReset: () => void;
}

/**
 * Renders the booking confirmation summary when the appointment is confirmed.
 */
export function BookingConfirmationModal({
  bookingReference,
  formData,
  selectedServices,
  selectedDate,
  selectedTimeSlot,
  onReset,
}: BookingConfirmationModalProps) {
  return (
    <div className="max-w-2xl mx-auto w-full px-4 sm:px-6 py-8 animate-in fade-in zoom-in-95 duration-300">
      <div className="bg-card border border-border rounded-2xl p-6 sm:p-10 shadow-lg text-center">
        {/* Success Icon */}
        <div className="w-16 h-16 rounded-full bg-primary/10 text-primary flex items-center justify-center mx-auto mb-4">
          <CheckCircle2 className="w-10 h-10" />
        </div>

        <p className="text-xs font-bold tracking-widest text-primary uppercase">
          BOOKING CONFIRMED
        </p>
        <h2 className="text-2xl sm:text-3xl font-extrabold text-foreground mt-1">
          Thank you for your booking!
        </h2>
        <p className="text-sm text-muted-foreground mt-2 max-w-md mx-auto">
          We&apos;ve sent your booking confirmation to{" "}
          <span className="font-semibold text-foreground">{formData.customer.email}</span>.
        </p>

        {/* Reference Code Chip */}
        <div className="bg-slate-50 dark:bg-slate-900 border border-border rounded-xl p-4 my-6 inline-block w-full max-w-sm">
          <p className="text-xs text-muted-foreground uppercase tracking-wider font-semibold">
            Booking Reference
          </p>
          <p className="text-2xl font-mono font-bold text-primary mt-1">
            {bookingReference}
          </p>
        </div>

        {/* Appointment Recap */}
        <div className="bg-slate-50/50 dark:bg-slate-900/30 border border-border rounded-xl p-5 text-left space-y-3 max-w-md mx-auto text-sm">
          {formData.assignedEngineer && (
            <div className="flex items-start gap-3">
              <UserCheck className="w-4 h-4 text-primary shrink-0 mt-0.5" />
              <div>
                <p className="font-bold text-foreground">Assigned Engineer</p>
                <p className="text-muted-foreground text-xs">
                  {formData.assignedEngineer.name} · {formData.assignedEngineer.badgeText ?? "Priority match via QR link"}
                </p>
              </div>
            </div>
          )}

          <div className="flex items-start gap-3">
            <Wrench className="w-4 h-4 text-primary shrink-0 mt-0.5" />
            <div>
              <p className="font-bold text-foreground">Services</p>
              <p className="text-muted-foreground text-xs">
                {selectedServices.length > 0
                  ? selectedServices.map((s) => s.title).join(", ")
                  : "Leisure Vehicle Inspection & Servicing"}
              </p>
            </div>
          </div>

          <div className="flex items-start gap-3">
            <MapPin className="w-4 h-4 text-primary shrink-0 mt-0.5" />
            <div>
              <p className="font-bold text-foreground">Location</p>
              <p className="text-muted-foreground text-xs">
                {[formData.location.addressLine1, formData.location.townCity].filter(Boolean).join(", ")}
                {formData.location.postcode ? ` (${formData.location.postcode})` : ""}
              </p>
            </div>
          </div>

          <div className="flex items-start gap-3">
            <Calendar className="w-4 h-4 text-primary shrink-0 mt-0.5" />
            <div>
              <p className="font-bold text-foreground">Date &amp; Time</p>
              <p className="text-muted-foreground text-xs">
                {selectedDate?.fullDateString || "Scheduled appointment"}
                {selectedTimeSlot ? ` · ${selectedTimeSlot.title}${selectedTimeSlot.timeRange ? ` (${selectedTimeSlot.timeRange})` : ""}` : ""}
              </p>
            </div>
          </div>
        </div>

        {/* Action buttons */}
        <div className="flex flex-col sm:flex-row items-center justify-center gap-3 mt-8 max-w-md mx-auto">
          <Button asChild className="w-full sm:w-auto rounded-full bg-primary hover:bg-primary/90 text-white font-semibold">
            <Link href="/">Return to Homepage</Link>
          </Button>

          <Button
            variant="outline"
            onClick={onReset}
            className="w-full sm:w-auto rounded-full border-border font-semibold"
          >
            Book Another Service
          </Button>
        </div>
      </div>
    </div>
  );
}
