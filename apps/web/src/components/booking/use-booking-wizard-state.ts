/**
 * @file src/components/booking/use-booking-wizard-state.ts
 * @description State and action hook extracted from BookingWizard controller.
 * Handles search param hydration, QR engineer lookup, step progression, Stripe return verification, and checkout redirect.
 */

import { useState, useMemo, useEffect, useCallback } from "react";
import { useSearchParams } from "next/navigation";
import { toast } from "sonner";
import { bookingService } from "@/lib/api/services/booking.service";
import { engineerService } from "@/lib/api/services/engineer.service";
import {
  trackBookingStep,
  trackStripeCheckoutRedirect,
  trackBookingConfirmed,
} from "@/lib/analytics";
import type {
  BookingServiceOption,
  BookingDateOption,
  BookingTimeSlotOption,
  BookingWizardContent,
  BookingFormData,
  BookingAssignedEngineer,
  CoverageCheckResult,
} from "@/interface/booking";
import {
  BOOKING_SERVICES,
  BOOKING_DATES,
  BOOKING_TIME_SLOTS,
  BOOKING_WIZARD_CONTENT,
  INITIAL_BOOKING_FORM_DATA,
} from "@/constants/booking";

export interface UseBookingWizardOptions {
  services?: readonly BookingServiceOption[];
  dates?: readonly BookingDateOption[];
  timeSlots?: readonly BookingTimeSlotOption[];
  content?: BookingWizardContent;
  initialData?: BookingFormData;
}

export function useBookingWizardState({
  services = BOOKING_SERVICES,
  dates = BOOKING_DATES,
  timeSlots = BOOKING_TIME_SLOTS,
  content = BOOKING_WIZARD_CONTENT,
  initialData = INITIAL_BOOKING_FORM_DATA,
}: UseBookingWizardOptions = {}) {
  const searchParams = useSearchParams();
  const initialServiceParam = searchParams.get("service");
  const qrParam = searchParams.get("qr");
  const engineerParam = searchParams.get("engineer") || searchParams.get("engineerId");
  const sourceParam = searchParams.get("source");
  const viaParam = searchParams.get("via") || searchParams.get("ref");

  // Determine if user entered through QR code link
  const isQrBooking = Boolean(
    qrParam !== null ||
    sourceParam === "qr" ||
    viaParam === "qr" ||
    Boolean(engineerParam)
  );

  const [currentStep, setCurrentStep] = useState<number>(1);
  const [formData, setFormData] = useState<BookingFormData>(() => {
    let serviceIds = initialData.selectedServiceIds;
    if (initialServiceParam) {
      const match = services.find(
        (s) => s.id === initialServiceParam || s.title.toLowerCase().includes(initialServiceParam.toLowerCase())
      );
      if (match) {
        serviceIds = [match.id];
      }
    }
    return {
      ...initialData,
      selectedServiceIds: serviceIds,
      isQrBooking,
      assignedEngineer: initialData.assignedEngineer ?? null,
    };
  });

  const [assignedEngineer, setAssignedEngineer] = useState<BookingAssignedEngineer | null>(null);

  // Dynamically resolve assigned engineer profile for QR / direct engineer flow
  useEffect(() => {
    if (!isQrBooking) {
      setAssignedEngineer(null);
      return;
    }
    const lookupKey = (engineerParam || qrParam || "").toLowerCase().trim();
    if (!lookupKey) return;

    let isMounted = true;
    engineerService.getPublicProfile(lookupKey).then((profile) => {
      if (isMounted && profile) {
        setAssignedEngineer(profile);
        setFormData((prev) => ({
          ...prev,
          isQrBooking: true,
          assignedEngineer: profile,
        }));
      }
    });

    return () => {
      isMounted = false;
    };
  }, [isQrBooking, engineerParam, qrParam]);

  const [availableDates, setAvailableDates] = useState<readonly BookingDateOption[]>(dates);
  const [availableTimeSlots, setAvailableTimeSlots] = useState<readonly BookingTimeSlotOption[]>(timeSlots);

  useEffect(() => {
    setAvailableDates(dates);
  }, [dates]);

  useEffect(() => {
    setAvailableTimeSlots(timeSlots);
  }, [timeSlots]);

  // Set when the requested engineer has no free dates and nearby engineers' dates are shown instead
  const [unavailableDates, setUnavailableDates] = useState<readonly BookingDateOption[]>([]);
  const [nearbyFallbackMessage, setNearbyFallbackMessage] = useState<string | null>(null);

  const [bookingReference, setBookingReference] = useState<string>("");
  const [isSubmitting, setIsSubmitting] = useState<boolean>(false);
  const [isConfirmed, setIsConfirmed] = useState<boolean>(false);
  const [isVerifyingReturn, setIsVerifyingReturn] = useState<boolean>(false);

  // Handle return from Stripe Hosted Checkout (?complete=1 or ?cancelled=1)
  useEffect(() => {
    const complete = searchParams.get("complete");
    const cancelled = searchParams.get("cancelled");
    const refParam = searchParams.get("ref");
    const sessionId = searchParams.get("session_id");

    if (complete === "1" && !isConfirmed && !isVerifyingReturn) {
      setIsVerifyingReturn(true);
      const verifySession = async () => {
        try {
          const res = await bookingService.verifyCheckoutSession(
            sessionId || undefined,
            refParam || undefined
          );

          if (res.success && res.data) {
            setBookingReference(res.data.reference || refParam || "");

            // 1. Rehydrate service selection from verified items
            const returnedItemSlugs: string[] = [];
            if (Array.isArray(res.data.items)) {
              for (const it of res.data.items as Array<{
                service_slug?: string;
                service_name?: string;
                service_id?: string | number;
                service?: { slug?: string; name?: string };
              }>) {
                const slug = it.service_slug || it.service?.slug || (it.service_id ? String(it.service_id) : "");
                if (slug && !returnedItemSlugs.includes(slug)) {
                  returnedItemSlugs.push(slug);
                }
                const name = it.service_name || it.service?.name;
                if (name) {
                  const match = services.find((s) => s.title.toLowerCase() === name.toLowerCase());
                  if (match && !returnedItemSlugs.includes(match.id)) {
                    returnedItemSlugs.push(match.id);
                  }
                }
              }
            }
            const rehydratedServiceIds = returnedItemSlugs.length > 0
              ? returnedItemSlugs
              : formData.selectedServiceIds;

            // 2. Rehydrate scheduled date
            let rehydratedDateId = formData.selectedDateId;
            let rehydratedDateOption: BookingDateOption | undefined = undefined;
            if (res.data.preferred_date) {
              const dateStr = String(res.data.preferred_date);
              rehydratedDateId = dateStr;
              const parts = dateStr.split("-");
              let d: Date;
              if (parts.length === 3) {
                d = new Date(parseInt(parts[0]), parseInt(parts[1]) - 1, parseInt(parts[2]));
              } else {
                d = new Date(dateStr);
              }
              const dayOfWeek = d.toLocaleDateString("en-GB", { weekday: "short" }).toUpperCase();
              const dayNumber = String(d.getDate());
              const fullDateString = d.toLocaleDateString("en-GB", {
                weekday: "short",
                day: "numeric",
                month: "short",
                year: "numeric",
              });
              rehydratedDateOption = {
                id: dateStr,
                dayOfWeek,
                dayNumber,
                fullDateString,
              };
              setAvailableDates((prev) => {
                if (prev.some((p) => p.id === dateStr)) return prev;
                return [rehydratedDateOption!, ...prev];
              });
            }

            // 3. Rehydrate time slot
            let rehydratedTimeSlotId = formData.selectedTimeSlotId;
            let rehydratedTimeSlotOption: BookingTimeSlotOption | undefined = undefined;
            if (res.data.preferred_time_slot) {
              const slotStr = String(res.data.preferred_time_slot).toLowerCase();
              const matchedSlot = availableTimeSlots.find(
                (t) =>
                  t.id.toLowerCase() === slotStr ||
                  slotStr.includes(t.id.toLowerCase()) ||
                  slotStr.includes(t.title.toLowerCase())
              );
              if (matchedSlot) {
                rehydratedTimeSlotId = matchedSlot.id;
                rehydratedTimeSlotOption = matchedSlot;
              } else {
                rehydratedTimeSlotOption = {
                  id: "assigned-slot",
                  title: String(res.data.preferred_time_slot),
                  timeRange: "",
                };
              }
            }

            // 4. Rehydrate assigned engineer if present
            const rehydratedEngineer: BookingAssignedEngineer | null = res.data.assigned_engineer
              ? {
                  id: String(res.data.assigned_engineer.id),
                  name: res.data.assigned_engineer.name,
                  badgeText: "Assigned Certified Engineer",
                }
              : res.data.job?.engineer
              ? {
                  id: String(res.data.job.engineer.id),
                  name: res.data.job.engineer.name,
                  avatarUrl: res.data.job.engineer.avatar || undefined,
                  badgeText: "Assigned Certified Engineer",
                }
              : (assignedEngineer ?? formData.assignedEngineer ?? null);

            setFormData((prev) => ({
              ...prev,
              selectedServiceIds: rehydratedServiceIds,
              selectedDateId: rehydratedDateId,
              selectedTimeSlotId: rehydratedTimeSlotId,
              selectedDate: rehydratedDateOption ?? prev.selectedDate,
              selectedTimeSlot: rehydratedTimeSlotOption ?? prev.selectedTimeSlot,
              customer: {
                ...prev.customer,
                fullName: res.data!.customer_name || prev.customer.fullName,
                email: res.data!.customer_email || prev.customer.email,
                phone: res.data!.customer_phone || prev.customer.phone,
              },
              location: {
                ...prev.location,
                addressLine1: res.data!.customer_address || prev.location.addressLine1,
                townCity: res.data!.customer_city || prev.location.townCity,
                postcode: res.data!.customer_postcode || prev.location.postcode,
              },
              vehicle: {
                ...prev.vehicle,
                vehicle_type: (res.data!.vehicle?.vehicle_type as "motorhome" | "caravan" | "campervan" | undefined) || prev.vehicle.vehicle_type,
                makeModel: [res.data!.vehicle?.make, res.data!.vehicle?.model].filter(Boolean).join(" ") || prev.vehicle.makeModel,
                registration: res.data!.vehicle?.registration_number || prev.vehicle.registration,
              },
              assignedEngineer: rehydratedEngineer,
              isQrBooking: Boolean(isQrBooking || rehydratedEngineer),
            }));

            setIsConfirmed(true);
            trackBookingConfirmed(
              res.data.reference || refParam || "",
              rehydratedServiceIds
            );
            toast.success("Payment authorized successfully! Your booking is confirmed.");
            window.scrollTo({ top: 0, behavior: "smooth" });
          } else {
            toast.error(
              res.message || "Payment verification failed. Please check with customer support."
            );
          }
        } catch (err) {
          console.error("[BookingWizard] Verification error:", err);
          toast.error("Could not verify booking payment. Please contact support.");
        } finally {
          setIsVerifyingReturn(false);
        }
      };

      verifySession();
    } else if (cancelled === "1") {
      setCurrentStep(6);
      if (refParam) {
        setBookingReference(refParam);
      }
      toast.warning("Payment was cancelled. Your details are saved — you can review and try again.");
    }
  }, [searchParams, isConfirmed, isVerifyingReturn]);

  // Immediately resolve QR engineer slug from profile or URL param (prevents race condition before profile loads)
  const qrEngineerSlug = useMemo(() => {
    const fromProfile = assignedEngineer?.id?.trim();
    if (fromProfile) return fromProfile;
    const fromUrl = (engineerParam || qrParam || "").trim();
    return fromUrl || undefined;
  }, [assignedEngineer?.id, engineerParam, qrParam]);

  // Selected entities resolution
  const selectedServices = useMemo(() => {
    return services.filter((s) => formData.selectedServiceIds.includes(s.id));
  }, [formData.selectedServiceIds, services]);

  const selectedDate = useMemo(() => {
    if (formData.selectedDate) return formData.selectedDate;
    return availableDates.find((d) => d.id === formData.selectedDateId);
  }, [formData.selectedDate, formData.selectedDateId, availableDates]);

  // Per-date time slots from the engineer's real diary (falls back to global availableTimeSlots only if date has no per-day list)
  const activeTimeSlots = useMemo<readonly BookingTimeSlotOption[]>(() => {
    if (availableDates.length === 0) {
      return [];
    }
    const perDateSlots = selectedDate?.time_slots ?? selectedDate?.timeSlots;
    if (Array.isArray(perDateSlots)) {
      return perDateSlots;
    }
    return availableTimeSlots;
  }, [availableDates.length, selectedDate, availableTimeSlots]);

  const selectedTimeSlot = useMemo(() => {
    if (formData.selectedTimeSlot) return formData.selectedTimeSlot;
    return activeTimeSlots.find((t) => t.id === formData.selectedTimeSlotId);
  }, [formData.selectedTimeSlot, formData.selectedTimeSlotId, activeTimeSlots]);

  const handleSelectDate = useCallback(
    (dateId: string) => {
      const nextDate = availableDates.find((d) => d.id === dateId);
      const nextSlots = nextDate?.time_slots ?? nextDate?.timeSlots ?? availableTimeSlots;

      setFormData((prev) => {
        const stillValid = nextSlots.some((t) => t.id === prev.selectedTimeSlotId);
        return {
          ...prev,
          selectedDateId: dateId,
          selectedTimeSlotId: stillValid
            ? prev.selectedTimeSlotId
            : (nextSlots[0]?.id ?? ""),
        };
      });
    },
    [availableDates, availableTimeSlots]
  );

  const handleCoverageResult = useCallback((result: CoverageCheckResult) => {
    setUnavailableDates(result.covered ? (result.unavailable_dates ?? []) : []);
    setNearbyFallbackMessage(
      result.covered && result.is_nearby_fallback
        ? (result.message ?? "These dates are with another certified MCS engineer near you.")
        : null
    );

    if (!result.covered) {
      setAvailableDates([]);
      setAvailableTimeSlots([]);
      setFormData((prev) => ({
        ...prev,
        selectedDateId: "",
        selectedTimeSlotId: "",
      }));
      return;
    }

    if (Array.isArray(result.dates)) {
      setAvailableDates(result.dates);
      const resultTimeSlots = Array.isArray(result.time_slots) ? result.time_slots : [];
      setAvailableTimeSlots(resultTimeSlots);

      setFormData((prev) => {
        const nextDate =
          result.dates!.find((d) => d.id === prev.selectedDateId) ??
          result.dates![0];
        const nextDateSlots =
          nextDate?.time_slots ??
          nextDate?.timeSlots ??
          resultTimeSlots;
        const nextDateId = nextDate?.id ?? "";
        const nextSlotId = nextDateSlots.some((t) => t.id === prev.selectedTimeSlotId)
          ? prev.selectedTimeSlotId
          : (nextDateSlots[0]?.id ?? "");

        return {
          ...prev,
          selectedDateId: nextDateId,
          selectedTimeSlotId: nextSlotId,
        };
      });
      return;
    }

    if (Array.isArray(result.time_slots)) {
      setAvailableTimeSlots(result.time_slots);
      setFormData((prev) => ({
        ...prev,
        selectedTimeSlotId: result.time_slots!.some((t) => t.id === prev.selectedTimeSlotId)
          ? prev.selectedTimeSlotId
          : (result.time_slots![0]?.id ?? ""),
      }));
    }
  }, []);

  // Step 1 service toggles
  const handleToggleService = (serviceId: string) => {
    setFormData((prev) => {
      const exists = prev.selectedServiceIds.includes(serviceId);
      if (exists) {
        // Prevent deselecting if it's the only one
        if (prev.selectedServiceIds.length === 1) return prev;
        return {
          ...prev,
          selectedServiceIds: prev.selectedServiceIds.filter((id) => id !== serviceId),
        };
      } else {
        return {
          ...prev,
          selectedServiceIds: [...prev.selectedServiceIds, serviceId],
        };
      }
    });
  };

  const handleSelectSingleAndContinue = (serviceId: string) => {
    setFormData((prev) => ({
      ...prev,
      selectedServiceIds: [serviceId],
    }));
    setCurrentStep(2);
    window.scrollTo({ top: 0, behavior: "smooth" });
  };

  const handleUpdateLocation = (fields: Partial<BookingFormData["location"]>) => {
    setFormData((prev) => ({
      ...prev,
      location: { ...prev.location, ...fields },
    }));
  };

  const handleUpdateVehicle = (fields: Partial<BookingFormData["vehicle"]>) => {
    setFormData((prev) => ({
      ...prev,
      vehicle: { ...prev.vehicle, ...fields },
    }));
  };

  const handleUpdateCustomer = (fields: Partial<BookingFormData["customer"]>) => {
    setFormData((prev) => ({
      ...prev,
      customer: { ...prev.customer, ...fields },
    }));
  };

  /**
   * Final Step 6 confirmation handler: creates booking draft with pre-authorization
   * Checkout Session, then redirects user to Stripe's hosted checkout URL.
   */
  const handleConfirmBooking = async () => {
    setIsSubmitting(true);
    try {
      const createRes = await bookingService.createBooking({
        ...formData,
        selectedDate,
        selectedTimeSlot,
      });

      if (!createRes.success || !createRes.data) {
        toast.error(createRes.message || "Failed to create booking draft. Please check your details.");
        setIsSubmitting(false);
        return;
      }

      const refCode = createRes.data.booking?.reference;
      if (refCode) {
        setBookingReference(refCode);
      }

      const paymentUrl = createRes.data.payment?.payment_url;
      if (paymentUrl) {
        trackStripeCheckoutRedirect(refCode || "", formData.selectedServiceIds.length);
        toast.info("Redirecting to Stripe secure checkout...");
        window.location.href = paymentUrl;
        return;
      }

      // Fallback if no payment URL returned (e.g. offline test mock)
      if (refCode) {
        const confirmRes = await bookingService.confirmBooking(refCode);
        if (confirmRes.success && confirmRes.data) {
          trackBookingConfirmed(refCode, formData.selectedServiceIds);
          toast.success("Booking confirmed! An engineer will be allocated by dispatch.");
          setIsConfirmed(true);
          window.scrollTo({ top: 0, behavior: "smooth" });
        } else {
          toast.error(confirmRes.message || "Could not confirm booking.");
        }
      }
    } catch (err: unknown) {
      console.error("[BookingWizard] Booking submission error:", err);
      toast.error(
        err instanceof Error ? err.message : "An unexpected error occurred while placing your booking."
      );
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleResetBooking = () => {
    setFormData(initialData);
    setIsConfirmed(false);
    setCurrentStep(1);
    setBookingReference("");
    window.scrollTo({ top: 0, behavior: "smooth" });
  };

  const goToStep = (step: number) => {
    setCurrentStep(step);
    const targetConfig = content.steps[step];
    if (targetConfig) {
      trackBookingStep(step, targetConfig.title);
    }
    window.scrollTo({ top: 0, behavior: "smooth" });
  };

  const stepConfig = content.steps[currentStep] || content.steps[1];

  return {
    currentStep,
    setCurrentStep,
    goToStep,
    formData,
    setFormData,
    availableDates,
    availableTimeSlots,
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
  };
}
