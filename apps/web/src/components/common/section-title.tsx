import { cn } from "@/lib/utils";

/**
 * Props for the {@link SectionTitle} component.
 */
export interface SectionTitleProps {
  /** Optional small category tag displayed above the main heading (e.g. "OUR SERVICES"). */
  tag?: string;
  /** Primary heading text. */
  title: string;
  /** Optional descriptive subtitle below the heading. */
  subtitle?: string;
  /**
   * Content alignment:
   * - `center`: Centered text layout (default for section intros)
   * - `left`: Left-aligned text layout (used in content sections)
   * @default "center"
   */
  align?: "center" | "left";
  /**
   * When true, applies white text styling for dark backgrounds.
   * @default false
   */
  inverted?: boolean;
  /** Additional custom class names. */
  className?: string;
}

/**
 * Server component that renders a section heading block with an optional tag and subtitle.
 * Follows the visual hierarchy established across the Figma design.
 */
export function SectionTitle({
  tag,
  title,
  subtitle,
  align = "center",
  inverted = false,
  className,
}: SectionTitleProps) {
  const isCentered = align === "center";

  return (
    <div
      className={cn(
        "flex flex-col gap-2.5",
        isCentered ? "items-center text-center max-w-3xl mx-auto" : "items-start text-left",
        className
      )}
    >
      {tag && (
        <span
          className={cn(
            "text-xs font-bold tracking-widest uppercase",
            inverted ? "text-emerald-400" : "text-primary"
          )}
        >
          {tag}
        </span>
      )}
      <h2
        className={cn(
          "text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight",
          inverted ? "text-white" : "text-foreground"
        )}
      >
        {title}
      </h2>
      {subtitle && (
        <p
          className={cn(
            "text-sm sm:text-base leading-relaxed mt-1",
            inverted ? "text-white/70" : "text-muted-foreground",
            isCentered && "max-w-2xl"
          )}
        >
          {subtitle}
        </p>
      )}
    </div>
  );
}
