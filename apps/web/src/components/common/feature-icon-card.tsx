import { ReactNode } from "react";
import Image from "next/image";
import { cn } from "@/lib/utils";

/**
 * Props for the {@link FeatureIconCard} component.
 */
export interface FeatureIconCardProps {
  /** The icon element to display. Optional if iconSrc/iconUrl is provided. */
  icon?: ReactNode;
  /** SVG or image icon source URL/path from CMS or asset folder. */
  iconSrc?: string;
  /** Alias for iconSrc to match diverse headless CMS conventions. */
  iconUrl?: string;
  /** Optional icon alt text. */
  iconAlt?: string;
  /** Feature headline or title. */
  title: string;
  /** Descriptive text explaining the feature. */
  description: string;
  /**
   * Visual theme variant:
   * - `dark`: For dark backgrounds such as the homepage feature strip (Figma node 133:374).
   * - `light`: Clean card style on light backgrounds with subtle border.
   * @default "dark"
   */
  variant?: "dark" | "light";
  /** Optional additional class names. */
  className?: string;
}

/**
 * Server component that renders a feature highlight card with an icon, title, and description.
 * Fully data-driven and CMS-ready (accepts image/SVG URL directly from backend).
 * Used in the homepage hero feature strip (Figma node 133:374) and engineer training.
 */
export function FeatureIconCard({
  icon,
  iconSrc,
  iconUrl,
  iconAlt,
  title,
  description,
  variant = "dark",
  className,
}: FeatureIconCardProps) {
  const isDark = variant === "dark";
  const resolvedIconSrc = iconSrc || iconUrl;

  return (
    <div
      className={cn(
        "flex flex-col transition-colors",
        isDark
          ? "text-white gap-3 sm:gap-5"
          : "p-6 rounded-2xl bg-card border border-border text-foreground shadow-xs gap-4",
        className
      )}
    >
      {/* Icon Container (Figma node I167:136;156:58) */}
      <div
        className={cn(
          "flex items-center shrink-0",
          isDark
            ? "h-10 w-10 sm:h-14 sm:w-14 text-primary"
            : "h-12 w-12 justify-center rounded-xl text-primary bg-primary/10"
        )}
      >
        {resolvedIconSrc ? (
          <Image
            src={resolvedIconSrc}
            width={56}
            height={56}
            alt={iconAlt || title}
            unoptimized
            className="h-10 w-10 sm:h-14 sm:w-14 object-contain"
          />
        ) : (
          icon
        )}
      </div>

      {/* Text block: Title + Description with 8px gap (Figma node I167:136;156:62) */}
      <div className="flex flex-col gap-1.5 sm:gap-2">
        <h3
          className={cn(
            "font-bold uppercase tracking-wide",
            isDark
              ? "text-white text-xs sm:text-base lg:text-lg leading-snug"
              : "text-foreground normal-case text-base md:text-lg"
          )}
        >
          {title}
        </h3>
        <p
          className={cn(
            "leading-relaxed",
            isDark
              ? "text-white/75 text-xs sm:text-sm lg:text-[15px]"
              : "text-muted-foreground text-xs md:text-sm"
          )}
        >
          {description}
        </p>
      </div>
    </div>
  );
}
