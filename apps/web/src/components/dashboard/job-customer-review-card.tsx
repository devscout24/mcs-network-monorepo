"use client";

import React from "react";
import { Star } from "lucide-react";
import type { EngineerJob } from "@/interface/dashboard";

interface JobCustomerReviewCardProps {
  customerName: string;
  customerReview: EngineerJob["customerReview"];
}

export function JobCustomerReviewCard({
  customerName,
  customerReview,
}: JobCustomerReviewCardProps) {
  return (
    <div className="bg-white border border-[#edf1f3] rounded-2xl p-6 sm:p-8 shadow-xs space-y-3">
      <div className="flex items-center justify-between">
        <h3 className="text-base sm:text-lg font-bold text-[#111113]">
          Customer Review
        </h3>
        {customerReview?.reviewDate && (
          <span className="text-xs text-[#6b7280]">
            {customerReview.reviewDate}
          </span>
        )}
      </div>

      {customerReview?.quote ? (
        <>
          <div className="flex items-center gap-1 text-amber-500">
            {Array.from({
              length: Math.max(1, Math.min(5, customerReview.rating || 5)),
            }).map((_, i) => (
              <Star
                key={i}
                className="w-4 h-4 fill-amber-400 stroke-amber-500"
              />
            ))}
            <span className="text-xs font-bold text-amber-600 ml-1">
              {customerReview.rating}.0
            </span>
          </div>

          <p className="text-sm sm:text-base text-[#111113] leading-relaxed font-normal italic">
            &ldquo;{customerReview.quote}&rdquo;
          </p>

          <p className="text-xs text-[#6b7280] pt-0.5 font-medium">
            — {customerReview.reviewerName || customerName}
          </p>
        </>
      ) : (
        <div className="py-2 space-y-2">
          <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
            <span className="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse" />
            <span>Awaiting Customer Review</span>
          </div>
          <p className="text-xs text-[#6b7280] leading-relaxed">
            Review request link has been sent to {customerName}. Customer
            feedback and rating will appear here as soon as they submit it.
          </p>
        </div>
      )}
    </div>
  );
}
