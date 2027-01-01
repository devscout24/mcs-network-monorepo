/**
 * @file src/components/booking/booking-wizard.tsx
 * @description Master multi-step booking wizard controller for MCS Network.
 * Uses extracted useBookingWizardState hook for state, validation, and hosted Stripe checkout.
 */

"use client";

import { Loader2 } from "lucide-react";
import type {
  BookingServiceOption,
  BookingDateOption,
  BookingTimeSlotOption,
  BookingWizardContent,
  BookingFormData,
} from "@/interface/booking";
import {
  BOOKING_SERVICES,
  BOOKING_DATES,
  BOOKING_TIME_SLOTS,
  BOOKING_WIZARD_CONTENT,
  INITIAL_BOOKING_FORM_DATA,
} from "@/constants/booking";

import { BookingProgressBar } from "./booking-progress-bar";
import { BookingHeader } from "./booking-header";
import { StepSelectService } from "./step-select-service";
import { StepLocation } from "./step-location";
import { StepSchedule } from "./step-schedule";
import { StepVehicle } from "./step-vehicle";
import { StepCustomerDetails } from "./step-customer-details";
import { StepReview } from "./step-review";
import { BookingConfirmationModal } from "./booking-confirmation-modal";
import { useBookingWizardState } from "./use-booking-wizard-state";
import { cn } from "@/lib/utils";

export interface BookingWizardProps {
  services?: readonly BookingServiceOption[];
  dates?: readonly BookingDateOption[];
  timeSlots?: readonly BookingTimeSlotOption[];
  content?: BookingWizardContent;
  initialData?: BookingFormData;
  className?: string;
}

/**
 * Main Booking Wizard orchestrating steps 1 to 5, review & hosted Stripe Checkout.
 * Seamlessly supports both standard website flow and QR code / assigned engineer flow.
 */
export function BookingWizard({
  services = BOOKING_SERVICES,
  dates = BOOKING_DATES,
  timeSlots = BOOKING_TIME_SLOTS,
  content = BOOKING_WIZARD_CONTENT,
  initialData = INITIAL_BOOKING_FORM_DATA,
  className,
}: BookingWizardProps) {
  const {
    currentStep,
    goToStep,
    formData,
    setFormData,
    availableDates,
    activeTimeSlots,
    qrEngineerSlug,
    unavailableDates,
    nearbyFallbackMessage,
    bookingReference,
    isSubmitting,
    isConfirmed,
    isVerifyingReturn,
    assignedEngineer,
    isQrBooking,
    selectedServices,
    selectedDate,
    selectedTimeSlot,
    stepConfig,
    handleSelectDate,
    handleCoverageResult,
    handleToggleService,
    handleSelectSingleAndContinue,
    handleUpdateLocation,
    handleUpdateVehicle,
    handleUpdateCustomer,
    handleConfirmBooking,
    handleResetBooking,
  } = useBookingWizardState({
    services,
    dates,
    timeSlots,
    content,
    initialData,
  });

  // While verifying return from Stripe Checkout
  if (isVerifyingReturn) {
    return (
      <section className={cn("w-full py-20 bg-background flex flex-col items-center justify-center text-center px-4", className)}>
        <div className="bg-card border border-border rounded-2xl p-8 max-w-md w-full shadow-sm">
          <Loader2 className="w-10 h-10 animate-spin text-[#1c7d2e] mx-auto mb-4" />
          <h2 className="text-xl font-bold text-foreground">Verifying payment authorization...</h2>
          <p className="text-xs text-muted-foreground mt-2 leading-relaxed">
            Please wait while we confirm your pre-authorization hold with Stripe and allocate your booking.
          </p>
        </div>
      </section>
    );
  }

  if (isConfirmed) {
    return (
      <BookingConfirmationModal
        bookingReference={bookingReference}
        formData={{
          ...formData,
          assignedEngineer: formData.assignedEngineer ?? assignedEngineer,
        }}
        selectedServices={selectedServices}
        selectedDate={selectedDate}
        selectedTimeSlot={selectedTimeSlot}
        onReset={handleResetBooking}
      />
    );
  }

  return (
    <section className={cn("w-full py-8 sm:py-12 bg-background", className)}>
      {/* Header & Eyebrow */}
      <BookingHeader
        eyebrow={stepConfig.eyebrow}
        title={stepConfig.title}
        subtitle={
          currentStep === 1
            ? "Select as many services as you'd like — we'll do them all in one visit."
            : stepConfig.subtitle
        }
      />

      {/* Progress Bar (5 segments) */}
      <BookingProgressBar currentStep={currentStep} totalSegments={5} />

      {/* Step View Switcher */}
      <div className="mt-4">
        {currentStep === 1 && (
          <StepSelectService
            services={services}
            selectedServiceIds={formData.selectedServiceIds}
            assignedEngineer={formData.assignedEngineer ?? assignedEngineer}
            isQrBooking={formData.isQrBooking ?? isQrBooking}
            onToggleService={handleToggleService}
            onSelectSingleAndContinue={handleSelectSingleAndContinue}
            onContinue={() => goToStep(2)}
          />
        )}

        {currentStep === 2 && (
          <StepLocation
            location={formData.location}
            selectedServices={selectedServices}
            engineerSlug={qrEngineerSlug}
            onUpdateLocation={handleUpdateLocation}
            onCoverageResult={handleCoverageResult}
            onContinue={() => goToStep(3)}
            onBack={() => goToStep(1)}
            onChangeServices={() => goToStep(1)}
            privacyHelperText={content.privacyHelperText}
          />
        )}

        {currentStep === 3 && (
          <StepSchedule
            dates={availableDates}
            unavailableDates={unavailableDates}
            timeSlots={activeTimeSlots}
            selectedDateId={formData.selectedDateId}
            selectedTimeSlotId={formData.selectedTimeSlotId}
            location={formData.location}
            selectedServices={selectedServices}
            assignedEngineerName={(formData.assignedEngineer ?? assignedEngineer)?.name}
            nearbyFallbackMessage={nearbyFallbackMessage}
            onSelectDate={handleSelectDate}
            onSelectTimeSlot={(slotId) =>
              setFormData((prev) => ({ ...prev, selectedTimeSlotId: slotId }))
            }
            onContinue={() => goToStep(4)}
            onBack={() => goToStep(2)}
            onChangePrevious={() => goToStep(2)}
          />
        )}

        {currentStep === 4 && (
          <StepVehicle
            vehicle={formData.vehicle}
            location={formData.location}
            selectedServices={selectedServices}
            selectedDate={selectedDate}
            selectedTimeSlot={selectedTimeSlot}
            onUpdateVehicle={handleUpdateVehicle}
            onContinue={() => goToStep(5)}
            onBack={() => goToStep(3)}
            onEditBookingSoFar={() => goToStep(3)}
          />
        )}

        {currentStep === 5 && (
          <StepCustomerDetails
            customer={formData.customer}
            location={formData.location}
            selectedServices={selectedServices}
            selectedDate={selectedDate}
            selectedTimeSlot={selectedTimeSlot}
            vehicle={formData.vehicle}
            onUpdateCustomer={handleUpdateCustomer}
            onContinue={() => goToStep(6)}
            onBack={() => goToStep(4)}
            onEditBookingSoFar={() => goToStep(4)}
            privacyHelperText={content.privacyHelperText}
          />
        )}

        {currentStep === 6 && (
          <StepReview
            selectedServices={selectedServices}
            location={formData.location}
            selectedDate={selectedDate}
            selectedTimeSlot={selectedTimeSlot}
            vehicle={formData.vehicle}
            customer={formData.customer}
            isLoggedIn={formData.isLoggedIn}
            assignedEngineer={formData.assignedEngineer ?? assignedEngineer}
            nearbyFallbackMessage={nearbyFallbackMessage}
            onUpdateCustomer={handleUpdateCustomer}
            onConfirmBooking={handleConfirmBooking}
            onJumpToStep={goToStep}
            onBack={() => goToStep(5)}
            isSubmitting={isSubmitting}
          />
        )}
      </div>
    </section>
  );
}
