import { ReactNode } from "react";
import Link from "next/link";
import { cn } from "@/lib/utils";

/**
 * Props for the {@link ContactInfoItem} component.
 */
export interface ContactInfoItemProps {
  /** The icon representing the contact method. */
  icon: ReactNode;
  /** Uppercase category label (e.g., "PHONE", "EMAIL", "HOURS"). */
  label: string;
  /** Value or details for the contact method. */
  value: string;
  /** Optional interactive link target (e.g., "tel:...", "mailto:..."). */
  href?: string;
  /** Optional additional class names. */
  className?: string;
}

/**
 * Server component that renders a contact detail item with an icon, category label, and value.
 * Used on the Contact page and in informational panels.
 */
export function ContactInfoItem({
  icon,
  label,
  value,
  href,
  className,
}: ContactInfoItemProps) {
  const content = (
    <div className={cn("flex items-center gap-4 py-2", className)}>
      <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white border border-white/15">
        {icon}
      </div>
      <div className="flex flex-col">
        <span className="text-[11px] font-semibold tracking-wider text-white/60 uppercase">
          {label}
        </span>
        <span className="text-sm font-medium text-white group-hover:text-emerald-300 transition-colors">
          {value}
        </span>
      </div>
    </div>
  );

  if (href) {
    return (
      <Link href={href} className="group block focus:outline-hidden focus:ring-2 focus:ring-primary rounded-lg">
        {content}
      </Link>
    );
  }

  return content;
}
