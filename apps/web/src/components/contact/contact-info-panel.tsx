import { Phone, Mail, MapPin, Clock } from "lucide-react";
import { cn } from "@/lib/utils";
import { ContactInfoItem } from "@/components/common/contact-info-item";
import {
  CONTACT_PANEL_ITEMS,
  CONTACT_MAP_LABEL,
} from "@/constants/contact";
import type { ContactPanelItem } from "@/interface/contact";

/**
 * Props for the {@link ContactInfoPanel} component.
 */
export interface ContactInfoPanelProps {
  /** Contact items array. Defaults to {@link CONTACT_PANEL_ITEMS}. */
  items?: readonly ContactPanelItem[];
  /** Map placeholder label. Defaults to {@link CONTACT_MAP_LABEL}. */
  mapLabel?: string;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders the right-hand panel of the Contact page.
 * Contains the dark navy contact details box and the coverage map visual area.
 */
export function ContactInfoPanel({
  items = CONTACT_PANEL_ITEMS,
  mapLabel = CONTACT_MAP_LABEL,
  className,
}: ContactInfoPanelProps) {
  const getIcon = (iconName: ContactPanelItem["iconName"]) => {
    switch (iconName) {
      case "phone":
        return <Phone className="h-4 w-4" />;
      case "mail":
        return <Mail className="h-4 w-4" />;
      case "map-pin":
        return <MapPin className="h-4 w-4" />;
      case "clock":
      default:
        return <Clock className="h-4 w-4" />;
    }
  };

  return (
    <div className={cn("flex flex-col gap-6", className)}>
      {/* Dark Navy Info Card */}
      <div className="rounded-3xl bg-secondary p-8 sm:p-10 text-white shadow-md">
        <div className="flex flex-col divide-y divide-white/10">
          {items.map((item) => (
            <ContactInfoItem
              key={item.id}
              icon={getIcon(item.iconName)}
              label={item.label}
              value={item.value}
              href={item.href}
            />
          ))}
        </div>
      </div>

      {/* Coverage Map Placeholder */}
      <div className="flex h-52 sm:h-60 w-full items-center justify-center rounded-3xl bg-muted/60 border border-dashed border-border/80 p-6 text-center text-sm font-medium text-muted-foreground">
        {mapLabel}
      </div>
    </div>
  );
}
