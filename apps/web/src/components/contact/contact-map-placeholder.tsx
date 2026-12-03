import { cn } from "@/lib/utils";
import { CONTACT_MAP_LABEL } from "@/constants/contact";
import { MapPin } from "lucide-react";

/**
 * Props for the {@link ContactMapPlaceholder} component.
 */
export interface ContactMapPlaceholderProps {
  /** Label text. Defaults to {@link CONTACT_MAP_LABEL}. */
  label?: string;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders the UK coverage map placeholder on the Contact page.
 * Implements Figma node 502:6558.
 */
export function ContactMapPlaceholder({
  label = CONTACT_MAP_LABEL,
  className,
}: ContactMapPlaceholderProps) {
  return (
    <div
      className={cn(
        "relative flex min-h-[220px] sm:min-h-[240px] flex-col items-center justify-center rounded-3xl border border-border/70 bg-slate-100/70 p-8 text-center transition-colors",
        className
      )}
      aria-label="UK coverage map area"
    >
      <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-white shadow-xs text-muted-foreground/80 mb-3">
        <MapPin className="h-6 w-6 text-primary" />
      </div>
      <span className="text-sm font-semibold text-slate-700 dark:text-slate-200 tracking-wide">
        {label}
      </span>
      <span className="mt-1 text-xs font-medium text-slate-600 dark:text-slate-400">
        Certified mobile engineers across Scotland — expanding UK-wide soon
      </span>
    </div>
  );
}
