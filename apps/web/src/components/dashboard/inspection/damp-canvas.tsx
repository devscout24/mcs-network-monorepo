/**
 * @file src/components/dashboard/inspection/damp-canvas.tsx
 * @description Interactive SVG drawing canvas for Damp Survey views.
 * Handles touch/click normalized coordinates (0..1), vehicle outlines,
 * placed damp percentage pins with AWS bands, and placed inspection icons.
 * Implements INSPECTION_BUILD_SPEC.md §5.8 and Phase 5.
 */

"use client";

import React from "react";
import {
  renderVehicleOutline,
  renderIconShape,
  VIEWBOX_WIDTH,
  VIEWBOX_HEIGHT,
} from "./svg-diagrams";
import { DAMP_BANDS } from "@/constants/inspection";
import type {
  DampViewKey,
  VehicleInspectionType,
  DampReadingPin,
  DampPlacedIcon,
} from "@/interface/inspection";

export interface DampCanvasProps {
  view: DampViewKey;
  vehicleType: VehicleInspectionType;
  pins: DampReadingPin[];
  icons: DampPlacedIcon[];
  selectedIconId: number | null;
  pendingPoint: {
    x: number;
    y: number;
    val: string;
    pinIndex: number | null;
  } | null;
  onCanvasClick: (normX: number, normY: number) => void;
  onPinClick: (idx: number) => void;
  onIconClick: (iconId: number) => void;
}

export function DampCanvas({
  view,
  vehicleType,
  pins,
  icons,
  selectedIconId,
  pendingPoint,
  onCanvasClick,
  onPinClick,
  onIconClick,
}: DampCanvasProps) {
  const handleClick = (e: React.MouseEvent<SVGSVGElement>) => {
    const svgRect = e.currentTarget.getBoundingClientRect();
    const clickX = e.clientX - svgRect.left;
    const clickY = e.clientY - svgRect.top;

    // Normalised 0..1 coordinates against SVG dimensions
    const normX = Math.max(0, Math.min(1, clickX / svgRect.width));
    const normY = Math.max(0, Math.min(1, clickY / svgRect.height));

    onCanvasClick(normX, normY);
  };

  return (
    <div className="relative overflow-hidden rounded-xl border border-[#E2E8F0] bg-white">
      <svg
        viewBox={`0 0 ${VIEWBOX_WIDTH} ${VIEWBOX_HEIGHT}`}
        onClick={handleClick}
        className="w-full h-auto cursor-crosshair touch-manipulation select-none"
        role="img"
        aria-label={`${view} view. Tap on diagram to place a reading pin or icon.`}
      >
        {/* Active vehicle outline */}
        {renderVehicleOutline(view, vehicleType)}

        {/* Placed Icons */}
        {icons.map((ic) => {
          const isSelected = selectedIconId === ic.id;
          const px = ic.x * VIEWBOX_WIDTH;
          const py = ic.y * VIEWBOX_HEIGHT;

          return (
            <g
              key={ic.id}
              onClick={(e) => {
                e.stopPropagation();
                onIconClick(ic.id);
              }}
              transform={`translate(${px} ${py}) rotate(${ic.rotation}) scale(${ic.scale})`}
              style={{ cursor: "pointer" }}
            >
              {renderIconShape(ic.type)}
              {isSelected && (
                <rect
                  x={-30}
                  y={-22}
                  width={60}
                  height={44}
                  fill="none"
                  stroke="#15803D"
                  strokeWidth={2}
                  strokeDasharray="4 3"
                  rx={4}
                />
              )}
            </g>
          );
        })}

        {/* Placed Reading Pins */}
        {pins.map((pin, idx) => {
          const px = pin.x * VIEWBOX_WIDTH;
          const py = pin.y * VIEWBOX_HEIGHT;
          const bandDef = DAMP_BANDS.find((b) => b.key === pin.band) || DAMP_BANDS[0];

          return (
            <g
              key={pin.id || idx}
              onClick={(e) => {
                e.stopPropagation();
                onPinClick(idx);
              }}
              style={{ cursor: "pointer" }}
              className="hover:scale-110 transition-transform"
            >
              <circle
                cx={px}
                cy={py}
                r={13}
                fill={bandDef.colorHex}
                stroke="#0F172A"
                strokeWidth={1.6}
              />
              <text
                x={px}
                y={py + 4.5}
                textAnchor="middle"
                fontSize={11}
                fontWeight={800}
                fill="#0F172A"
                fontFamily="sans-serif"
              >
                {pin.value}
              </text>
            </g>
          );
        })}

        {/* Pending Point Pulse Ring */}
        {pendingPoint && (
          <circle
            cx={pendingPoint.x * VIEWBOX_WIDTH}
            cy={pendingPoint.y * VIEWBOX_HEIGHT}
            r={16}
            fill="none"
            stroke="#15803D"
            strokeWidth={2.5}
            strokeDasharray="4 3"
          />
        )}
      </svg>
    </div>
  );
}
