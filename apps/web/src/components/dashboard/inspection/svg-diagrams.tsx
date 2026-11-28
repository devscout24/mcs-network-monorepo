/**
 * @file src/components/dashboard/inspection/svg-diagrams.tsx
 * @description SVG vehicle outlines and icon renderers for both Motorhome and Caravan damp survey views.
 * Faithfully implements INSPECTION_BUILD_SPEC.md §5.8 and Flow 1 & Flow 2 specifications.
 */

import React from "react";
import type {
  DampViewKey,
  DampIconType,
  VehicleInspectionType,
} from "@/interface/inspection";

const STROKE_OUTLINE = "var(--fg, #0F172A)";
const FILL_SURFACE = "var(--surface, #ffffff)";

export function renderVehicleOutline(
  view: DampViewKey,
  vehicleType: VehicleInspectionType = "motorhome"
): React.ReactNode {
  const commonAttrs = {
    fill: FILL_SURFACE,
    stroke: STROKE_OUTLINE,
    strokeWidth: 2.4,
  };

  const isCaravan = vehicleType === "caravan";

  switch (view) {
    case "nearside": {
      if (isCaravan) {
        // Caravan Nearside: Hitch line on left, single center wheel, NEARSIDE label
        return (
          <g>
            <text x={36} y={38} fontSize={12} fontWeight={700} fill="#94A3B8" fontFamily="sans-serif">
              NEARSIDE
            </text>
            <rect x={70} y={55} width={380} height={140} rx={20} {...commonAttrs} />
            {/* Hitch line on left */}
            <line x1={24} y1={175} x2={70} y2={175} stroke={STROKE_OUTLINE} strokeWidth={2.8} />
            {/* Center axle wheel */}
            <circle cx={260} cy={195} r={24} {...commonAttrs} />
          </g>
        );
      }

      // Motorhome Nearside: Cab on left (sloping hood & windshield), tall habitation body on right, 2 wheels
      return (
        <g>
          <text x={36} y={38} fontSize={12} fontWeight={700} fill="#94A3B8" fontFamily="sans-serif">
            NEARSIDE
          </text>
          {/* Cab Section on Left */}
          <path
            d="M140 70H108L72 118L44 135V178H140Z"
            {...commonAttrs}
          />
          {/* Habitation Body on Right */}
          <rect x={140} y={78} width={310} height={100} rx={10} {...commonAttrs} />
          {/* Front Cab Wheel */}
          <circle cx={92} cy={186} r={22} {...commonAttrs} />
          {/* Rear Habitation Wheel */}
          <circle cx={395} cy={186} r={22} {...commonAttrs} />
        </g>
      );
    }

    case "offside": {
      if (isCaravan) {
        // Caravan Offside: Hitch line on right, single center wheel, OFFSIDE label
        return (
          <g>
            <text x={36} y={38} fontSize={12} fontWeight={700} fill="#94A3B8" fontFamily="sans-serif">
              OFFSIDE
            </text>
            <rect x={70} y={55} width={380} height={140} rx={20} {...commonAttrs} />
            {/* Hitch line on right */}
            <line x1={450} y1={175} x2={496} y2={175} stroke={STROKE_OUTLINE} strokeWidth={2.8} />
            {/* Center axle wheel */}
            <circle cx={260} cy={195} r={24} {...commonAttrs} />
          </g>
        );
      }

      // Motorhome Offside: Mirrored - Habitation body on left, Cab on right, 2 wheels
      return (
        <g>
          <text x={36} y={38} fontSize={12} fontWeight={700} fill="#94A3B8" fontFamily="sans-serif">
            OFFSIDE
          </text>
          {/* Habitation Body on Left */}
          <rect x={70} y={78} width={310} height={100} rx={10} {...commonAttrs} />
          {/* Cab Section on Right */}
          <path
            d="M380 70H412L448 118L476 135V178H380Z"
            {...commonAttrs}
          />
          {/* Rear Habitation Wheel */}
          <circle cx={125} cy={186} r={22} {...commonAttrs} />
          {/* Front Cab Wheel */}
          <circle cx={428} cy={186} r={22} {...commonAttrs} />
        </g>
      );
    }

    case "front": {
      if (isCaravan) {
        // Caravan Front: Body, upper window, two bottom feet, labels (FRONT, O/S, N/S)
        return (
          <g>
            <text x={36} y={38} fontSize={12} fontWeight={700} fill="#94A3B8" fontFamily="sans-serif">
              FRONT
            </text>
            <text x={110} y={135} fontSize={13} fontWeight={700} fill="#94A3B8" textAnchor="middle" fontFamily="sans-serif">
              O/S
            </text>
            <text x={410} y={135} fontSize={13} fontWeight={700} fill="#94A3B8" textAnchor="middle" fontFamily="sans-serif">
              N/S
            </text>
            {/* Main Body */}
            <rect x={160} y={45} width={200} height={170} rx={20} {...commonAttrs} />
            {/* Upper Window */}
            <rect x={184} y={68} width={152} height={66} rx={8} fill="none" stroke={STROKE_OUTLINE} strokeWidth={2.2} />
            {/* Bottom feet with white fill & black outline */}
            <rect x={170} y={202} width={30} height={24} rx={1} fill={FILL_SURFACE} stroke={STROKE_OUTLINE} strokeWidth={2.2} />
            <rect x={320} y={202} width={30} height={24} rx={1} fill={FILL_SURFACE} stroke={STROKE_OUTLINE} strokeWidth={2.2} />
          </g>
        );
      }

      // Motorhome Front: Main body, windshield, headlights, bumper blocks, labels
      return (
        <g>
          {/* Main Front Body */}
          <rect x={160} y={45} width={200} height={170} rx={20} {...commonAttrs} />
          
          {/* Windshield */}
          <rect x={180} y={68} width={160} height={66} rx={8} fill="none" stroke={STROKE_OUTLINE} strokeWidth={2.2} />

          {/* Bottom Tire / Bumper Blocks */}
          <rect x={172} y={208} width={28} height={22} rx={3} fill={STROKE_OUTLINE} />
          <rect x={320} y={208} width={28} height={22} rx={3} fill={STROKE_OUTLINE} />

          {/* Headlights */}
          <circle cx={188} cy={165} r={11} fill={FILL_SURFACE} stroke={STROKE_OUTLINE} strokeWidth={2.2} />
          <circle cx={332} cy={165} r={11} fill={FILL_SURFACE} stroke={STROKE_OUTLINE} strokeWidth={2.2} />

          {/* Position Labels matching Figma */}
          <text x={36} y={38} fontSize={12} fontWeight={700} fill="#94A3B8" fontFamily="sans-serif">
            FRONT
          </text>
          <text x={110} y={135} fontSize={13} fontWeight={700} fill="#94A3B8" textAnchor="middle" fontFamily="sans-serif">
            O/S
          </text>
          <text x={410} y={135} fontSize={13} fontWeight={700} fill="#94A3B8" textAnchor="middle" fontFamily="sans-serif">
            N/S
          </text>
        </g>
      );
    }

    case "rear": {
      if (isCaravan) {
        // Caravan Rear: Body, upper horizontal line, 2 tail lights, two bottom feet, labels (REAR, N/S, O/S)
        return (
          <g>
            <text x={36} y={38} fontSize={12} fontWeight={700} fill="#94A3B8" fontFamily="sans-serif">
              REAR
            </text>
            <text x={110} y={135} fontSize={13} fontWeight={700} fill="#94A3B8" textAnchor="middle" fontFamily="sans-serif">
              N/S
            </text>
            <text x={410} y={135} fontSize={13} fontWeight={700} fill="#94A3B8" textAnchor="middle" fontFamily="sans-serif">
              O/S
            </text>
            {/* Main Body */}
            <rect x={160} y={45} width={200} height={170} rx={20} {...commonAttrs} />
            {/* Single Horizontal Line across upper body */}
            <line x1={160} y1={80} x2={360} y2={80} stroke={STROKE_OUTLINE} strokeWidth={2.4} />
            {/* Tail Lights */}
            <circle cx={182} cy={165} r={9} fill={FILL_SURFACE} stroke={STROKE_OUTLINE} strokeWidth={2.2} />
            <circle cx={338} cy={165} r={9} fill={FILL_SURFACE} stroke={STROKE_OUTLINE} strokeWidth={2.2} />
            {/* Bottom feet with white fill & black outline */}
            <rect x={170} y={202} width={30} height={24} rx={1} fill={FILL_SURFACE} stroke={STROKE_OUTLINE} strokeWidth={2.2} />
            <rect x={320} y={202} width={30} height={24} rx={1} fill={FILL_SURFACE} stroke={STROKE_OUTLINE} strokeWidth={2.2} />
          </g>
        );
      }

      // Motorhome Rear: Main body, upper line, bumper blocks, tail lights, labels
      return (
        <g>
          {/* Main Rear Body */}
          <rect x={160} y={45} width={200} height={170} rx={20} {...commonAttrs} />

          {/* Single Horizontal Line across upper body (per spec §5.8) */}
          <line x1={160} y1={80} x2={360} y2={80} stroke={STROKE_OUTLINE} strokeWidth={2.4} />

          {/* Bottom Tire / Bumper Blocks */}
          <rect x={172} y={208} width={28} height={22} rx={3} fill={STROKE_OUTLINE} />
          <rect x={320} y={208} width={28} height={22} rx={3} fill={STROKE_OUTLINE} />

          {/* Tail Lights */}
          <circle cx={188} cy={165} r={11} fill={FILL_SURFACE} stroke={STROKE_OUTLINE} strokeWidth={2.2} />
          <circle cx={332} cy={165} r={11} fill={FILL_SURFACE} stroke={STROKE_OUTLINE} strokeWidth={2.2} />

          {/* Position Labels matching Figma */}
          <text x={36} y={38} fontSize={12} fontWeight={700} fill="#94A3B8" fontFamily="sans-serif">
            REAR
          </text>
          <text x={110} y={135} fontSize={13} fontWeight={700} fill="#94A3B8" textAnchor="middle" fontFamily="sans-serif">
            N/S
          </text>
          <text x={410} y={135} fontSize={13} fontWeight={700} fill="#94A3B8" textAnchor="middle" fontFamily="sans-serif">
            O/S
          </text>
        </g>
      );
    }

    case "ceiling": {
      if (isCaravan) {
        // Caravan Ceiling: Rounded body, rectangular hitch box on left with "Hitch" label, CEILING label
        return (
          <g>
            <text x={36} y={38} fontSize={12} fontWeight={700} fill="#94A3B8" fontFamily="sans-serif">
              CEILING
            </text>
            <rect x={80} y={45} width={370} height={175} rx={18} {...commonAttrs} />
            {/* Rectangular Hitch box on left */}
            <rect x={52} y={110} width={28} height={45} fill={FILL_SURFACE} stroke={STROKE_OUTLINE} strokeWidth={2.4} />
            <text x={36} y={175} fontSize={12} fontWeight={700} fill="#94A3B8" fontFamily="sans-serif">
              Hitch
            </text>
          </g>
        );
      }

      // Motorhome Ceiling
      return (
        <g>
          {/* Ceiling Body */}
          <rect x={70} y={55} width={380} height={150} rx={20} {...commonAttrs} />
          <text x={36} y={38} fontSize={12} fontWeight={700} fill="#94A3B8" fontFamily="sans-serif">
            CEILING
          </text>
        </g>
      );
    }

    case "floor": {
      if (isCaravan) {
        // Caravan Floor: Rounded body, rectangular hitch box on left with "Hitch" label, FLOOR label
        return (
          <g>
            <text x={36} y={38} fontSize={12} fontWeight={700} fill="#94A3B8" fontFamily="sans-serif">
              FLOOR
            </text>
            <rect x={80} y={45} width={370} height={175} rx={18} {...commonAttrs} />
            {/* Rectangular Hitch box on left */}
            <rect x={52} y={110} width={28} height={45} fill={FILL_SURFACE} stroke={STROKE_OUTLINE} strokeWidth={2.4} />
            <text x={36} y={175} fontSize={12} fontWeight={700} fill="#94A3B8" fontFamily="sans-serif">
              Hitch
            </text>
          </g>
        );
      }

      // Motorhome Floor
      return (
        <g>
          {/* Floor Body */}
          <rect x={70} y={55} width={380} height={150} rx={20} {...commonAttrs} />
          <text x={36} y={38} fontSize={12} fontWeight={700} fill="#94A3B8" fontFamily="sans-serif">
            FLOOR
          </text>
        </g>
      );
    }
  }
}

/**
 * Shape of placed icons inside the SVG
 */
export function renderIconShape(type: DampIconType): React.ReactNode {
  const st = {
    fill: "var(--surface, #ffffff)",
    stroke: "var(--fg, #0F172A)",
    strokeWidth: 1.8,
  };
  const tx = {
    fill: "var(--fg, #0F172A)",
    fontFamily: "sans-serif",
    fontWeight: 800,
    textAnchor: "middle" as const,
  };

  switch (type) {
    case "window":
      return <rect x={-24} y={-15} width={48} height={30} rx={3} {...st} />;
    case "windowsq":
      return <rect x={-17} y={-17} width={34} height={34} rx={3} {...st} />;
    case "ac":
      return (
        <g>
          <rect x={-24} y={-14} width={48} height={28} rx={4} {...st} />
          <text y={5} fontSize={13} {...tx}>
            AC
          </text>
        </g>
      );
    case "acsq":
      return (
        <g>
          <rect x={-17} y={-17} width={34} height={34} rx={4} {...st} />
          <text y={5} fontSize={13} {...tx}>
            AC
          </text>
        </g>
      );
    case "fan":
      return (
        <g>
          <circle r={15} {...st} />
          <path d="M0 -15V15 M-15 0H15 M-10 -10L10 10 M10 -10L-10 10" stroke={st.stroke} strokeWidth={1.4} fill="none" />
        </g>
      );
    case "toilet":
      return (
        <g>
          <rect x={-16} y={-16} width={32} height={32} rx={4} {...st} />
          <text y={6} fontSize={17} {...tx}>
            T
          </text>
        </g>
      );
    case "shower":
      return (
        <g>
          <rect x={-16} y={-16} width={32} height={32} rx={4} {...st} />
          <path d="M-9 -8H9 M-7 -1V5 M0 -1V8 M7 -1V5" stroke={st.stroke} strokeWidth={1.8} fill="none" />
        </g>
      );
    case "notest":
    default:
      return (
        <g>
          <rect
            x={-24}
            y={-15}
            width={48}
            height={30}
            rx={3}
            fill="#F8FAFC"
            stroke={st.stroke}
            strokeWidth={1.8}
            strokeDasharray="4 3"
          />
          <text y={4} fontSize={10} {...tx}>
            No test
          </text>
        </g>
      );
  }
}

export const VIEWBOX_WIDTH = 520;
export const VIEWBOX_HEIGHT = 260;
