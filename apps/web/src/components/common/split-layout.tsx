import { ReactNode } from "react";
import { cn } from "@/lib/utils";

/**
 * Props for the {@link SplitLayout} component.
 */
export interface SplitLayoutProps {
  /** Left column content (typically an informational panel, benefits list, or story). */
  left: ReactNode;
  /** Right column content (typically a form card or secondary panel). */
  right: ReactNode;
  /**
   * Column width ratio:
   * - `5-7`: 5 cols left, 7 cols right (standard for forms where the card needs more width)
   * - `6-6`: Equal 50/50 split
   * - `7-5`: 7 cols left, 5 cols right
   * @default "5-7"
   */
  ratio?: "5-7" | "6-6" | "7-5";
  /** Alignment of items along cross axis. */
  align?: "start" | "center";
  /** Optional custom class names for the container. */
  className?: string;
}

/**
 * Server component that creates a standard two-column split layout.
 * Used for form pages (Engineer Application, Login, Set Password, Leave a Review, Contact).
 */
export function SplitLayout({
  left,
  right,
  ratio = "5-7",
  align = "start",
  className,
}: SplitLayoutProps) {
  const getGridCols = () => {
    switch (ratio) {
      case "6-6":
        return {
          left: "lg:col-span-6",
          right: "lg:col-span-6",
        };
      case "7-5":
        return {
          left: "lg:col-span-7",
          right: "lg:col-span-5",
        };
      case "5-7":
      default:
        return {
          left: "lg:col-span-5",
          right: "lg:col-span-7",
        };
    }
  };

  const colClasses = getGridCols();

  return (
    <div className={cn("mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 py-12 md:py-20", className)}>
      <div
        className={cn(
          "grid grid-cols-1 gap-12 lg:grid-cols-12 lg:gap-16",
          align === "center" ? "items-center" : "items-start"
        )}
      >
        <div className={colClasses.left}>{left}</div>
        <div className={colClasses.right}>{right}</div>
      </div>
    </div>
  );
}
