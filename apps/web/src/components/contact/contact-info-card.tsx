import Image from "next/image";
import Link from "next/link";
import { cn } from "@/lib/utils";
import { CONTACT_PANEL_ITEMS } from "@/constants/contact";
import type { ContactPanelItem } from "@/interface/contact";

/**
 * Props for the {@link ContactInfoCard} component.
 */
export interface ContactInfoCardProps {
  /** Contact panel info rows received from CMS or fallback. */
  items?: readonly ContactPanelItem[];
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders the dark navy contact details panel.
 * Implements Figma node 502:6538 with squircle icon containers and contact rows.
 * Pure RSC with dynamic media support conforming to SKILL.md.
 */
export function ContactInfoCard({
  items = CONTACT_PANEL_ITEMS,
  className,
}: ContactInfoCardProps) {
  return (
    <div
      className={cn(
        "rounded-3xl bg-secondary p-8 sm:p-10 text-white shadow-md flex flex-col justify-center space-y-6",
        className
      )}
    >
      {items.map((item) => {
        const innerContent = (
          <>
            {/* 44x44 Squircle Translucent Container (Figma node 502:6540) */}
            <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/10 transition-colors group-hover:bg-white/15">
              <Image
                src={item.iconSrc}
                alt={item.iconAlt || item.label}
                width={20}
                height={20}
                unoptimized
                className="h-5 w-5 object-contain"
              />
            </div>

            {/* Label & Value */}
            <div className="flex flex-col">
              <span className="text-[11px] font-bold tracking-widest text-slate-400 uppercase">
                {item.label}
              </span>
              <span className="mt-0.5 text-sm sm:text-base font-semibold text-white">
                {item.value}
              </span>
            </div>
          </>
        );

        if (item.href) {
          return (
            <Link
              key={item.id}
              href={item.href}
              className="group flex items-center gap-4 transition-opacity hover:opacity-90"
            >
              {innerContent}
            </Link>
          );
        }

        return (
          <div key={item.id} className="flex items-center gap-4">
            {innerContent}
          </div>
        );
      })}
    </div>
  );
}
