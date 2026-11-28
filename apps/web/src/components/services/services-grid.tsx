"use client";

import { useState, useEffect } from "react";
import { cn } from "@/lib/utils";
import { ModernServiceCard } from "./modern-service-card";
import type { ModernServiceCardData } from "@/interface/services";

export interface ServicesGridProps {
  services: readonly ModernServiceCardData[];
}

/**
 * Initial threshold of services displayed before requiring a "See More" button.
 * The first 6 services (or the core 5 services in Figma 3+2 layout) are always
 * shown directly without any toggle button.
 */
const INITIAL_SERVICE_LIMIT = 6;

/**
 * Interactive client component for the Services page grid.
 * Features:
 * 1. Single active card selection spotlight: Clicking any card highlights it
 *    with the active dark theme and green button, returning the previous card to normal.
 * 2. Directly shows up to 6 services (including the Figma 3+2 layout for 5 services)
 *    without any "See More" button.
 * 3. Only if more than 6 services exist (e.g. 7+ added by admin), displays a "See More"
 *    toggle button to reveal subsequent rows.
 */
export function ServicesGrid({ services }: ServicesGridProps) {
  // Default selected service is the first card or the one flagged isFeatured
  const initialSelectedId =
    services.find((s) => s.isFeatured)?.id || services[0]?.id || "";
  const [selectedId, setSelectedId] = useState<string>(initialSelectedId);
  const [isExpanded, setIsExpanded] = useState<boolean>(false);

  // Sync with URL anchor hash if present (e.g. #gas, #damp, #repairs)
  useEffect(() => {
    if (typeof window !== "undefined") {
      const hash = window.location.hash.replace("#", "");
      if (hash) {
        const found = services.find(
          (s) => s.id === hash || (hash === "damp" && s.id === "water-damp")
        );
        if (found) {
          setSelectedId(found.id);
          const foundIndex = services.findIndex((s) => s.id === found.id);
          if (foundIndex >= INITIAL_SERVICE_LIMIT) {
            setIsExpanded(true);
          }
        }
      }
    }
  }, [services]);

  // Handle clicking on cards
  const handleSelect = (id: string, index: number) => {
    setSelectedId(id);
    if (index >= INITIAL_SERVICE_LIMIT && !isExpanded) {
      setIsExpanded(true);
    }
  };

  // Base visible services (first 6)
  const baseServices = services.slice(0, INITIAL_SERVICE_LIMIT);
  // Overflow services (7+) only if more than 6 exist
  const overflowServices = services.slice(INITIAL_SERVICE_LIMIT);
  const hasOverflow = overflowServices.length > 0;

  // Render logic for base services:
  // Row 1: up to 3 cards
  // Row 2: cards 4 to 6 (centered in middle if 1 card, 2-column centered if 2 cards, 3-column if 3 cards)
  const isFiveServices = baseServices.length === 5;
  const row1Cards = baseServices.slice(0, 3);
  const row2Cards = isFiveServices
    ? baseServices.slice(3, 5)
    : baseServices.slice(3, 6);

  return (
    <div className="w-full">
      {/* Row 1: First 3 cards (centered if 1 or 2 cards) */}
      <div
        className={cn(
          "gap-6 lg:gap-8 items-stretch",
          row1Cards.length === 1
            ? "grid grid-cols-1 md:max-w-md md:mx-auto lg:grid-cols-3"
            : row1Cards.length === 2
              ? "grid grid-cols-1 md:grid-cols-2 max-w-[1140px] mx-auto"
              : "grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3"
        )}
      >
        {row1Cards.map((service, index) => (
          <ModernServiceCard
            key={service.id}
            service={service}
            isSelected={service.id === selectedId}
            onSelect={() => handleSelect(service.id, index)}
            className={cn(
              row1Cards.length === 1 && "lg:col-span-1 lg:col-start-2 w-full"
            )}
          />
        ))}
      </div>

      {/* Row 2: Cards 4 to 6 (middle if 1, centered if 2, or 3-grid) */}
      {row2Cards.length > 0 && (
        <div
          className={cn(
            "mt-6 lg:mt-8 gap-6 lg:gap-8 items-stretch",
            row2Cards.length === 2
              ? "grid grid-cols-1 md:grid-cols-2 max-w-[1140px] mx-auto"
              : "grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3"
          )}
        >
          {row2Cards.map((service, idx) => (
            <ModernServiceCard
              key={service.id}
              service={service}
              isSelected={service.id === selectedId}
              onSelect={() => handleSelect(service.id, idx + 3)}
              className={cn(
                row2Cards.length === 1 &&
                  "md:col-span-2 md:max-w-md md:mx-auto lg:max-w-none lg:col-span-1 lg:col-start-2 w-full"
              )}
            />
          ))}
        </div>
      )}

      {/* Overflow Rows (Services 7+): Only shown when expanded */}
      {hasOverflow && isExpanded && (
        <div
          className={cn(
            "mt-6 lg:mt-8 gap-6 lg:gap-8 items-stretch animate-in fade-in-50 duration-300",
            overflowServices.length === 2
              ? "grid grid-cols-1 md:grid-cols-2 max-w-[1140px] mx-auto"
              : "grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3"
          )}
        >
          {overflowServices.map((service, idx) => (
            <ModernServiceCard
              key={service.id}
              service={service}
              isSelected={service.id === selectedId}
              onSelect={() =>
                handleSelect(service.id, idx + INITIAL_SERVICE_LIMIT)
              }
              className={cn(
                overflowServices.length === 1 &&
                  "md:col-span-2 md:max-w-md md:mx-auto lg:max-w-none lg:col-span-1 lg:col-start-2 w-full"
              )}
            />
          ))}
        </div>
      )}

      {/* "See More Services" button: Only shown if more than 6 services exist */}
      {hasOverflow && (
        <div className="mt-10 lg:mt-12 flex justify-center">
          <button
            type="button"
            onClick={() => setIsExpanded(!isExpanded)}
            className="group inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full border border-gray-200/90 bg-white text-xs font-bold uppercase tracking-wider text-gray-800 shadow-xs hover:border-[#1c7d2e] hover:bg-[#EAF5EC]/40 hover:text-[#1c7d2e] transition-all duration-200 cursor-pointer"
          >
            <span>
              {isExpanded
                ? "See Less Services"
                : `See More Services (${overflowServices.length} more)`}
            </span>
            <svg
              className={cn(
                "w-4 h-4 transition-transform duration-200 text-gray-500 group-hover:text-[#1c7d2e]",
                isExpanded ? "rotate-180" : ""
              )}
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth="2.5"
                d="M19 9l-7 7-7-7"
              />
            </svg>
          </button>
        </div>
      )}
    </div>
  );
}
