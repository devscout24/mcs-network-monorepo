import { cn } from "@/lib/utils";
import { ChecklistItem } from "@/components/common/checklist-item";

import type { EngineerPanelConfig } from "@/interface/engineer";
import { ENGINEER_APPLICATION_PANEL } from "@/constants/engineer";

/**
 * Props for the {@link BenefitsPanel} component.
 */
export interface BenefitsPanelProps {
  /** Optional structured CMS data for the panel. Defaults to {@link ENGINEER_APPLICATION_PANEL}. */
  content?: EngineerPanelConfig;
  /** Tag eyebrow text override. */
  tag?: string;
  /** Primary headline override. */
  title?: string;
  /** Description paragraph override. */
  description?: string;
  /** Array of benefit checklist strings override. */
  checklist?: readonly string[];
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders the left-hand informational panel for engineer and feedback pages.
 * Displays category tag, large headline, description, and green circled checklist items.
 * Implements Figma node 517:7050 left column.
 */
export function BenefitsPanel({
  content = ENGINEER_APPLICATION_PANEL,
  tag,
  title,
  description,
  checklist,
  className,
}: BenefitsPanelProps) {
  const displayTag = tag ?? content.tag;
  const displayTitle = title ?? content.title;
  const displayDescription = description ?? content.description;
  const displayChecklist = checklist ?? content.checklist;

  return (
    <div className={cn("flex flex-col items-start gap-4", className)}>
      <span className="text-xs font-bold tracking-widest uppercase text-primary">
        {displayTag}
      </span>
      <h1 className="text-3xl sm:text-4xl lg:text-[42px] font-black tracking-tight text-foreground leading-[1.15]">
        {displayTitle}
      </h1>
      <p className="text-sm sm:text-base text-muted-foreground leading-relaxed max-w-lg mt-1">
        {displayDescription}
      </p>

      <ul className="mt-6 flex flex-col gap-4">
        {displayChecklist.map((item) => (
          <ChecklistItem
            key={item}
            label={item}
            variant="circle"
            className="text-sm sm:text-base text-foreground/90 font-medium"
          />
        ))}
      </ul>
    </div>
  );
}
