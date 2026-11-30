/**
 * @file src/components/booking/step-location.tsx
 * @description Step 2 of Booking Wizard matching Figma node-id=171-204 (Enter Location).
 */

"use client";

import { useState, useEffect } from "react";
import type {
  BookingLocation,
  PostcodeAddressOption,
  BookingServiceOption,
  CoverageCheckResult,
} from "@/interface/booking";
import { bookingService } from "@/lib/api/services/booking.service";
import { logger } from "@/lib/logger";
import { AlertCircle, Loader2, Search } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { cn } from "@/lib/utils";

export interface StepLocationProps {
  location: BookingLocation;
  selectedServices: readonly BookingServiceOption[];
  engineerSlug?: string;
  onUpdateLocation: (fields: Partial<BookingLocation>) => void;
  onCoverageResult?: (result: CoverageCheckResult) => void;
  onContinue: () => void;
  onBack: () => void;
  onChangeServices: () => void;
  privacyHelperText?: string;
  className?: string;
}

/**
 * Step 2 component: Captures address and postcode so the system can match
 * the booking with a certified engineer in the customer's area.
 */
export function StepLocation({
  location,
  selectedServices,
  engineerSlug,
  onUpdateLocation,
  onCoverageResult,
  onContinue,
  onBack,
  onChangeServices,
  privacyHelperText = "We use your full address to send the right engineer to the right place — we never share it beyond arranging your job.",
  className,
}: StepLocationProps) {
  const [coverageStatus, setCoverageStatus] = useState<
    "idle" | "checking" | "covered" | "uncovered" | "error"
  >("idle");
  const [coverageResult, setCoverageResult] = useState<CoverageCheckResult | null>(null);
  const [lookupStatus, setLookupStatus] = useState<"idle" | "loading" | "done" | "notfound">("idle");
  const [addressOptions, setAddressOptions] = useState<PostcodeAddressOption[]>([]);

  const handleFindAddress = async () => {
    setLookupStatus("loading");
    setAddressOptions([]);
    const result = await bookingService.lookupPostcode(location.postcode);
    if (!result) {
      setLookupStatus("notfound");
      return;
    }
    setAddressOptions(result.addresses ?? []);
    onUpdateLocation({
      postcode: result.postcode,
      ...(result.town ? { townCity: result.town } : {}),
    });
    setLookupStatus("done");
  };

  const handleSelectAddress = (index: string) => {
    const a = addressOptions[Number(index)];
    if (!a) return;
    onUpdateLocation({ addressLine1: a.line1, addressLine2: a.line2, townCity: a.town });
  };

  // Debounced coverage check on UK postcode change
  useEffect(() => {
    const cleanPostcode = location.postcode.trim().toUpperCase();
    const cleanNoSpaces = cleanPostcode.replace(/\s+/g, "");

    // Only check if it has at least 5 alphanumeric characters (valid UK outward + inward format)
    if (cleanNoSpaces.length < 5) {
      setCoverageStatus("idle");
      setCoverageResult(null);
      return;
    }

    setCoverageStatus("checking");
    const timeoutId = setTimeout(async () => {
      try {
        const result = await bookingService.checkAvailability(cleanPostcode, engineerSlug);
        setCoverageResult(result);
        setCoverageStatus(result.covered ? "covered" : "uncovered");
        if (onCoverageResult) {
          onCoverageResult(result);
        }
      } catch (err) {
        logger.warn("[StepLocation] Coverage check error:", err);
        setCoverageStatus("idle");
      }
    }, 600);

    return () => clearTimeout(timeoutId);
  }, [location.postcode, engineerSlug, onCoverageResult]);

  const isPostcodeFormatValid =
    location.postcode.trim().length >= 4 &&
    location.postcode.trim().length <= 10 &&
    /^[A-Z]{1,2}[0-9][0-9A-Z]?\s?[0-9][A-Z]{2}$/i.test(location.postcode.trim());

  const isFormValid =
    location.addressLine1.trim().length > 0 &&
    location.townCity.trim().length > 0 &&
    isPostcodeFormatValid &&
    coverageStatus !== "uncovered";

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (isFormValid) {
      onContinue();
    }
  };

  // Primary service title/price for summary
  const primaryService = selectedServices[0];
  const summaryTitle =
    selectedServices.length > 1
      ? `${primaryService?.title || "Service"} + ${selectedServices.length - 1} more`
      : `${primaryService?.title || "Service"} — ${primaryService?.priceLabel || "From £TBC"}`;

  return (
    <div className={cn("max-w-xl mx-auto w-full px-4 sm:px-6 pb-16", className)}>
      <div className="bg-card border border-border rounded-2xl p-6 sm:p-8 shadow-sm">
        {/* Selected Service Summary Header */}
        <div className="bg-slate-50 dark:bg-slate-900/50 border border-border rounded-xl p-4 flex items-center justify-between gap-4">
          <div className="min-w-0">
            <p className="text-[11px] font-bold tracking-wider text-muted-foreground uppercase">
              {selectedServices.length > 1 ? "SELECTED SERVICES" : "SELECTED SERVICE"}
            </p>
            <p className="text-base font-bold text-foreground truncate mt-0.5">
              {summaryTitle}
            </p>
          </div>
          <button
            type="button"
            onClick={onChangeServices}
            className="text-primary hover:text-primary/80 text-sm font-semibold hover:underline shrink-0"
          >
            Change
          </button>
        </div>

        {/* Location Form */}
        <form onSubmit={handleSubmit} className="mt-6 space-y-4">
          <div className="space-y-1.5">
            <Label htmlFor="postcode" className="text-xs font-semibold text-foreground">
              Postcode
            </Label>
            <div className="flex gap-2">
              <Input
                id="postcode"
                type="text"
                required
                maxLength={10}
                placeholder="e.g. LS1 2AB"
                value={location.postcode}
                onChange={(e) => {
                  onUpdateLocation({ postcode: e.target.value.toUpperCase().slice(0, 10) });
                  setLookupStatus("idle");
                  setAddressOptions([]);
                }}
                className="h-11 rounded-lg border-border uppercase font-mono tracking-wider flex-1"
              />
              <Button
                type="button"
                variant="outline"
                onClick={handleFindAddress}
                disabled={!isPostcodeFormatValid || lookupStatus === "loading"}
                className="h-11 rounded-lg shrink-0"
              >
                {lookupStatus === "loading" ? (
                  <Loader2 className="w-4 h-4 animate-spin" />
                ) : (
                  <Search className="w-4 h-4" />
                )}
                <span className="ml-1.5">Find address</span>
              </Button>
            </div>
            {location.postcode.trim().length >= 4 && !isPostcodeFormatValid && (
              <p className="text-[11px] text-destructive">
                Please enter a valid UK postcode (e.g. LS1 2AB, YO1 7AA).
              </p>
            )}
            {lookupStatus === "notfound" && (
              <p className="text-[11px] text-destructive">
                We couldn&apos;t find that postcode. Please check it, or enter your address manually below.
              </p>
            )}
            {lookupStatus === "done" && addressOptions.length > 0 && (
              <select
                aria-label="Select your address"
                defaultValue=""
                onChange={(e) => handleSelectAddress(e.target.value)}
                className="w-full h-11 rounded-lg border border-border bg-background px-3 text-sm mt-2"
              >
                <option value="" disabled>
                  Select your address ({addressOptions.length} found)
                </option>
                {addressOptions.map((a, i) => (
                  <option key={`${a.label}-${i}`} value={i}>
                    {a.label}
                  </option>
                ))}
              </select>
            )}
            {lookupStatus === "done" && addressOptions.length === 0 && (
              <p className="text-[11px] text-muted-foreground">
                Postcode confirmed. Please enter your house number and street below.
              </p>
            )}
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="addressLine1" className="text-xs font-semibold text-foreground">
              Address line 1
            </Label>
            <Input
              id="addressLine1"
              type="text"
              required
              placeholder="House name/number and street"
              value={location.addressLine1}
              onChange={(e) => onUpdateLocation({ addressLine1: e.target.value })}
              className="h-11 rounded-lg border-border"
            />
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="addressLine2" className="text-xs font-semibold text-muted-foreground">
              Address line 2 (optional)
            </Label>
            <Input
              id="addressLine2"
              type="text"
              placeholder="Apartment, suite, etc."
              value={location.addressLine2 || ""}
              onChange={(e) => onUpdateLocation({ addressLine2: e.target.value })}
              className="h-11 rounded-lg border-border"
            />
          </div>

          <div className="grid grid-cols-1 gap-4">
            <div className="space-y-1.5">
              <Label htmlFor="townCity" className="text-xs font-semibold text-foreground">
                Town / City
              </Label>
              <Input
                id="townCity"
                type="text"
                required
                placeholder="e.g. Leeds"
                value={location.townCity}
                onChange={(e) => onUpdateLocation({ townCity: e.target.value })}
                className="h-11 rounded-lg border-border"
              />
            </div>

          </div>

          {coverageStatus === "uncovered" && (
            <div className="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 space-y-1.5 mt-2">
              <div className="flex items-center gap-2 font-bold text-xs sm:text-sm">
                <AlertCircle className="w-4 h-4 text-amber-600 shrink-0" />
                <span>Out of Standard Service Area</span>
              </div>
              <p className="text-xs text-amber-800 dark:text-amber-300 leading-relaxed">
                {coverageResult?.message ||
                  `We do not currently have a mobile engineer covering ${location.postcode}. Please call 0330 127 6009 to inquire about custom dispatch.`}
              </p>
            </div>
          )}

          <p className="text-xs text-muted-foreground leading-relaxed pt-2">
            {privacyHelperText}
          </p>

          {!isFormValid && (location.addressLine1.trim() || location.townCity.trim() || location.postcode.trim()) && (
            <p className="text-xs text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 p-2.5 rounded-lg border border-amber-200 dark:border-amber-900 text-center mt-3">
              {coverageStatus === "uncovered"
                ? "This postcode is out of service area. Please enter a covered postcode or contact support."
                : !location.addressLine1.trim()
                ? "Please enter Address Line 1."
                : !location.townCity.trim()
                ? "Please enter Town / City."
                : !isPostcodeFormatValid
                ? "Please enter a valid UK postcode (e.g. LS1 2AB)."
                : ""}
            </p>
          )}

          <Button
            type="submit"
            disabled={!isFormValid}
            className="w-full h-12 rounded-full bg-primary hover:bg-primary/90 text-white font-semibold text-base shadow-sm mt-4"
          >
            Continue
          </Button>

          <div className="text-center pt-2">
            <button
              type="button"
              onClick={onBack}
              className="text-sm font-medium text-muted-foreground hover:text-foreground transition-colors"
            >
              ← Back to service selection
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}
