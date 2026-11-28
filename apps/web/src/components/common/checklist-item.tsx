import { Check, CheckCircle2 } from "lucide-react";
import { cn } from "@/lib/utils";

/**
 * Props for the {@link ChecklistItem} component.
 */
export interface ChecklistItemProps {
  /** The text displayed next to the check icon. */
  label: string;
  /**
   * Visual presentation variant:
   * - `simple`: Just the checkmark icon and text (e.g. inside service cards)
   * - `circle`: Green circled checkmark with text (e.g. inside benefit lists)
   * @default "simple"
   */
  variant?: "simple" | "circle";
  /**
   * When true, formats the text in light color for dark backgrounds.
   * @default false
   */
  inverted?: boolean;
  /** Additional CSS class names. */
  className?: string;
}

/**
 * Server component that renders a single checklist or benefit item with a check icon.
 * Used across service cards, engineer application pages, and value lists.
 */
export function ChecklistItem({
  label,
  variant = "simple",
  inverted = false,
  className,
}: ChecklistItemProps) {
  return (
    <li
      className={cn(
        "flex items-start gap-3 text-sm leading-relaxed",
        inverted ? "text-white/90" : "text-foreground",
        className
      )}
    >
      {variant === "circle" ? (
        <CheckCircle2
          className="h-5 w-5 shrink-0 text-emerald-500 mt-0.5"
          aria-hidden="true"
        />
      ) : (
        <Check
          className="h-4 w-4 shrink-0 text-emerald-600 mt-1"
          aria-hidden="true"
        />
      )}
      <span>{label}</span>
    </li>
  );
}
