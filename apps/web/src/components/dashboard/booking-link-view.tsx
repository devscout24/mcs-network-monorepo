/**
 * @file src/components/dashboard/booking-link-view.tsx
 * @description Engineer Dashboard — Booking Link and QR Code management screen matching Figma node-id=1185-2523.
 */

"use client";

import { useState, useMemo, useEffect } from "react";
import { useRouter } from "next/navigation";
import { ChevronLeft, Copy, Check } from "lucide-react";
import { Button } from "@/components/ui/button";
import { BookingQrCode } from "./booking-qr-code";
import { cn } from "@/lib/utils";
import type { BookingLinkConfig } from "@/interface/dashboard";
import { MOCK_BOOKING_LINK_CONFIG, MOCK_ENGINEER_PROFILE } from "@/constants/dashboard";
import { useEngineerAuth } from "@/context/engineer-auth-context";
import {
  engineerDashboardService,
  type EngineerBookingLinkApiResponse,
} from "@/lib/api/services/engineer-dashboard.service";

export interface BookingLinkViewProps {
  /** Structured booking link page copy and preview config from CMS */
  content?: BookingLinkConfig;
  /** Optional back button navigation handler */
  onBack?: () => void;
  /** Optional CSS class overrides */
  className?: string;
}

export function BookingLinkView({
  content: initialContent,
  onBack,
  className,
}: BookingLinkViewProps) {
  const router = useRouter();
  const [copied, setCopied] = useState(false);
  const [apiBookingLink, setApiBookingLink] =
    useState<EngineerBookingLinkApiResponse | null>(null);
  const { user, profile: authProfile, isAuthenticated } = useEngineerAuth();
  const currentProfile = authProfile || MOCK_ENGINEER_PROFILE;

  useEffect(() => {
    if (!isAuthenticated) return;
    let active = true;
    engineerDashboardService
      .getBookingLink()
      .then((data) => {
        if (active && data?.slug) {
          setApiBookingLink(data);
        }
      })
      .catch(() => {
        // Gracefully fall back to auth profile slug if offline
      });
    return () => {
      active = false;
    };
  }, [isAuthenticated]);

  const content = useMemo(() => {
    if (initialContent && initialContent !== MOCK_BOOKING_LINK_CONFIG) {
      return initialContent;
    }

    const name =
      apiBookingLink?.customer_preview?.name ||
      currentProfile.name ||
      "Certified Engineer";
    const slug =
      apiBookingLink?.slug ||
      user?.engineer?.slug ||
      name
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, "-")
        .replace(/^-|-$/g, "");

    const siteOrigin =
      (typeof window !== "undefined" &&
      window.location.origin &&
      !window.location.origin.includes("localhost")
        ? window.location.origin
        : process.env.NEXT_PUBLIC_SITE_URL?.replace(/\/+$/, "")) ||
      "https://mcsnetwork.co.uk";

    const canonicalFullUrl =
      apiBookingLink?.full_url && apiBookingLink.full_url.startsWith("http")
        ? apiBookingLink.full_url
        : `${siteOrigin}/book/${slug}`;

    const displayPath = canonicalFullUrl.replace(/^https?:\/\//, "");

    return {
      ...MOCK_BOOKING_LINK_CONFIG,
      slug,
      urlPath: displayPath,
      fullUrl: canonicalFullUrl,
      qrHeading: `Scan to book with ${name}`,
      customerPreview: {
        ...MOCK_BOOKING_LINK_CONFIG.customerPreview,
        name,
        initials:
          apiBookingLink?.customer_preview?.initials ||
          currentProfile.initials ||
          "CE",
        bio:
          apiBookingLink?.customer_preview?.bio ||
          currentProfile.bio ||
          MOCK_BOOKING_LINK_CONFIG.customerPreview.bio,
      },
    };
  }, [initialContent, apiBookingLink, currentProfile, user]);

  const activeSlug =
    apiBookingLink?.slug ||
    user?.engineer?.slug ||
    content.customerPreview.name
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/^-|-$/g, "");

  const handleBack = () => {
    if (onBack) {
      onBack();
    } else {
      router.push("/dashboard/profile");
    }
  };

  const handleCopyLink = async () => {
    const textToCopy = content.fullUrl.startsWith("http")
      ? content.fullUrl
      : `https://${content.urlPath}`;

    try {
      await navigator.clipboard.writeText(textToCopy);
      setCopied(true);
      setTimeout(() => setCopied(false), 2500);
    } catch {
      // Fallback copy strategy
      const tempInput = document.createElement("input");
      tempInput.value = textToCopy;
      document.body.appendChild(tempInput);
      tempInput.select();
      document.execCommand("copy");
      document.body.removeChild(tempInput);
      setCopied(true);
      setTimeout(() => setCopied(false), 2500);
    }
  };

  return (
    <div className={cn("space-y-6 w-full max-w-[1110px] animate-in fade-in duration-200", className)}>
      {/* Top Header Breadcrumb matching Figma node-id=1185-2523 */}
      <div className="flex items-center gap-3">
        <button
          type="button"
          onClick={handleBack}
          className="w-10 h-10 rounded-full border border-slate-200 bg-white flex items-center justify-center text-[#111113] hover:bg-slate-50 transition-colors shadow-xs cursor-pointer"
          aria-label="Back to Profile"
        >
          <ChevronLeft className="w-4 h-4" />
        </button>
        <span className="text-sm font-medium text-[#44444a]">
          {content.title}
        </span>
      </div>

      {/* Card 1: Your Booking Link matching Figma */}
      <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 sm:p-8 shadow-xs space-y-4">
        <div>
          <h2 className="text-lg sm:text-xl font-bold text-[#111113]">
            Your Booking Link
          </h2>
          <p className="text-xs sm:text-sm text-[#6b7280] mt-1 leading-relaxed">
            {content.linkDescription}
          </p>
        </div>

        <div className="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
          <div className="flex-1 bg-[#f8fafc] border border-[#edf1f3] rounded-xl px-4 py-3 text-xs sm:text-sm font-medium text-[#111113] select-all truncate">
            {content.urlPath}
          </div>

          <Button
            type="button"
            variant="outline"
            onClick={handleCopyLink}
            className="rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-[#111113] font-semibold text-xs sm:text-sm px-6 h-11 shrink-0 shadow-none cursor-pointer inline-flex items-center gap-2"
          >
            {copied ? (
              <>
                <Check className="w-4 h-4 text-[#1c7d2e] stroke-[2.5]" />
                <span className="text-[#1c7d2e]">Copied!</span>
              </>
            ) : (
              <>
                <Copy className="w-4 h-4 text-[#6b7280]" />
                <span>Copy Link</span>
              </>
            )}
          </Button>
        </div>
      </div>

      {/* Card 2: Your QR Code matching Figma */}
      <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 sm:p-8 shadow-xs">
        <h2 className="text-lg sm:text-xl font-bold text-[#111113] mb-6">
          Your QR Code
        </h2>

        <BookingQrCode
          bookingUrl={content.fullUrl}
          slug={activeSlug}
          engineerName={content.customerPreview.name}
          heading={content.qrHeading}
          description={content.qrDescription}
          captionNotice={content.qrNotice}
        />
      </div>

      {/* Card 3: How it works matching Figma */}
      <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 sm:p-8 shadow-xs">
        <h2 className="text-lg sm:text-xl font-bold text-[#111113] mb-5">
          {content.howItWorksHeading}
        </h2>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          {content.howItWorksSteps.map((step) => (
            <div
              key={step.stepNumber}
              className="bg-[#f8fafc] border border-[#edf1f3] rounded-2xl p-5 sm:p-6 flex flex-col justify-between"
            >
              <div>
                <span className="w-6 h-6 rounded-full bg-[#1c7d2e] text-white flex items-center justify-center text-xs font-bold shrink-0">
                  {step.stepNumber}
                </span>

                <h3 className="text-sm sm:text-base font-bold text-[#111113] mt-3">
                  {step.title}
                </h3>

                <p className="text-xs sm:text-sm text-[#6b7280] mt-1.5 leading-relaxed">
                  {step.description}
                </p>
              </div>
            </div>
          ))}
        </div>
      </div>

      {/* Card 4: What customers see matching Figma */}
      <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 sm:p-8 shadow-xs space-y-5">
        <div>
          <h2 className="text-lg sm:text-xl font-bold text-[#111113]">
            {content.customerSeeHeading}
          </h2>
          <p className="text-xs sm:text-sm text-[#6b7280] mt-1 leading-relaxed">
            {content.customerSeeSubtitle}
          </p>
        </div>

        {/* Customer Callout Preview Card with Green Border matching Figma */}
        <div className="bg-[#eef7ee] border border-[#1c7d2e] rounded-2xl p-6 sm:p-7 flex flex-col sm:flex-row items-start gap-5 sm:gap-6">
          <div className="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-[#0b1f3a] text-white font-extrabold text-xl flex items-center justify-center shrink-0 shadow-xs">
            {content.customerPreview.initials}
          </div>

          <div className="space-y-1">
            <p className="text-[11px] sm:text-xs font-extrabold tracking-wider text-[#1c7d2e] uppercase">
              {content.customerPreview.eyebrow}
            </p>

            <h3 className="text-lg sm:text-xl font-bold text-[#111113]">
              {content.customerPreview.name}
            </h3>

            <p className="text-xs sm:text-sm text-[#44444a] pt-1 leading-relaxed">
              {content.customerPreview.bio}
            </p>

            <p className="text-xs text-[#6b7280] pt-1 leading-relaxed">
              {content.customerPreview.fallbackNotice}
            </p>
          </div>
        </div>
      </div>
    </div>
  );
}
